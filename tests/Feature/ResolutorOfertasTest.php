<?php

namespace Tests\Feature;

use App\Models\FlashSaleItem;
use App\Models\Order;
use App\Ofertas\EstadoOferta;
use App\Ofertas\ResolutorOfertas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ResolutorOfertasTest extends TestCase
{
    use RefreshDatabase;

    private function resolutor(): ResolutorOfertas
    {
        return app(ResolutorOfertas::class);
    }

    public function test_aplica_el_porcentaje_de_descuento_durante_la_campana(): void
    {
        $producto = $this->producto('189.00');
        $this->oferta($producto, null, ['value' => 40]);

        $oferta = $this->resolutor()->para($producto);

        $this->assertSame('113.40', (string) $oferta->precio);
        $this->assertSame('40', $oferta->porcentajeAhorro());
    }

    public function test_aplica_un_precio_fijo(): void
    {
        $producto = $this->producto('349.00');
        $this->oferta($producto, null, ['type' => FlashSaleItem::FIJO, 'value' => '249.00']);

        $this->assertSame('249.00', (string) $this->resolutor()->para($producto)->precio);
    }

    public function test_la_oferta_empieza_y_termina_a_la_hora_exacta(): void
    {
        $producto = $this->producto();
        $inicio = now()->addHour()->startOfMinute();
        $campana = $this->campana(['starts_at' => $inicio, 'ends_at' => $inicio->copy()->addHours(3)]);
        $this->oferta($producto, $campana);

        $this->assertNull($this->resolutor()->para($producto));                                     // todavía no
        $this->assertNotNull($this->resolutor()->para($producto, null, $inicio));                   // justo al empezar
        $this->assertNotNull($this->resolutor()->para($producto, null, $inicio->copy()->addHours(3)->subSecond()));
        $this->assertNull($this->resolutor()->para($producto, null, $inicio->copy()->addHours(3))); // justo al terminar

        $this->travelTo($inicio->copy()->addMinutes(30));
        $this->assertNotNull($this->resolutor()->para($producto));
    }

    public function test_una_campana_pausada_no_aplica(): void
    {
        $producto = $this->producto();
        $this->oferta($producto, $this->campana(['active' => false]));

        $this->assertNull($this->resolutor()->para($producto));
    }

    public function test_una_oferta_agotada_no_aplica(): void
    {
        $producto = $this->producto();
        $this->oferta($producto, null, ['quantity' => 5, 'sold' => 5]);

        $this->assertNull($this->resolutor()->para($producto));
    }

    public function test_las_unidades_disponibles_no_superan_el_stock_del_producto(): void
    {
        $producto = $this->producto('100.00', stock: 3);
        $this->oferta($producto, null, ['quantity' => 10]);

        $this->assertSame(3, $this->resolutor()->para($producto)->disponibles);
    }

    public function test_descuenta_lo_que_el_cliente_ya_compro_del_limite(): void
    {
        $producto = $this->producto();
        $item = $this->oferta($producto, null, ['per_customer_limit' => 3]);
        $cliente = $this->cliente();

        $pedido = Order::create(['number' => 'T-1', 'user_id' => $cliente->id, 'subtotal' => 200, 'discount' => 50, 'total' => 150]);
        $pedido->items()->create(['product_id' => $producto->id, 'flash_sale_item_id' => $item->id, 'name' => 'x', 'quantity' => 2, 'list_price' => 100, 'unit_price' => 75, 'total' => 150]);

        $oferta = $this->resolutor()->para($producto, $cliente);
        $this->assertSame(1, $oferta->restantesCliente);
        $this->assertSame(1, $oferta->unidadesConOferta(5));

        // Otro cliente conserva su límite completo.
        $this->assertSame(3, $this->resolutor()->para($producto, $this->cliente())->restantesCliente);
    }

    public function test_resuelve_el_catalogo_sin_consultas_por_producto(): void
    {
        $productos = collect(range(1, 6))->map(fn () => $this->producto());
        $campana = $this->campana();
        $productos->take(3)->each(fn ($p) => $this->oferta($p, $campana));
        $cliente = $this->cliente();

        DB::enableQueryLog();
        $ofertas = $this->resolutor()->paraProductos($productos, $cliente);
        $consultas = count(DB::getQueryLog());

        $this->assertSame(3, $consultas); // ofertas + campañas + compras del cliente, haya 6 o 600 productos
        $this->assertCount(3, array_filter($ofertas));
    }

    public function test_el_estado_se_calcula_con_las_fechas(): void
    {
        $campana = $this->campana(['starts_at' => now()->addDay(), 'ends_at' => now()->addDays(2)]);

        $this->assertSame(EstadoOferta::Programada, $campana->estado());
        $this->assertSame(EstadoOferta::Activa, $campana->estado(now()->addDay()->addMinute()));
        $this->assertSame(EstadoOferta::Finalizada, $campana->estado(now()->addDays(3)));

        $campana->active = false;
        $this->assertSame(EstadoOferta::Pausada, $campana->estado(now()->addDay()->addMinute()));
    }

    public function test_reservar_nunca_supera_las_unidades_de_la_oferta(): void
    {
        $item = $this->oferta($this->producto(), null, ['quantity' => 5, 'sold' => 3]);
        $copia = FlashSaleItem::find($item->id); // otra petición con el mismo dato "viejo"

        $this->assertTrue($item->reservar(2));
        $this->assertFalse($copia->reservar(1));
        $this->assertSame(5, $item->fresh()->sold);
    }
}
