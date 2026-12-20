<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\View\View;

class PedidoController extends Controller
{
    public function index(): View
    {
        $pedidos = Order::with('user')->withCount('items')->latest()->paginate(20);

        return view('admin.pedidos.index', compact('pedidos'));
    }
}
