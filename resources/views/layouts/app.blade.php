<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Hora del servidor: la cuenta regresiva la usa para no depender del reloj del visitante --}}
    <meta name="hora-servidor" content="{{ now()->getTimestampMs() }}">
    <title>@yield('title', 'Tienda') · Ventas flash en Laravel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f6f7fb; }
        .navbar-brand span { color: #e11d48; }
        .producto-icono { font-size: 2.6rem; color: #e11d48; }
        .precio { font-weight: 700; font-size: 1.2rem; }
        .precio-oferta { color: #e11d48; }
        .table td, .table th { vertical-align: middle; }
        .banner-flash { background: linear-gradient(120deg, #e11d48, #f97316); color: #fff; border-radius: 1rem; }
        .cuenta-regresiva { font-variant-numeric: tabular-nums; font-weight: 700; letter-spacing: .02em; }
        .banner-flash .cuenta-regresiva { font-size: 1.6rem; background: rgba(0,0,0,.18); padding: .25rem .8rem; border-radius: .6rem; }
        .tarjeta-agotada { opacity: .6; }
        .progress { height: .55rem; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg bg-white border-bottom shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('tienda.index') }}"><i class="bi bi-lightning-charge-fill text-danger"></i> Tienda <span>Flash</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="{{ route('tienda.index') }}">Ofertas y catálogo</a></li>
                @auth
                    <li class="nav-item"><a class="nav-link" href="{{ route('pedidos.index') }}">Mis pedidos</a></li>
                @endauth
                @can('admin')
                    <li class="nav-item"><a class="nav-link" href="{{ route('admin.ofertas.index') }}"><i class="bi bi-stopwatch"></i> Campañas</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('admin.pedidos.index') }}">Pedidos</a></li>
                @endcan
            </ul>
            <a href="{{ route('carrito.index') }}" class="btn btn-sm btn-outline-dark me-3">
                <i class="bi bi-cart3"></i> Carrito <span class="badge text-bg-dark">{{ $cantidadCarrito }}</span>
            </a>
            @auth
                <span class="me-2 text-secondary small"><i class="bi bi-person-circle"></i> {{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-outline-secondary">Salir</button></form>
            @else
                <a class="btn btn-sm btn-danger" href="{{ route('login') }}">Iniciar sesión</a>
            @endauth
        </div>
    </div>
</nav>

<main class="container pb-5">
    @include('partials.flash')
    @yield('content')
</main>

<footer class="text-center text-secondary small pb-4">
    Proyecto de ejemplo · Ventas flash y ofertas por tiempo limitado en Laravel
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Cuenta regresiva: calcula el desfase entre el reloj del servidor y el del
    // navegador, así un visitante con la hora mal puesta ve el tiempo correcto.
    (function () {
        const servidor = Number(document.querySelector('meta[name="hora-servidor"]').content);
        const desfase = servidor - Date.now();
        const relojes = document.querySelectorAll('[data-cuenta-regresiva]');
        const dos = n => String(n).padStart(2, '0');

        function pintar() {
            const ahora = Date.now() + desfase;

            relojes.forEach(el => {
                const restante = Math.max(0, Number(el.dataset.cuentaRegresiva) - ahora);
                const s = Math.floor(restante / 1000);
                const d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60);

                el.textContent = (d > 0 ? d + ' d ' : '') + dos(h) + ':' + dos(m) + ':' + dos(s % 60);

                if (restante === 0 && !el.dataset.terminado) {
                    el.dataset.terminado = '1';
                    el.textContent = el.dataset.alTerminar || '00:00:00';
                    // El precio lo decide el servidor: recargamos para mostrar el estado real.
                    if (el.dataset.recargar !== undefined) setTimeout(() => location.reload(), 1500);
                }
            });
        }

        if (relojes.length) {
            pintar();
            setInterval(pintar, 1000);
        }
    })();
</script>
</body>
</html>
