@extends('layouts.app')
@section('title', 'Mis pedidos')
@use('App\Ofertas\Formato')
@section('content')
<h1 class="h3 mb-3">Mis pedidos</h1>

@if ($pedidos->isEmpty())
    <div class="alert alert-light border">Todavía no has hecho ningún pedido.</div>
@else
    <div class="card shadow-sm">
        <table class="table mb-0">
            <thead class="table-light"><tr><th>Pedido</th><th>Fecha</th><th>Líneas</th><th class="text-end">Ahorro</th><th class="text-end">Total</th></tr></thead>
            <tbody>
            @foreach ($pedidos as $pedido)
                <tr>
                    <td><a href="{{ route('pedidos.show', $pedido) }}">{{ $pedido->number }}</a></td>
                    <td>{{ $pedido->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $pedido->items_count }}</td>
                    <td class="text-end text-danger">{{ Formato::moneda($pedido->discount) }}</td>
                    <td class="text-end fw-semibold">{{ Formato::moneda($pedido->total) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $pedidos->links() }}</div>
@endif
@endsection
