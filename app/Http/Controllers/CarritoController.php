<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Tienda\Carrito;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarritoController extends Controller
{
    public function __construct(private Carrito $carrito) {}

    public function index(Request $request): View
    {
        $lineas = $this->carrito->lineas($request->user());

        return view('carrito.index', [
            'lineas' => $lineas,
            'totales' => $this->carrito->totales($lineas),
            'firma' => $this->carrito->firma($lineas),
        ]);
    }

    public function agregar(Request $request, Product $producto): RedirectResponse
    {
        abort_unless($producto->active, 404);

        $datos = $request->validate(['cantidad' => ['nullable', 'integer', 'min:1', 'max:99']]);

        if ($producto->stock < 1) {
            return back()->with('error', "«{$producto->name}» está agotado.");
        }

        $this->carrito->agregar($producto, $datos['cantidad'] ?? 1);

        return redirect()->route('carrito.index')->with('success', "«{$producto->name}» se añadió al carrito.");
    }

    public function actualizar(Request $request, Product $producto): RedirectResponse
    {
        $datos = $request->validate(['cantidad' => ['required', 'integer', 'min:0', 'max:99']]);

        $this->carrito->actualizar($producto, $datos['cantidad']);

        return redirect()->route('carrito.index');
    }
}
