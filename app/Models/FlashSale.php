<?php

namespace App\Models;

use App\Ofertas\EstadoOferta;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description', 'starts_at', 'ends_at', 'active'])]
class FlashSale extends Model
{
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'active' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(FlashSaleItem::class);
    }

    /** Campañas que se pueden comprar en este momento: [starts_at, ends_at). */
    public function scopeVigentes(Builder $query, ?CarbonInterface $momento = null): void
    {
        $momento ??= now();

        $query->where('active', true)
            ->where('starts_at', '<=', $momento)
            ->where('ends_at', '>', $momento);
    }

    /** Campañas activas que aún no han empezado. */
    public function scopeProximas(Builder $query, ?CarbonInterface $momento = null): void
    {
        $query->where('active', true)->where('starts_at', '>', $momento ?? now());
    }

    /** Campañas que se solapan con el intervalo [desde, hasta). */
    public function scopeSolapanCon(Builder $query, CarbonInterface $desde, CarbonInterface $hasta): void
    {
        $query->where('starts_at', '<', $hasta)->where('ends_at', '>', $desde);
    }

    /** El estado se calcula con las fechas: no hace falta ningún cron para abrir o cerrar ofertas. */
    public function estado(?CarbonInterface $momento = null): EstadoOferta
    {
        $momento ??= now();

        return match (true) {
            $this->ends_at->lte($momento) => EstadoOferta::Finalizada,
            ! $this->active => EstadoOferta::Pausada,
            $this->starts_at->gt($momento) => EstadoOferta::Programada,
            default => EstadoOferta::Activa,
        };
    }
}
