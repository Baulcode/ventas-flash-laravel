<?php

namespace App\Ofertas;

use App\Models\FlashSaleItem;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Brick\Math\BigDecimal;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Decide qué oferta flash se aplica a cada producto en un momento dado.
 *
 * Toda la lógica de "¿está en oferta?" vive aquí: el catálogo, la ficha del
 * producto, el carrito y el checkout la usan, así que el precio coincide en
 * todas las pantallas.
 */
class ResolutorOfertas
{
    public function para(Product $producto, ?User $cliente = null, ?CarbonInterface $momento = null): ?OfertaAplicable
    {
        return $this->paraProductos(collect([$producto]), $cliente, $momento)[$producto->id];
    }

    /**
     * Resuelve varios productos con tres consultas, sean 6 o 600: las ofertas
     * vigentes, sus campañas y lo que el cliente ya compró en ellas.
     *
     * @param  Collection<int, Product>  $productos
     * @return array<int, OfertaAplicable|null> indexado por product_id
     */
    public function paraProductos(Collection $productos, ?User $cliente = null, ?CarbonInterface $momento = null): array
    {
        $momento ??= now();
        $resultado = $productos->mapWithKeys(fn (Product $p) => [$p->id => null])->all();

        if ($productos->isEmpty()) {
            return $resultado;
        }

        $items = FlashSaleItem::query()
            ->whereIn('product_id', $productos->pluck('id'))
            ->whereColumn('sold', '<', 'quantity')
            ->whereHas('flashSale', fn (Builder $q) => $q->vigentes($momento))
            ->with('flashSale')
            ->get();

        if ($items->isEmpty()) {
            return $resultado;
        }

        $compradas = $this->compradasPorCliente($items, $cliente);

        foreach ($items as $item) {
            $producto = $productos->firstWhere('id', $item->product_id);
            $item->setRelation('product', $producto);

            $restantes = $item->per_customer_limit === null
                ? null
                : max(0, $item->per_customer_limit - ($compradas[$item->id] ?? 0));

            $oferta = new OfertaAplicable(
                item: $item,
                precio: $item->precioOferta(),
                lista: BigDecimal::of($producto->price),
                disponibles: min($item->disponibles(), $producto->stock),
                restantesCliente: $restantes,
            );

            // Si un producto estuviera en dos campañas a la vez, gana el precio más bajo.
            $actual = $resultado[$item->product_id];
            if ($actual === null || $oferta->precio->isLessThan($actual->precio)) {
                $resultado[$item->product_id] = $oferta;
            }
        }

        return $resultado;
    }

    /** @return array<int, int> unidades compradas por flash_sale_item_id */
    private function compradasPorCliente(Collection $items, ?User $cliente): array
    {
        if ($cliente === null) {
            return [];
        }

        return OrderItem::query()
            ->whereIn('flash_sale_item_id', $items->modelKeys())
            ->whereHas('order', fn (Builder $q) => $q->where('user_id', $cliente->id))
            ->groupBy('flash_sale_item_id')
            ->selectRaw('flash_sale_item_id, SUM(quantity) as unidades')
            ->pluck('unidades', 'flash_sale_item_id')
            ->map(fn ($n) => (int) $n)
            ->all();
    }
}
