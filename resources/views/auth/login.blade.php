@extends('layouts.app')
@section('title', 'Iniciar sesión')
@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Iniciar sesión</h1>
                <form method="POST" action="{{ url('/login') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control" type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Contraseña</label>
                        <input class="form-control" type="password" id="password" name="password" required>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="remember" name="remember">
                        <label class="form-check-label" for="remember">Recordarme</label>
                    </div>
                    <button class="btn btn-danger w-100">Entrar</button>
                </form>
                <hr>
                <p class="small text-secondary mb-0">
                    Prueba con <code>cliente@ejemplo.com</code> o <code>admin@ejemplo.com</code> (contraseña <code>password</code>).
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
