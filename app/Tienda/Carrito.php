<?php

namespace App\Tienda;

use App\Models\Product;
use App\Models\User;
use App\Ofertas\ResolutorOfertas;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * Carrito en sesión. Solo guarda [product_id => cantidad]: el precio se
 * recalcula en cada petición, así que una oferta que termina deja de
 * aplicarse sola, aunque el producto ya estuviera en el carrito.
 */
class Carrito
{
    private const CLAVE = 'carrito';

    public function __construct(
        private Session $session,
        private ResolutorOfertas $resolutor,
    ) {}

    public function agregar(Product $producto, int $cantidad = 1): void
    {
        $items = $this->items();
        $this->guardar($items, $producto, ($items[$producto->id] ?? 0) + $cantidad);
    }

    public function actualizar(Product $producto, int $cantidad): void
    {
        $this->guardar($this->items(), $producto, $cantidad);
    }

    public function vaciar(): void
    {
        $this->session->forget(self::CLAVE);
    }

    /** @return array<int, int> */
    public function items(): array
    {
        return $this->session->get(self::CLAVE, []);
    }

    public function cantidad(): int
    {
        return array_sum($this->items());
    }

    /** @return Collection<int, LineaCarrito> */
    public function lineas(?User $cliente): Collection
    {
        $items = $this->items();

        $productos = Product::where('active', true)
            ->whereIn('id', array_keys($items))
            ->orderBy('name')
            ->get();

        $ofertas = $this->resolutor->paraProductos($productos, $cliente);

        return $productos
            ->map(fn (Product $p) => new LineaCarrito($p, $items[$p->id], $ofertas[$p->id]))
            ->values();
    }

    /** @return array{lista: BigDecimal, ahorro: BigDecimal, total: BigDecimal} */
    public function totales(Collection $lineas): array
    {
        $lista = $lineas->reduce(fn (BigDecimal $s, LineaCarrito $l) => $s->plus($l->subtotalLista()), BigDecimal::zero());
        $total = $lineas->reduce(fn (BigDecimal $s, LineaCarrito $l) => $s->plus($l->subtotal()), BigDecimal::zero());

        return ['lista' => $lista, 'ahorro' => $lista->minus($total), 'total' => $total];
    }

    /**
     * Firma de las líneas tal como el cliente las vio. El checkout la compara
     * con la que calcula al confirmar: si una oferta terminó o se agotó entre
     * medias, el cliente no paga un precio distinto sin enterarse.
     */
    public function firma(Collection $lineas): string
    {
        return hash('sha256', $lineas->map(fn (LineaCarrito $l) => $l->huella())->implode('|'));
    }

    private function guardar(array $items, Product $producto, int $cantidad): void
    {
        if ($cantidad < 1) {
            unset($items[$producto->id]);
        } else {
            $items[$producto->id] = min($cantidad, config('tienda.max_por_producto'), max(1, $producto->stock));
        }

        $this->session->put(self::CLAVE, $items);
    }
}
