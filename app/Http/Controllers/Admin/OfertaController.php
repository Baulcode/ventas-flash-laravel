<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FlashSaleRequest;
use App\Models\FlashSale;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OfertaController extends Controller
{
    public function index(): View
    {
        $campanas = FlashSale::withCount('items')
            ->withSum('items as unidades', 'quantity')
            ->withSum('items as vendidas', 'sold')
            ->orderByDesc('starts_at')
            ->get();

        return view('admin.ofertas.index', compact('campanas'));
    }

    public function create(): View
    {
        return view('admin.ofertas.form', [
            'campana' => new FlashSale([
                'starts_at' => now()->addHour()->startOfHour(),
                'ends_at' => now()->addHours(5)->startOfHour(),
                'active' => true,
            ]),
        ]);
    }

    public function store(FlashSaleRequest $request): RedirectResponse
    {
        $campana = FlashSale::create($request->validated());

        return redirect()->route('admin.ofertas.edit', $campana)->with('success', 'Campaña creada. Ahora añade los productos en oferta.');
    }

    public function edit(FlashSale $oferta): View
    {
        $oferta->load('items.product');

        return view('admin.ofertas.form', [
            'campana' => $oferta,
            'productos' => Product::where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(FlashSaleRequest $request, FlashSale $oferta): RedirectResponse
    {
        $oferta->update($request->validated());

        return redirect()->route('admin.ofertas.edit', $oferta)->with('success', 'Campaña actualizada.');
    }

    public function destroy(FlashSale $oferta): RedirectResponse
    {
        if ($oferta->items()->where('sold', '>', 0)->exists()) {
            return back()->with('error', 'La campaña ya tiene ventas: desactívala en lugar de borrarla.');
        }

        $oferta->delete();

        return redirect()->route('admin.ofertas.index')->with('success', 'Campaña eliminada.');
    }
}
