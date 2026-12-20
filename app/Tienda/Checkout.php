<?php

namespace App\Tienda;

use App\Models\FlashSaleItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Convierte el carrito en un pedido sin vender más unidades de las que hay.
 *
 * 1. Un bloqueo por cliente evita que dos pestañas (o un doble clic) salten
 *    el límite de unidades por cliente.
 * 2. Dentro de una transacción se recalculan los precios y se comparan con
 *    los que el cliente vio.
 * 3. Stock y unidades de oferta se descuentan con UPDATE condicionales: si
 *    otro cliente se llevó las últimas unidades, todo se deshace.
 */
class Checkout
{
    public function __construct(private Carrito $carrito) {}

    public function confirmar(User $cliente, string $firmaVista): Order
    {
        try {
            return Cache::lock('checkout:cliente:'.$cliente->id, 10)
                ->block(5, fn () => DB::transaction(fn () => $this->crearPedido($cliente, $firmaVista)));
        } catch (LockTimeoutException) {
            throw new CheckoutException('Ya estamos procesando otro pedido tuyo. Inténtalo de nuevo en unos segundos.');
        }
    }

    private function crearPedido(User $cliente, string $firmaVista): Order
    {
        $lineas = $this->carrito->lineas($cliente);

        if ($lineas->isEmpty()) {
            throw new CheckoutException('Tu carrito está vacío.');
        }

        if (! hash_equals($this->carrito->firma($lineas), $firmaVista)) {
            throw new CheckoutException('Los precios o las unidades en oferta han cambiado mientras comprabas. Revisa el carrito antes de confirmar.');
        }

        foreach ($lineas as $linea) {
            $this->descontarStock($linea);

            if ($linea->conOferta > 0 && ! $linea->oferta->item->reservar($linea->conOferta)) {
                throw new CheckoutException("Se agotaron las unidades en oferta de «{$linea->producto->name}». Revisa el carrito.");
            }
        }

        $totales = $this->carrito->totales($lineas);

        $pedido = Order::create([
            'number' => 'VF-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
            'user_id' => $cliente->id,
            'subtotal' => (string) $totales['lista'],
            'discount' => (string) $totales['ahorro'],
            'total' => (string) $totales['total'],
        ]);

        foreach ($lineas as $linea) {
            if ($linea->conOferta > 0) {
                $this->agregarItem($pedido, $linea, $linea->conOferta, $linea->oferta->item, (string) $linea->oferta->precio, $linea->oferta->etiqueta());
            }

            if ($linea->sinOferta > 0) {
                $this->agregarItem($pedido, $linea, $linea->sinOferta, null, $linea->producto->price, 'Precio normal');
            }
        }

        $this->carrito->vaciar();

        return $pedido->load('items');
    }

    private function descontarStock(LineaCarrito $linea): void
    {
        $afectadas = Product::whereKey($linea->producto->id)
            ->where('stock', '>=', $linea->cantidad)
            ->decrement('stock', $linea->cantidad);

        if ($afectadas !== 1) {
            throw new CheckoutException("No queda stock suficiente de «{$linea->producto->name}».");
        }
    }

    private function agregarItem(Order $pedido, LineaCarrito $linea, int $cantidad, ?FlashSaleItem $item, string $precio, string $etiqueta): void
    {
        $pedido->items()->create([
            'product_id' => $linea->producto->id,
            'flash_sale_item_id' => $item?->id,
            'name' => $linea->producto->name,
            'quantity' => $cantidad,
            'list_price' => $linea->producto->price,
            'unit_price' => $precio,
            'price_label' => $etiqueta,
            'total' => (string) BigDecimal::of($precio)->multipliedBy($cantidad),
        ]);
    }
}
