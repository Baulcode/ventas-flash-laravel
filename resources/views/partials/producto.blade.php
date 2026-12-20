{{-- $producto, $oferta (OfertaAplicable|null) y, opcionalmente, $item (FlashSaleItem) para mostrar "Agotado" --}}
@use('App\Ofertas\Formato')
@php
    $item ??= null;
    $agotado = $item && ! $oferta;
@endphp
<div class="card h-100 shadow-sm {{ $agotado ? 'tarjeta-agotada' : '' }}">
    <div class="card-body d-flex flex-column">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <i class="bi bi-{{ $producto->icon }} producto-icono"></i>
            @if ($oferta)
                <span class="badge text-bg-danger fs-6">-{{ $oferta->porcentajeAhorro() }} %</span>
            @elseif ($agotado)
                <span class="badge text-bg-secondary">Agotado</span>
            @endif
        </div>
        <h3 class="h6 mb-1"><a href="{{ route('tienda.show', $producto) }}" class="text-decoration-none text-dark stretched-link">{{ $producto->name }}</a></h3>

        <div class="mt-auto pt-2">
            @if ($oferta)
                <div>
                    <span class="precio precio-oferta">{{ Formato::moneda($oferta->precio) }}</span>
                    <del class="text-secondary small ms-1">{{ Formato::moneda($producto->price) }}</del>
                </div>
                <div class="progress mt-2" role="progressbar" aria-label="Unidades vendidas">
                    <div class="progress-bar bg-danger" style="width: {{ $oferta->item->porcentajeVendido() }}%"></div>
                </div>
                <div class="small text-secondary mt-1">
                    Vendidas {{ $oferta->item->sold }} de {{ $oferta->item->quantity }} · <strong class="text-danger">quedan {{ $oferta->disponibles }}</strong>
                </div>
                @if ($oferta->limiteAlcanzado())
                    <div class="small text-warning-emphasis mt-1"><i class="bi bi-exclamation-circle"></i> Ya compraste tu límite de {{ $oferta->item->per_customer_limit }} uds.</div>
                @elseif ($oferta->item->per_customer_limit)
                    <div class="small text-secondary">Máx. {{ $oferta->item->per_customer_limit }} uds. por cliente</div>
                @endif
            @else
                <span class="precio">{{ Formato::moneda($producto->price) }}</span>
                @if ($agotado)
                    <div class="small text-secondary mt-1">Oferta agotada: {{ $item->quantity }} de {{ $item->quantity }} vendidas</div>
                @endif
            @endif
        </div>
    </div>
</div>
