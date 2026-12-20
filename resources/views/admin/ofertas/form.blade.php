@extends('layouts.app')
@section('title', $campana->exists ? 'Editar campaña' : 'Nueva campaña')
@use('App\Ofertas\Formato')
@use('App\Models\FlashSaleItem')
@section('content')
<nav class="small mb-3"><a href="{{ route('admin.ofertas.index') }}">Campañas</a> / {{ $campana->exists ? $campana->name : 'Nueva' }}</nav>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h1 class="h5 mb-0">{{ $campana->exists ? 'Datos de la campaña' : 'Nueva campaña' }}</h1>
                    @if ($campana->exists)
                        @php $estado = $campana->estado(); @endphp
                        <span class="badge text-bg-{{ $estado->color() }}">{{ $estado->etiqueta() }}</span>
                    @endif
                </div>
                <form method="POST" action="{{ $campana->exists ? route('admin.ofertas.update', $campana) : route('admin.ofertas.store') }}">
                    @csrf
                    @if ($campana->exists) @method('PUT') @endif
                    <div class="mb-3">
                        <label class="form-label" for="name">Nombre</label>
                        <input class="form-control" id="name" name="name" value="{{ old('name', $campana->name) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="description">Descripción</label>
                        <textarea class="form-control" id="description" name="description" rows="2">{{ old('description', $campana->description) }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="starts_at">Inicio</label>
                        <input class="form-control" type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at', $campana->starts_at?->format('Y-m-d\TH:i')) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="ends_at">Fin</label>
                        <input class="form-control" type="datetime-local" id="ends_at" name="ends_at" value="{{ old('ends_at', $campana->ends_at?->format('Y-m-d\TH:i')) }}" required>
                        <div class="form-text">Zona horaria: {{ config('app.timezone') }}</div>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="active" name="active" value="1" @checked(old('active', $campana->active))>
                        <label class="form-check-label" for="active">Activa (desmárcala para pausarla al instante)</label>
                    </div>
                    <button class="btn btn-danger w-100">Guardar</button>
                </form>
                @if ($campana->exists)
                    <form method="POST" action="{{ route('admin.ofertas.destroy', $campana) }}" class="mt-2" onsubmit="return confirm('¿Eliminar la campaña?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-link btn-sm text-danger p-0">Eliminar campaña</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    @if ($campana->exists)
        <div class="col-lg-8">
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white fw-semibold">Productos en oferta</div>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="table-light"><tr><th>Producto</th><th>Oferta</th><th>Vendidas</th><th>Límite</th><th class="text-end">Quedan</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($campana->items as $item)
                            <tr>
                                <td>{{ $item->product->name }}<div class="small text-secondary">Normal: {{ Formato::moneda($item->product->price) }}</div></td>
                                <td>
                                    <span class="fw-semibold text-danger">{{ Formato::moneda($item->precioOferta()) }}</span>
                                    <div class="small text-secondary">{{ $item->type === FlashSaleItem::FIJO ? 'Precio fijo' : '-'.rtrim(rtrim($item->value, '0'), '.').' %' }}</div>
                                </td>
                                <td style="min-width: 140px">
                                    <div class="progress"><div class="progress-bar bg-danger" style="width: {{ $item->porcentajeVendido() }}%"></div></div>
                                    <div class="small">{{ $item->sold }} / {{ $item->quantity }} @if ($item->agotado())<span class="badge text-bg-secondary">Agotado</span>@endif</div>
                                </td>
                                <td>{{ $item->per_customer_limit ? $item->per_customer_limit.' uds.' : 'Sin límite' }}</td>
                                <td class="text-end fw-semibold">{{ $item->disponibles() }}</td>
                                <td class="text-end">
                                    @if ($item->sold === 0)
                                        <form method="POST" action="{{ route('admin.ofertas.items.destroy', [$campana, $item]) }}">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" title="Quitar"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-secondary py-3">Añade el primer producto con el formulario de abajo.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-white fw-semibold">Añadir producto</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.ofertas.items.store', $campana) }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-md-4">
                            <label class="form-label small" for="product_id">Producto</label>
                            <select class="form-select" id="product_id" name="product_id" required>
                                @foreach ($productos as $producto)
                                    <option value="{{ $producto->id }}" @selected(old('product_id') == $producto->id)>{{ $producto->name }} ({{ Formato::moneda($producto->price) }}, stock {{ $producto->stock }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small" for="type">Tipo</label>
                            <select class="form-select" id="type" name="type">
                                <option value="{{ FlashSaleItem::PORCENTAJE }}" @selected(old('type') === FlashSaleItem::PORCENTAJE)>% dto.</option>
                                <option value="{{ FlashSaleItem::FIJO }}" @selected(old('type') === FlashSaleItem::FIJO)>Precio fijo</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small" for="value">Valor</label>
                            <input class="form-control" type="number" step="0.01" min="0.01" id="value" name="value" value="{{ old('value') }}" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small" for="quantity">Unidades</label>
                            <input class="form-control" type="number" min="1" id="quantity" name="quantity" value="{{ old('quantity', 10) }}" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small" for="per_customer_limit">Máx./cliente</label>
                            <input class="form-control" type="number" min="1" id="per_customer_limit" name="per_customer_limit" value="{{ old('per_customer_limit') }}" placeholder="—">
                        </div>
                        <div class="col-12"><button class="btn btn-outline-danger"><i class="bi bi-plus-lg"></i> Añadir a la campaña</button></div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
