@extends('layouts.guest')

@section('title', 'Iniciar sesión')

@section('content')
<div class="page page-center min-vh-100">
    <div class="container container-tight py-4">
        <div class="text-center mb-4">
            <h1 class="h2 mb-1">OrbanaFlow</h1>
            <div class="text-secondary">Ingreso al portal interno</div>
        </div>

        <form class="card card-md" method="POST" action="{{ route('login.attempt') }}">
            @csrf

            <div class="card-body">
                <h2 class="card-title text-center mb-4">Iniciar sesión</h2>

                <div class="mb-3">
                    <label class="form-label">Correo</label>
                    <input
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        class="form-control @error('email') is-invalid @enderror"
                        autocomplete="username"
                        autofocus
                        required
                    >
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Contraseña</label>
                    <input
                        type="password"
                        name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        autocomplete="current-password"
                        required
                    >
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" value="1">
                        <span class="form-check-label">Recordarme</span>
                    </label>
                </div>

                <div class="form-footer">
                    <button type="submit" class="btn btn-primary w-100">
                        Entrar
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection