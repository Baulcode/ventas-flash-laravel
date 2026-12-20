<?php

namespace App\Http\Controllers;

use App\Models\FlashSale;
use App\Models\Product;
use App\Ofertas\ResolutorOfertas;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TiendaController extends Controller
{
    public function index(Request $request, ResolutorOfertas $resolutor): View
    {
        $productos = Product::where('active', true)->orderBy('name')->get();
        $ofertas = $resolutor->paraProductos($productos, $request->user());

        // Campañas en curso con sus productos (incluidos los agotados, para mostrar "Agotado").
        $campanas = FlashSale::vigentes()
            ->with(['items' => fn ($q) => $q->orderBy('id'), 'items.product'])
            ->orderBy('ends_at')
            ->get();

        $proximas = FlashSale::proximas()
            ->with('items.product')
            ->orderBy('starts_at')
            ->limit(3)
            ->get();

        return view('tienda.index', compact('productos', 'ofertas', 'campanas', 'proximas'));
    }

    public function show(Request $request, Product $producto, ResolutorOfertas $resolutor): View
    {
        abort_unless($producto->active, 404);

        $oferta = $resolutor->para($producto, $request->user());

        $proxima = $producto->flashSaleItems()
            ->whereHas('flashSale', fn ($q) => $q->proximas())
            ->with('flashSale')
            ->get()
            ->sortBy('flashSale.starts_at')
            ->first();

        return view('tienda.show', compact('producto', 'oferta', 'proxima'));
    }
}
