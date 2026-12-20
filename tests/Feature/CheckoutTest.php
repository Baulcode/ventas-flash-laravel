<?php

namespace Tests\Feature;

use App\Models\FlashSaleItem;
use App\Models\Order;
use App\Tienda\Carrito;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    /** Añade al carrito y devuelve la firma que el cliente ve en la página. */
    private function prepararCarrito($cliente, array $productos): string
    {
        foreach ($productos as [$producto, $cantidad]) {
            $this->actingAs($cliente)->post(route('carrito.agregar', $producto), ['cantidad' => $cantidad]);
        }

        return $this->actingAs($cliente)->get(route('carrito.index'))->viewData('firma');
    }

    public function test_compra_a_precio_de_oferta_y_descuenta_unidades(): void
    {
        $cliente = $this->cliente();
        $producto = $this->producto('200.00', stock: 20);
        $item = $this->oferta($producto, null, ['value' => 25, 'quantity' => 10]);

        $firma = $this->prepararCarrito($cliente, [[$producto, 2]]);
        $this->actingAs($cliente)->post(route('pedidos.store'), ['firma' => $firma])->assertRedirect();

        $pedido = Order::with('items')->sole();
        $this->assertSame('300.00', $pedido->total);
        $this->assertSame('100.00', $pedido->discount);
        $this->assertSame($item->id, $pedido->items->sole()->flash_sale_item_id);
        $this->assertSame(2, $item->fresh()->sold);
        $this->assertSame(18, $producto->fresh()->stock);
        $this->assertSame([], app(Carrito::class)->items());
    }

    public function test_las_unidades_que_superan_la_oferta_van_a_precio_normal(): void
    {
        $cliente = $this->cliente();
        $producto = $this->producto('100.00');
        $this->oferta($producto, null, ['value' => 50, 'quantity' => 10, 'sold' => 8]);

        $firma = $this->prepararCarrito($cliente, [[$producto, 5]]);
        $this->actingAs($cliente)->post(route('pedidos.store'), ['firma' => $firma]);

        $pedido = Order::with('items')->sole();
        $this->assertSame('400.00', $pedido->total); // 2 × 50 + 3 × 100
        $this->assertCount(2, $pedido->items);
        $this->assertEqualsCanonicalizing([2, 3], $pedido->items->pluck('quantity')->all());
    }

    public function test_respeta_el_limite_por_cliente_entre_pedidos(): void
    {
        $cliente = $this->cliente();
        $producto = $this->producto('100.00');
        $item = $this->oferta($producto, null, ['value' => 50, 'per_customer_limit' => 2]);

        $firma = $this->prepararCarrito($cliente, [[$producto, 2]]);
        $this->actingAs($cliente)->post(route('pedidos.store'), ['firma' => $firma]);

        $firma = $this->prepararCarrito($cliente, [[$producto, 1]]);
        $this->actingAs($cliente)->post(route('pedidos.store'), ['firma' => $firma]);

        $segundo = Order::latest('id')->with('items')->first();
        $this->assertSame('100.00', $segundo->total);
        $this->assertNull($segundo->items->sole()->flash_sale_item_id);
        $this->assertSame(2, $item->fresh()->sold);
    }

    public function test_no_vende_de_mas_si_otro_cliente_se_lleva_las_ultimas_unidades(): void
    {
        $cliente = $this->cliente();
        $producto = $this->producto('100.00');
        $item = $this->oferta($producto, null, ['quantity' => 3, 'sold' => 0]);

        $firma = $this->prepararCarrito($cliente, [[$producto, 3]]);

        // Mientras tanto otro cliente compra 2 unidades.
        $item->reservar(2);

        $this->actingAs($cliente)->post(route('pedidos.store'), ['firma' => $firma])
            ->assertRedirect(route('carrito.index'))
            ->assertSessionHas('error');

        $this->assertSame(0, Order::count());
        $this->assertSame(2, $item->fresh()->sold);
        $this->assertSame(50, $producto->fresh()->stock);
    }

    public function test_si_la_oferta_termina_antes_de_confirmar_no_cobra_otro_precio(): void
    {
        $cliente = $this->cliente();
        $producto = $this->producto('100.00');
        $campana = $this->campana(['ends_at' => now()->addMinutes(5)]);
        $this->oferta($producto, $campana);

        $firma = $this->prepararCarrito($cliente, [[$producto, 1]]);

        $this->travel(6)->minutes();

        $this->actingAs($cliente)->post(route('pedidos.store'), ['firma' => $firma])
            ->assertRedirect(route('carrito.index'))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'han cambiado'));
        $this->assertSame(0, Order::count());

        // Al volver al carrito ve el precio normal y puede confirmar.
        $firma = $this->actingAs($cliente)->get(route('carrito.index'))->assertSee('precio normal')->viewData('firma');
        $this->actingAs($cliente)->post(route('pedidos.store'), ['firma' => $firma]);
        $this->assertSame('100.00', Order::sole()->total);
    }

    public function test_la_transaccion_se_deshace_si_falla_una_linea(): void
    {
        $cliente = $this->cliente();
        $a = $this->producto('100.00');
        $b = $this->producto('100.00', stock: 1);
        $itemA = $this->oferta($a);

        $firma = $this->prepararCarrito($cliente, [[$a, 1], [$b, 1]]);
        $b->update(['stock' => 0]); // vendido por otro canal, sin cambiar precios

        $this->actingAs($cliente)->post(route('pedidos.store'), ['firma' => $firma])->assertSessionHas('error');

        $this->assertSame(0, $itemA->fresh()->sold);
        $this->assertSame(50, $a->fresh()->stock);
    }

    public function test_un_invitado_debe_iniciar_sesion_para_comprar(): void
    {
        $this->post(route('pedidos.store'), ['firma' => str_repeat('a', 64)])->assertRedirect(route('login'));
    }

    public function test_la_tienda_muestra_la_cuenta_regresiva_y_las_unidades(): void
    {
        $producto = $this->producto('100.00');
        $campana = $this->campana(['name' => 'Flash de prueba']);
        $this->oferta($producto, $campana, ['quantity' => 10, 'sold' => 4]);
        $agotado = $this->producto('80.00');
        $this->oferta($agotado, $campana, ['quantity' => 2, 'sold' => 2, 'type' => FlashSaleItem::FIJO, 'value' => 40]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Flash de prueba')
            ->assertSee('data-cuenta-regresiva="'.$campana->ends_at->getTimestampMs().'"', false)
            ->assertSee('S/ 75.00')
            ->assertSee('quedan 6')
            ->assertSee('Agotado');

        $this->get(route('tienda.show', $producto))->assertOk()->assertSee('La oferta termina en');
    }
}
