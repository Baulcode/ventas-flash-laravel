<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FlashSaleItemRequest;
use App\Models\FlashSale;
use App\Models\FlashSaleItem;
use Illuminate\Http\RedirectResponse;

class OfertaItemController extends Controller
{
    public function store(FlashSaleItemRequest $request, FlashSale $oferta): RedirectResponse
    {
        $oferta->items()->create($request->validated());

        return redirect()->route('admin.ofertas.edit', $oferta)->with('success', 'Producto añadido a la campaña.');
    }

    public function destroy(FlashSale $oferta, FlashSaleItem $item): RedirectResponse
    {
        abort_unless($item->flash_sale_id === $oferta->id, 404);

        if ($item->sold > 0) {
            return back()->with('error', 'Ese producto ya tiene ventas en la campaña y no se puede quitar.');
        }

        $item->delete();

        return redirect()->route('admin.ofertas.edit', $oferta)->with('success', 'Producto quitado de la campaña.');
    }
}
