<?php

namespace Tests\Feature;

use App\Models\FlashSale;
use App\Models\FlashSaleItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_cliente_no_entra_al_panel(): void
    {
        $this->actingAs($this->cliente())->get(route('admin.ofertas.index'))->assertForbidden();
    }

    public function test_las_pantallas_del_panel_cargan(): void
    {
        $campana = $this->campana();
        $this->oferta($this->producto(), $campana);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.ofertas.index'))->assertOk()->assertSee('Activa');
        $this->actingAs($admin)->get(route('admin.ofertas.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.ofertas.edit', $campana))->assertOk();
        $this->actingAs($admin)->get(route('admin.pedidos.index'))->assertOk();
    }

    public function test_crea_una_campana(): void
    {
        $this->actingAs($this->admin())->post(route('admin.ofertas.store'), [
            'name' => 'Cyber lunes',
            'starts_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'active' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('flash_sales', ['slug' => 'cyber-lunes', 'active' => true]);
    }

    public function test_el_fin_debe_ser_posterior_al_inicio(): void
    {
        $this->actingAs($this->admin())->post(route('admin.ofertas.store'), [
            'name' => 'Mal',
            'starts_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'ends_at' => now()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('ends_at');
    }

    public function test_el_precio_fijo_debe_ser_menor_que_el_normal(): void
    {
        $campana = $this->campana();
        $producto = $this->producto('100.00');

        $this->actingAs($this->admin())->post(route('admin.ofertas.items.store', $campana), [
            'product_id' => $producto->id, 'type' => FlashSaleItem::FIJO, 'value' => '120', 'quantity' => 5,
        ])->assertSessionHasErrors('value');
    }

    public function test_las_unidades_no_pueden_superar_el_stock(): void
    {
        $campana = $this->campana();
        $producto = $this->producto('100.00', stock: 4);

        $this->actingAs($this->admin())->post(route('admin.ofertas.items.store', $campana), [
            'product_id' => $producto->id, 'type' => FlashSaleItem::PORCENTAJE, 'value' => '10', 'quantity' => 5,
        ])->assertSessionHasErrors('quantity');
    }

    public function test_un_producto_no_puede_estar_en_dos_campanas_que_se_solapan(): void
    {
        $producto = $this->producto();
        $this->oferta($producto, $this->campana(['name' => 'Primera']));
        $segunda = $this->campana(['starts_at' => now(), 'ends_at' => now()->addDay()]);

        $this->actingAs($this->admin())->post(route('admin.ofertas.items.store', $segunda), [
            'product_id' => $producto->id, 'type' => FlashSaleItem::PORCENTAJE, 'value' => '10', 'quantity' => 5,
        ])->assertSessionHasErrors('product_id');

        // Una campaña posterior sí puede incluirlo.
        $despues = $this->campana(['starts_at' => now()->addDays(3), 'ends_at' => now()->addDays(4)]);
        $this->actingAs($this->admin())->post(route('admin.ofertas.items.store', $despues), [
            'product_id' => $producto->id, 'type' => FlashSaleItem::PORCENTAJE, 'value' => '10', 'quantity' => 5,
        ])->assertSessionHasNoErrors();
    }

    public function test_no_se_borra_una_campana_con_ventas(): void
    {
        $campana = $this->campana();
        $this->oferta($this->producto(), $campana, ['sold' => 1]);

        $this->actingAs($this->admin())->delete(route('admin.ofertas.destroy', $campana))->assertSessionHas('error');
        $this->assertModelExists($campana);
    }

    public function test_pausar_una_campana_corta_la_oferta_al_instante(): void
    {
        $campana = $this->campana();
        $producto = $this->producto();
        $this->oferta($producto, $campana);

        $this->actingAs($this->admin())->put(route('admin.ofertas.update', $campana), [
            'name' => $campana->name,
            'slug' => $campana->slug,
            'starts_at' => $campana->starts_at->format('Y-m-d\TH:i'),
            'ends_at' => $campana->ends_at->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        $this->assertFalse(FlashSale::find($campana->id)->active);
        $this->get(route('tienda.show', $producto))->assertDontSee('La oferta termina en');
    }
}
