<?php

namespace Database\Seeders;

use App\Models\FlashSale;
use App\Models\FlashSaleItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Las fechas de las campañas son relativas al momento de ejecutar el
     * seeder, así siempre hay una oferta en curso, una programada y una
     * finalizada para probar.
     */
    public function run(): void
    {
        User::create(['name' => 'Administrador', 'email' => 'admin@ejemplo.com', 'password' => 'password', 'is_admin' => true]);
        User::create(['name' => 'Lucía Torres', 'email' => 'cliente@ejemplo.com', 'password' => 'password']);
        User::create(['name' => 'Diego Ramos', 'email' => 'cliente2@ejemplo.com', 'password' => 'password']);

        $productos = collect([
            ['Audífonos inalámbricos Pulse', 'headphones', '189.00', 60, 'Bluetooth 5.3, cancelación de ruido y 30 horas de batería.'],
            ['Reloj inteligente Vita', 'smartwatch', '349.00', 40, 'Pantalla AMOLED, GPS y sensor de frecuencia cardiaca.'],
            ['Teclado mecánico K87', 'keyboard', '229.00', 35, 'Switches rojos, retroiluminación RGB y formato TKL.'],
            ['Mouse ergonómico M5', 'mouse2', '99.90', 80, 'Sensor de 8000 DPI, seis botones y conexión dual.'],
            ['Parlante portátil Boom', 'speaker', '159.00', 25, 'Resistente al agua IPX7 y 12 horas de música.'],
            ['Cargador rápido 65 W', 'lightning-charge', '119.00', 100, 'GaN, tres puertos y carga rápida para laptop.'],
            ['Webcam Full HD Vista', 'webcam', '179.00', 30, '1080p a 60 fps, micrófono doble y tapa de privacidad.'],
            ['Disco SSD portátil 1 TB', 'device-hdd', '399.00', 20, 'Hasta 1050 MB/s por USB-C.'],
        ])->mapWithKeys(fn ($p) => [$p[1] => Product::create([
            'name' => $p[0], 'slug' => Str::slug($p[0]), 'icon' => $p[1], 'price' => $p[2], 'stock' => $p[3], 'description' => $p[4],
        ])]);

        // En curso: termina en 2 horas y 15 minutos.
        $mediodia = FlashSale::create([
            'name' => 'Flash del mediodía',
            'slug' => 'flash-del-mediodia',
            'description' => 'Precios de locura por pocas horas y con unidades contadas.',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addMinutes(135),
        ]);
        $mediodia->items()->createMany([
            ['product_id' => $productos['headphones']->id, 'type' => FlashSaleItem::PORCENTAJE, 'value' => 40, 'quantity' => 20, 'sold' => 13, 'per_customer_limit' => 2],
            ['product_id' => $productos['smartwatch']->id, 'type' => FlashSaleItem::FIJO, 'value' => '249.00', 'quantity' => 10, 'sold' => 4, 'per_customer_limit' => 1],
            ['product_id' => $productos['mouse2']->id, 'type' => FlashSaleItem::PORCENTAJE, 'value' => 30, 'quantity' => 30, 'sold' => 9, 'per_customer_limit' => null],
            ['product_id' => $productos['speaker']->id, 'type' => FlashSaleItem::PORCENTAJE, 'value' => 50, 'quantity' => 8, 'sold' => 8, 'per_customer_limit' => 1],
        ]);

        // Programada: empieza mañana.
        $noche = FlashSale::create([
            'name' => 'Cyber noche',
            'slug' => 'cyber-noche',
            'description' => 'Tres horas de descuentos en periféricos.',
            'starts_at' => now()->addDay()->setTime(20, 0),
            'ends_at' => now()->addDay()->setTime(23, 0),
        ]);
        $noche->items()->createMany([
            ['product_id' => $productos['keyboard']->id, 'type' => FlashSaleItem::PORCENTAJE, 'value' => 35, 'quantity' => 15, 'per_customer_limit' => 1],
            ['product_id' => $productos['webcam']->id, 'type' => FlashSaleItem::FIJO, 'value' => '129.00', 'quantity' => 12, 'per_customer_limit' => 2],
        ]);

        // Finalizada la semana pasada.
        $pasada = FlashSale::create([
            'name' => 'Fin de semana tech',
            'slug' => 'fin-de-semana-tech',
            'starts_at' => now()->subDays(8)->startOfDay(),
            'ends_at' => now()->subDays(6)->startOfDay(),
        ]);
        $pasada->items()->create(['product_id' => $productos['device-hdd']->id, 'type' => FlashSaleItem::PORCENTAJE, 'value' => 20, 'quantity' => 10, 'sold' => 7]);
    }
}
