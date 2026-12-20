@extends('layouts.app')
@section('title', 'Campañas flash')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><i class="bi bi-stopwatch"></i> Campañas de ventas flash</h1>
    <a href="{{ route('admin.ofertas.create') }}" class="btn btn-danger"><i class="bi bi-plus-lg"></i> Nueva campaña</a>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table mb-0">
            <thead class="table-light">
                <tr><th>Campaña</th><th>Estado</th><th>Inicio</th><th>Fin</th><th>Productos</th><th style="width: 220px">Unidades vendidas</th><th></th></tr>
            </thead>
            <tbody>
            @forelse ($campanas as $campana)
                @php
                    $estado = $campana->estado();
                    $pct = $campana->unidades ? round($campana->vendidas * 100 / $campana->unidades) : 0;
                @endphp
                <tr>
                    <td class="fw-semibold">{{ $campana->name }}</td>
                    <td>
                        <span class="badge text-bg-{{ $estado->color() }}">{{ $estado->etiqueta() }}</span>
                        @if ($estado === \App\Ofertas\EstadoOferta::Activa)
                            <div class="small text-secondary">cierra en <x-cuenta-regresiva :hasta="$campana->ends_at" /></div>
                        @elseif ($estado === \App\Ofertas\EstadoOferta::Programada)
                            <div class="small text-secondary">abre en <x-cuenta-regresiva :hasta="$campana->starts_at" /></div>
                        @endif
                    </td>
                    <td class="small">{{ $campana->starts_at->format('d/m/Y H:i') }}</td>
                    <td class="small">{{ $campana->ends_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $campana->items_count }}</td>
                    <td>
                        <div class="progress"><div class="progress-bar bg-danger" style="width: {{ $pct }}%"></div></div>
                        <div class="small text-secondary">{{ (int) $campana->vendidas }} de {{ (int) $campana->unidades }} ({{ $pct }} %)</div>
                    </td>
                    <td class="text-end"><a href="{{ route('admin.ofertas.edit', $campana) }}" class="btn btn-sm btn-outline-primary">Editar</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-secondary py-4">No hay campañas todavía.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
