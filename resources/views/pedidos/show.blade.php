@extends('layouts.app')
@section('title', 'Pedido '.$pedido->number)
@use('App\Ofertas\Formato')
@section('content')
<h1 class="h3 mb-1">Pedido {{ $pedido->number }}</h1>
<p class="text-secondary">{{ $pedido->created_at->format('d/m/Y H:i') }} · {{ $pedido->user->name }}</p>

<div class="card shadow-sm mb-3">
    <table class="table mb-0">
        <thead class="table-light"><tr><th>Producto</th><th>Precio aplicado</th><th class="text-end">Cant.</th><th class="text-end">P. normal</th><th class="text-end">P. unitario</th><th class="text-end">Total</th></tr></thead>
        <tbody>
        @foreach ($pedido->items as $item)
            <tr>
                <td>{{ $item->name }}</td>
                <td>
                    @if ($item->flash_sale_item_id)
                        <span class="badge text-bg-danger"><i class="bi bi-lightning-charge-fill"></i> {{ $item->price_label }}</span>
                    @else
                        <span class="badge text-bg-light border">{{ $item->price_label }}</span>
                    @endif
                </td>
                <td class="text-end">{{ $item->quantity }}</td>
                <td class="text-end text-secondary">{{ Formato::moneda($item->list_price) }}</td>
                <td class="text-end">{{ Formato::moneda($item->unit_price) }}</td>
                <td class="text-end fw-semibold">{{ Formato::moneda($item->total) }}</td>
            </tr>
        @endforeach
        </tbody>
        <tfoot>
            <tr><td colspan="5" class="text-end">Precio normal</td><td class="text-end">{{ Formato::moneda($pedido->subtotal) }}</td></tr>
            <tr class="text-danger"><td colspan="5" class="text-end">Ahorro por ofertas</td><td class="text-end">-{{ Formato::moneda($pedido->discount) }}</td></tr>
            <tr class="fs-5"><td colspan="5" class="text-end fw-bold">Total</td><td class="text-end fw-bold">{{ Formato::moneda($pedido->total) }}</td></tr>
        </tfoot>
    </table>
</div>
<a href="{{ route('pedidos.index') }}" class="btn btn-outline-secondary">Volver a mis pedidos</a>
@endsection
