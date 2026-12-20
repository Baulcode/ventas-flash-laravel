<?php

namespace App\Models;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['flash_sale_id', 'product_id', 'type', 'value', 'quantity', 'sold', 'per_customer_limit'])]
class FlashSaleItem extends Model
{
    public const FIJO = 'fixed';

    public const PORCENTAJE = 'percent';

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'quantity' => 'integer',
            'sold' => 'integer',
            'per_customer_limit' => 'integer',
        ];
    }

    public function flashSale(): BelongsTo
    {
        return $this->belongsTo(FlashSale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Precio de oferta por unidad, calculado sobre el precio normal del producto. */
    public function precioOferta(): BigDecimal
    {
        $lista = BigDecimal::of($this->product->price);

        if ($this->type === self::FIJO) {
            return BigDecimal::of($this->value);
        }

        $factor = BigDecimal::of(100)->minus($this->value)->dividedBy(100, 4, RoundingMode::HalfUp);

        return $lista->multipliedBy($factor)->toScale(2, RoundingMode::HalfUp);
    }

    public function disponibles(): int
    {
        return max(0, $this->quantity - $this->sold);
    }

    public function agotado(): bool
    {
        return $this->disponibles() === 0;
    }

    public function porcentajeVendido(): int
    {
        return $this->quantity > 0 ? (int) min(100, round($this->sold * 100 / $this->quantity)) : 100;
    }

    /**
     * Reserva unidades de forma atómica: el UPDATE solo afecta a la fila si
     * todavía quedan unidades suficientes. Dos compras simultáneas nunca
     * pueden vender más de lo previsto, porque la base de datos evalúa la
     * condición y el incremento en la misma sentencia.
     */
    public function reservar(int $unidades): bool
    {
        $afectadas = static::whereKey($this->getKey())
            ->whereRaw('sold + ? <= quantity', [$unidades])
            ->increment('sold', $unidades);

        if ($afectadas === 1) {
            $this->sold += $unidades;
            $this->syncOriginalAttribute('sold');

            return true;
        }

        return false;
    }
}
