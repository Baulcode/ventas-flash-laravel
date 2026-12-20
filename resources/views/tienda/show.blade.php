@extends('layouts.app')
@section('title', $producto->name)
@use('App\Ofertas\Formato')
@section('content')
<nav class="small mb-3"><a href="{{ route('tienda.index') }}">Tienda</a> / {{ $producto->name }}</nav>

<div class="card shadow-sm">
    <div class="card-body p-4">
        <div class="row g-4 align-items-center">
            <div class="col-md-4 text-center">
                <i class="bi bi-{{ $producto->icon }}" style="font-size: 7rem; color: #e11d48"></i>
            </div>
            <div class="col-md-8">
                <h1 class="h3">{{ $producto->name }}</h1>
                <p class="text-secondary">{{ $producto->description }}</p>

                @if ($oferta)
                    <div class="border border-danger-subtle rounded-3 p-3 mb-3 bg-danger-subtle bg-opacity-25">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <span class="badge text-bg-danger mb-1"><i class="bi bi-lightning-charge-fill"></i> {{ $oferta->campana()->name }}</span>
                                <div>
                                    <span class="precio precio-oferta fs-3">{{ Formato::moneda($oferta->precio) }}</span>
                                    <del class="text-secondary ms-2">{{ Formato::moneda($producto->price) }}</del>
                                    <span class="badge text-bg-danger ms-1">-{{ $oferta->porcentajeAhorro() }} %</span>
                                </div>
                            </div>
                            <div class="text-end">
                                <div class="small text-secondary">La oferta termina en</div>
                                <x-cuenta-regresiva :hasta="$oferta->terminaEn()" class="fs-4 text-danger" />
                            </div>
                        </div>
                        <div class="progress mt-3"><div class="progress-bar bg-danger" style="width: {{ $oferta->item->porcentajeVendido() }}%"></div></div>
                        <div class="small mt-1">Quedan <strong>{{ $oferta->disponibles }}</strong> unidades a este precio.
                            @if ($oferta->item->per_customer_limit)
                                Máximo {{ $oferta->item->per_customer_limit }} por cliente.
                            @endif
                        </div>
                        @if ($oferta->limiteAlcanzado())
                            <div class="small text-warning-emphasis mt-1">Ya compraste tu límite: si añades más, se cobrarán a precio normal.</div>
                        @else
                            <div class="small text-secondary mt-1">Las unidades que superen la oferta se cobran a precio normal.</div>
                        @endif
                    </div>
                @else
                    <p class="precio fs-3">{{ Formato::moneda($producto->price) }}</p>
                    @if ($proxima)
                        <div class="alert alert-info py-2">
                            <i class="bi bi-calendar-event"></i> Estará en oferta en «{{ $proxima->flashSale->name }}».
                            Empieza en <x-cuenta-regresiva :hasta="$proxima->flashSale->starts_at" al-terminar="¡Ya empezó!" />
                        </div>
                    @endif
                @endif

                <p class="small text-secondary">Stock total: {{ $producto->stock }} uds.</p>

                @if ($producto->stock > 0)
                    <form method="POST" action="{{ route('carrito.agregar', $producto) }}" class="d-flex gap-2" style="max-width: 320px">
                        @csrf
                        <input type="number" name="cantidad" value="1" min="1" max="99" class="form-control" style="max-width: 90px">
                        <button class="btn btn-danger flex-grow-1"><i class="bi bi-cart-plus"></i> Añadir al carrito</button>
                    </form>
                @else
                    <span class="badge text-bg-secondary">Sin stock</span>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
