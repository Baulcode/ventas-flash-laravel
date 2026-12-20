<?php

namespace App\Providers;

use App\Models\User;
use App\Tienda\Carrito;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // /admin/ofertas/crear y /admin/ofertas/{oferta}/editar
        Route::resourceVerbs(['create' => 'crear', 'edit' => 'editar']);
    }

    public function boot(): void
    {
        Gate::define('admin', fn (User $user) => $user->is_admin);

        Paginator::useBootstrapFive();

        View::composer('layouts.app', function ($view) {
            $view->with('cantidadCarrito', app(Carrito::class)->cantidad());
        });
    }
}
