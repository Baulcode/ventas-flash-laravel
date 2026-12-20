@extends('layouts.app')
@section('title', 'Ofertas flash')
@section('content')

@forelse ($campanas as $campana)
    <section class="mb-5">
        <div class="banner-flash p-4 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3 shadow">
            <div>
                <div class="text-uppercase small fw-semibold opacity-75"><i class="bi bi-lightning-charge-fill"></i> Venta flash</div>
                <h1 class="h2 mb-1">{{ $campana->name }}</h1>
                @if ($campana->description)<p class="mb-0 opacity-75">{{ $campana->description }}</p>@endif
            </div>
            <div class="text-end">
                <div class="small opacity-75 mb-1">Termina en</div>
                <x-cuenta-regresiva :hasta="$campana->ends_at" al-terminar="¡Oferta finalizada!" />
            </div>
        </div>

        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
            @foreach ($campana->items as $item)
                <div class="col">
                    @include('partials.producto', [
                        'producto' => $item->product,
                        // Solo hay precio de oferta si el resolutor lo da para esta campaña.
                        'oferta' => ($ofertas[$item->product_id] ?? null)?->item->is($item) ? $ofertas[$item->product_id] : null,
                        'item' => $item,
                    ])
                </div>
            @endforeach
        </div>
    </section>
@empty
    <div class="alert alert-light border mb-4"><i class="bi bi-hourglass-split"></i> Ahora mismo no hay ninguna venta flash en curso.</div>
@endforelse

@if ($proximas->isNotEmpty())
    <section class="mb-5">
        <h2 class="h5 mb-3"><i class="bi bi-calendar-event"></i> Próximas ofertas</h2>
        <div class="row g-3">
            @foreach ($proximas as $proxima)
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-info-subtle shadow-sm">
                        <div class="card-body">
                            <h3 class="h6 mb-1">{{ $proxima->name }}</h3>
                            <div class="small text-secondary mb-2">{{ $proxima->starts_at->format('d/m/Y H:i') }} – {{ $proxima->ends_at->format('d/m/Y H:i') }}</div>
                            <div class="mb-2">Empieza en <x-cuenta-regresiva :hasta="$proxima->starts_at" class="text-info-emphasis" al-terminar="¡Ya empezó!" /></div>
                            <div class="small text-secondary">{{ $proxima->items->pluck('product.name')->join(', ', ' y ') }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endif

<section>
    <h2 class="h5 mb-3">Todo el catálogo</h2>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
        @foreach ($productos as $producto)
            <div class="col">
                @include('partials.producto', ['producto' => $producto, 'oferta' => $ofertas[$producto->id], 'item' => null])
            </div>
        @endforeach
    </div>
</section>
@endsection
