<?php

namespace Tests;

use App\Models\FlashSale;
use App\Models\FlashSaleItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected function producto(string $precio = '100.00', int $stock = 50): Product
    {
        $nombre = 'Producto '.Str::random(6);

        return Product::create(['name' => $nombre, 'slug' => Str::slug($nombre), 'price' => $precio, 'stock' => $stock]);
    }

    /** Campaña que empezó hace una hora y termina dentro de dos. */
    protected function campana(array $atributos = []): FlashSale
    {
        return FlashSale::create($atributos + [
            'name' => 'Campaña de prueba',
            'slug' => 'campana-'.Str::random(6),
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHours(2),
            'active' => true,
        ]);
    }

    protected function oferta(Product $producto, ?FlashSale $campana = null, array $atributos = []): FlashSaleItem
    {
        return ($campana ?? $this->campana())->items()->create($atributos + [
            'product_id' => $producto->id,
            'type' => FlashSaleItem::PORCENTAJE,
            'value' => 25,
            'quantity' => 10,
            'sold' => 0,
            'per_customer_limit' => null,
        ]);
    }

    protected function cliente(): User
    {
        return User::factory()->create();
    }

    protected function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }
}
