<?php

namespace App\Ofertas;

use App\Models\FlashSale;
use App\Models\FlashSaleItem;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonInterface;

/**
 * Una oferta flash que el cliente puede aprovechar ahora mismo para un producto.
 */
final readonly class OfertaAplicable
{
    public function __construct(
        public FlashSaleItem $item,
        public BigDecimal $precio,
        public BigDecimal $lista,
        /** Unidades de la oferta que quedan para todos los clientes. */
        public int $disponibles,
        /** Unidades que este cliente aún puede comprar a precio de oferta (null = sin límite). */
        public ?int $restantesCliente,
    ) {}

    public function campana(): FlashSale
    {
        return $this->item->flashSale;
    }

    public function terminaEn(): CarbonInterface
    {
        return $this->item->flashSale->ends_at;
    }

    /** Cuántas de las unidades pedidas se cobran a precio de oferta. */
    public function unidadesConOferta(int $cantidad): int
    {
        return max(0, min($cantidad, $this->disponibles, $this->restantesCliente ?? PHP_INT_MAX));
    }

    public function puedeComprar(): bool
    {
        return $this->unidadesConOferta(1) === 1;
    }

    public function limiteAlcanzado(): bool
    {
        return $this->restantesCliente === 0;
    }

    public function porcentajeAhorro(): string
    {
        if ($this->lista->isZero()) {
            return '0';
        }

        return (string) $this->lista->minus($this->precio)
            ->multipliedBy(100)
            ->dividedBy($this->lista, 0, RoundingMode::HalfUp);
    }

    public function etiqueta(): string
    {
        return 'Venta flash: '.$this->campana()->name;
    }
}
