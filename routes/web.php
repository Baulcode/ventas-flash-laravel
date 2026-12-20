<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CarritoController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\TiendaController;
use Illuminate\Support\Facades\Route;

// Tienda
Route::get('/', [TiendaController::class, 'index'])->name('tienda.index');
Route::get('/productos/{producto}', [TiendaController::class, 'show'])->name('tienda.show');
Route::get('/carrito', [CarritoController::class, 'index'])->name('carrito.index');
Route::post('/carrito/{producto}', [CarritoController::class, 'agregar'])->name('carrito.agregar');
Route::patch('/carrito/{producto}', [CarritoController::class, 'actualizar'])->name('carrito.actualizar');

Route::middleware('auth')->group(function () {
    Route::post('/pedidos', [PedidoController::class, 'store'])->middleware('throttle:10,1')->name('pedidos.store');
    Route::get('/mis-pedidos', [PedidoController::class, 'index'])->name('pedidos.index');
    Route::get('/pedidos/{order}', [PedidoController::class, 'show'])->name('pedidos.show');
});

// Acceso
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Panel de administración
Route::prefix('admin')->name('admin.')->middleware(['auth', 'can:admin'])->group(function () {
    Route::resource('ofertas', Admin\OfertaController::class)->except('show')
        ->parameters(['ofertas' => 'oferta']);
    Route::post('/ofertas/{oferta}/items', [Admin\OfertaItemController::class, 'store'])->name('ofertas.items.store');
    Route::delete('/ofertas/{oferta}/items/{item}', [Admin\OfertaItemController::class, 'destroy'])->name('ofertas.items.destroy');
    Route::get('/pedidos', [Admin\PedidoController::class, 'index'])->name('pedidos.index');
});
