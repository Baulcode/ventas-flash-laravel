@extends('layouts.app')
@section('title', 'Carrito')
@use('App\Ofertas\Formato')
@section('content')
<h1 class="h3 mb-3">Carrito</h1>

@if ($lineas->isEmpty())
    <div class="alert alert-light border">Tu carrito está vacío. <a href="{{ route('tienda.index') }}">Ver las ofertas</a>.</div>
@else
    <div class="card shadow-sm mb-3">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead class="table-light">
                    <tr><th>Producto</th><th style="width: 150px">Cantidad</th><th>Precio</th><th class="text-end">Subtotal</th></tr>
                </thead>
                <tbody>
                @foreach ($lineas as $linea)
                    <tr>
                        <td>
                            <a href="{{ route('tienda.show', $linea->producto) }}" class="fw-semibold text-decoration-none">{{ $linea->producto->name }}</a>
                            @if ($linea->oferta)
                                <div class="small text-danger">
                                    <i class="bi bi-lightning-charge-fill"></i> {{ $linea->oferta->campana()->name }} · termina en
                                    <x-cuenta-regresiva :hasta="$linea->oferta->terminaEn()" />
                                </div>
                            @endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route('carrito.actualizar', $linea->producto) }}" class="d-flex gap-1">
                                @csrf @method('PATCH')
                                <input type="number" name="cantidad" value="{{ $linea->cantidad }}" min="0" max="99" class="form-control form-control-sm">
                                <button class="btn btn-sm btn-outline-secondary" title="Actualizar"><i class="bi bi-arrow-repeat"></i></button>
                            </form>
                        </td>
                        <td class="small">
                            @if ($linea->conOferta > 0)
                                <div><span class="badge text-bg-danger">{{ $linea->conOferta }} × {{ Formato::moneda($linea->oferta->precio) }}</span> oferta</div>
                            @endif
                            @if ($linea->sinOferta > 0)
                                <div><span class="badge text-bg-light border">{{ $linea->sinOferta }} × {{ Formato::moneda($linea->producto->price) }}</span> precio normal</div>
                                @if ($linea->oferta && $linea->conOferta > 0)
                                    <div class="text-secondary">Solo {{ $linea->conOferta }} uds. entran en la oferta.</div>
                                @elseif ($linea->oferta?->limiteAlcanzado())
                                    <div class="text-warning-emphasis">Ya usaste tu límite de unidades en oferta.</div>
                                @endif
                            @endif
                        </td>
                        <td class="text-end">
                            @if ($linea->ahorro()->isPositive())
                                <del class="text-secondary small d-block">{{ Formato::moneda($linea->subtotalLista()) }}</del>
                            @endif
                            <strong>{{ Formato::moneda($linea->subtotal()) }}</strong>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="row justify-content-end">
        <div class="col-md-5">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between"><span>Precio normal</span><span>{{ Formato::moneda($totales['lista']) }}</span></div>
                    <div class="d-flex justify-content-between text-danger"><span>Ahorro por ofertas</span><span>-{{ Formato::moneda($totales['ahorro']) }}</span></div>
                    <hr>
                    <div class="d-flex justify-content-between fs-5 fw-bold"><span>Total</span><span>{{ Formato::moneda($totales['total']) }}</span></div>

                    @auth
                        <form method="POST" action="{{ route('pedidos.store') }}" class="mt-3">
                            @csrf
                            {{-- Firma de lo que estás viendo: si un precio cambia antes de confirmar, el pedido no se crea --}}
                            <input type="hidden" name="firma" value="{{ $firma }}">
                            <button class="btn btn-danger w-100"><i class="bi bi-bag-check"></i> Confirmar pedido</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-danger w-100 mt-3">Inicia sesión para comprar</a>
                    @endauth
                </div>
            </div>
        </div>
    </div>
@endif
@endsection
