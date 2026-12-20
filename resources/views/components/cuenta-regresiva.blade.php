@props(['hasta', 'alTerminar' => 'Finalizada', 'recargar' => true])
@php
    // El texto inicial ya sale calculado en el servidor: sin JavaScript también se ve el tiempo restante.
    $segundos = max(0, now()->diffInSeconds($hasta, false));
    $dias = intdiv((int) $segundos, 86400);
    $inicial = ($dias > 0 ? $dias.' d ' : '').gmdate('H:i:s', (int) $segundos % 86400);
@endphp
<span {{ $attributes->class('cuenta-regresiva') }}
      data-cuenta-regresiva="{{ $hasta->getTimestampMs() }}"
      data-al-terminar="{{ $alTerminar }}"
      @if ($recargar) data-recargar @endif
      title="{{ $hasta->format('d/m/Y H:i') }}">{{ $inicial }}</span>
