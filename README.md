# Cómo implementar ventas flash y ofertas por tiempo limitado en Laravel

Proyecto de ejemplo en Laravel 13 para tiendas online: **campañas de ventas flash** con fecha de
inicio y fin, **cuenta regresiva** sincronizada con el servidor, **unidades limitadas sin
sobreventa** y **límite de compra por cliente**. Un resolutor central decide qué oferta se aplica y
el checkout garantiza que nadie compra más unidades de las que hay ni paga un precio que no vio.

Los importes se calculan con [brick/math](https://github.com/brick/math) (`BigDecimal`), sin
`float`.

![Ventas flash en Laravel](docs/img/portada-ventas-flash-laravel.jpg)

## Características

- **Campañas** con nombre, descripción, fechas de inicio y fin e interruptor para pausarlas al instante.
- **Productos en oferta** con **precio fijo** o **% de descuento**, unidades disponibles a ese precio y **límite por cliente** opcional.
- **Estados calculados con las fechas** (programada, activa, pausada, finalizada): no hace falta ningún cron para abrir o cerrar ofertas.
- **Cuenta regresiva** en la portada, la ficha del producto, el carrito y el panel. Usa la hora del servidor, así que funciona aunque el visitante tenga mal la hora, y recarga la página al terminar.
- **Sin sobreventa**: las unidades se reservan con un `UPDATE ... WHERE sold + n <= quantity` atómico, y el stock general igual.
- **Checkout seguro**: bloqueo atómico por cliente (evita saltarse el límite con dos pestañas), transacción y **firma de precios** (si la oferta termina o se agota mientras el cliente está en el carrito, el pedido no se crea y se le avisa).
- **Carrito inteligente**: si pides más unidades de las que entran en la oferta, el resto se cobra a precio normal y se muestra por separado.
- **Pedidos** que guardan el precio normal, el precio cobrado y la campaña que lo dio.
- **Resolutor de ofertas** (`App\Ofertas\ResolutorOfertas`) que resuelve todo el catálogo con tres consultas.
- **Panel de administración**: campañas con progreso de ventas, productos en oferta y pedidos. Valida precios, stock y que un producto no esté en dos campañas que se solapan.
- Datos de prueba con una campaña **en curso**, otra **programada** y otra **finalizada** (fechas relativas al momento del seeder).
- 28 pruebas con PHPUnit (tiempo, límites, concurrencia y panel).
- Interfaz en español con Blade y Bootstrap 5 por CDN (no hay que compilar nada).

## Requisitos

- PHP 8.3 o superior con las extensiones `pdo_sqlite` y `mbstring`
- Composer
- SQLite (o MySQL/MariaDB si prefieres, cambiando `DB_CONNECTION` en `.env`)

## Instalación

1. Clona el repositorio:
   ```bash
   git clone https://github.com/Baulcode/ventas-flash-laravel.git
   ```
2. Entra en la carpeta:
   ```bash
   cd ventas-flash-laravel
   ```
3. Instala las dependencias:
   ```bash
   composer install
   ```
4. Crea el archivo de entorno:
   ```bash
   cp .env.example .env
   ```
5. Genera la clave de la aplicación:
   ```bash
   php artisan key:generate
   ```
6. Crea la base de datos SQLite (si no existe):
   ```bash
   touch database/database.sqlite
   ```
7. Ejecuta las migraciones y carga los datos de prueba:
   ```bash
   php artisan migrate --seed
   ```
8. Arranca el servidor:
   ```bash
   php artisan serve
   ```
9. Abre http://127.0.0.1:8000 en el navegador.

Usuarios de prueba (contraseña `password` en todos):

| Email | Perfil |
|---|---|
| `admin@ejemplo.com` | Administrador: campañas y pedidos |
| `cliente@ejemplo.com` | Cliente |
| `cliente2@ejemplo.com` | Otro cliente, para probar los límites por cliente |

> Las campañas de ejemplo se crean con fechas relativas al momento de ejecutar el seeder. Si la
> oferta en curso ya terminó, vuelve a cargarlas con `php artisan migrate:fresh --seed`.

La zona horaria por defecto es `America/Lima`. Cámbiala con `APP_TIMEZONE` en `.env`.

## Uso

### Crear una venta flash

1. Entra como administrador y ve a **Campañas › Nueva campaña**.
2. Indica el nombre y las fechas de inicio y fin.
3. Añade los productos: tipo (precio fijo o % de descuento), valor, unidades en oferta y, si quieres, un máximo por cliente.
4. La campaña se abre y se cierra sola a la hora indicada. Para detenerla antes, desmarca **Activa**.

### Usar el resolutor en tu código

```php
use App\Ofertas\ResolutorOfertas;

$oferta = app(ResolutorOfertas::class)->para($producto, $cliente);

if ($oferta) {
    $oferta->precio;                // BigDecimal: precio de oferta
    $oferta->lista;                 // BigDecimal: precio normal
    $oferta->porcentajeAhorro();    // "40"
    $oferta->disponibles;           // unidades que quedan para todos
    $oferta->restantesCliente;      // unidades que le quedan a este cliente (null = sin límite)
    $oferta->unidadesConOferta(3);  // cuántas de 3 unidades van a precio de oferta
    $oferta->terminaEn();           // Carbon con el fin de la campaña
}

// Todo el catálogo con tres consultas:
$ofertas = app(ResolutorOfertas::class)->paraProductos($productos, $cliente);
```

### Mostrar una cuenta regresiva

```blade
<x-cuenta-regresiva :hasta="$campana->ends_at" al-terminar="¡Oferta finalizada!" />
```

### Reservar unidades sin sobreventa

```php
if (! $item->reservar(2)) {
    // otro cliente se llevó las últimas unidades
}
```

### Pruebas

```bash
php artisan test
```

## Artículos relacionados

| Artículo | Enlace |
|---|---|
| Cómo implementar precios especiales por cliente en Laravel | https://www.baulphp.com/download/precios-especiales-por-cliente-laravel/ |
| Cómo implementar un checkout de una sola página en Laravel 12 | https://www.baulphp.com/blog/checkout-una-sola-pagina-laravel-12/ |
| Cómo integrar Yape y Plin en tu tienda Laravel | https://www.baulphp.com/blog/integrar-yape-plin-tienda-laravel/ |
| Laravel vs Shopify vs WooCommerce: ¿cuál elegir para tu ecommerce? | https://www.baulphp.com/blog/laravel-vs-shopify-vs-woocommerce/ |

## Licencia

Proyecto de código abierto bajo la licencia [MIT](https://opensource.org/licenses/MIT).
