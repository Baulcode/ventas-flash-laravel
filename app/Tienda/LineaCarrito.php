<?php

namespace App\Tienda;

use App\Models\Product;
use App\Ofertas\OfertaAplicable;
use Brick\Math\BigDecimal;

/**
 * Una línea del carrito. Si el cliente pide más unidades de las que quedan en
 * oferta (o de las que permite su límite), el resto se cobra a precio normal.
 */
final readonly class LineaCarrito
{
    public int $conOferta;

    public int $sinOferta;

    public function __construct(
        public Product $producto,
        public int $cantidad,
        public ?OfertaAplicable $oferta,
    ) {
        $this->conOferta = $oferta?->unidadesConOferta($cantidad) ?? 0;
        $this->sinOferta = $cantidad - $this->conOferta;
    }

    public function lista(): BigDecimal
    {
        return BigDecimal::of($this->producto->price);
    }

    public function subtotalLista(): BigDecimal
    {
        return $this->lista()->multipliedBy($this->cantidad);
    }

    public function subtotal(): BigDecimal
    {
        $normal = $this->lista()->multipliedBy($this->sinOferta);

        return $this->conOferta > 0
            ? $normal->plus($this->oferta->precio->multipliedBy($this->conOferta))
            : $normal;
    }

    public function ahorro(): BigDecimal
    {
        return $this->subtotalLista()->minus($this->subtotal());
    }

    /** Huella de lo que el cliente ve: producto, unidades y precios aplicados. */
    public function huella(): string
    {
        return implode(':', [
            $this->producto->id,
            $this->cantidad,
            $this->conOferta,
            $this->oferta?->item->id ?? 0,
            $this->oferta?->precio ?? '-',
            $this->producto->price,
        ]);
    }
}
