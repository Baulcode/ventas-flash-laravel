<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Tienda\Checkout;
use App\Tienda\CheckoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PedidoController extends Controller
{
    public function store(Request $request, Checkout $checkout): RedirectResponse
    {
        $datos = $request->validate(['firma' => ['required', 'string', 'size:64']]);

        try {
            $pedido = $checkout->confirmar($request->user(), $datos['firma']);
        } catch (CheckoutException $e) {
            return redirect()->route('carrito.index')->with('error', $e->getMessage());
        }

        return redirect()->route('pedidos.show', $pedido)->with('success', "Pedido {$pedido->number} confirmado.");
    }

    public function index(Request $request): View
    {
        $pedidos = $request->user()->orders()->withCount('items')->latest()->paginate(10);

        return view('pedidos.index', compact('pedidos'));
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless($order->user_id === $request->user()->id || $request->user()->is_admin, 403);

        return view('pedidos.show', ['pedido' => $order->load('items', 'user')]);
    }
}
