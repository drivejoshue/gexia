<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="light scroll-smooth" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>OrbanaFlow</title>
    <meta name="description" content="Portal interno de gestión de trámites">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="shortcut icon" href="{{ asset('assets/images/favicon.ico') }}">
    <link href="{{ asset('assets/libs/@iconscout/unicons/css/line.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('assets/libs/@mdi/font/css/materialdesignicons.min.css') }}" rel="stylesheet" type="text/css">
    <link rel="stylesheet" href="{{ asset('assets/css/tailwind.css') }}">

    <style>
        .orbana-bg {
            background:
                radial-gradient(circle at top left, rgba(59,130,246,.18), transparent 30%),
                radial-gradient(circle at bottom right, rgba(14,165,233,.16), transparent 28%),
                linear-gradient(135deg, #0f172a 0%, #111827 40%, #1e293b 100%);
        }

        .orbana-glass {
            background: rgba(255,255,255,.08);
            border: 1px solid rgba(255,255,255,.12);
            backdrop-filter: blur(14px);
        }

        .orbana-input {
            @apply mt-2 w-full rounded-md border border-slate-200 bg-white/90 px-3 py-2.5 text-slate-900 outline-none duration-200 focus:border-blue-500 focus:ring-0;
        }
    </style>
</head>
<body class="font-nunito text-base text-slate-900 bg-slate-50">

    <section class="min-h-screen orbana-bg relative overflow-hidden">
        <div class="absolute inset-0 bg-[linear-gradient(to_bottom,rgba(15,23,42,.15),rgba(15,23,42,.55))]"></div>

        <div class="relative container mx-auto px-6 py-8 min-h-screen flex items-center">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center w-full">

                {{-- Columna izquierda: mini landing --}}
                <div class="lg:col-span-7 text-white">
                    <div class="max-w-2xl">
                        <div class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-4 py-2 text-sm text-slate-100 mb-6">
                            <span class="inline-flex h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
                            Portal interno de gestión de trámites
                        </div>

                        <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold leading-tight mb-5">
                            OrbanaFlow
                        </h1>

                        <p class="text-slate-200 text-lg md:text-xl leading-relaxed mb-8">
                            Centraliza expedientes, requisitos, seguimiento y control documental
                            en un solo portal interno. El tenant se resuelve automáticamente
                            según la membresía del usuario.
                        </p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
                            <div class="orbana-glass rounded-2xl p-5">
                                <div class="size-11 rounded-xl bg-blue-500/20 text-blue-200 flex items-center justify-center mb-4">
                                    <i class="uil uil-folder-open text-2xl"></i>
                                </div>
                                <h3 class="font-semibold text-lg mb-2">Expedientes claros</h3>
                                <p class="text-slate-200 text-sm leading-6">
                                    Organiza proyectos, trámites y requisitos sin perder contexto entre etapas.
                                </p>
                            </div>

                            <div class="orbana-glass rounded-2xl p-5">
                                <div class="size-11 rounded-xl bg-cyan-500/20 text-cyan-200 flex items-center justify-center mb-4">
                                    <i class="uil uil-file-check-alt text-2xl"></i>
                                </div>
                                <h3 class="font-semibold text-lg mb-2">Control documental</h3>
                                <p class="text-slate-200 text-sm leading-6">
                                    Reúne documentos, validaciones y trazabilidad operativa en un solo lugar.
                                </p>
                            </div>

                            <div class="orbana-glass rounded-2xl p-5">
                                <div class="size-11 rounded-xl bg-indigo-500/20 text-indigo-200 flex items-center justify-center mb-4">
                                    <i class="uil uil-clock text-2xl"></i>
                                </div>
                                <h3 class="font-semibold text-lg mb-2">Seguimiento continuo</h3>
                                <p class="text-slate-200 text-sm leading-6">
                                    Visualiza el estado actual de cada trámite y sus pendientes importantes.
                                </p>
                            </div>

                            <div class="orbana-glass rounded-2xl p-5">
                                <div class="size-11 rounded-xl bg-emerald-500/20 text-emerald-200 flex items-center justify-center mb-4">
                                    <i class="uil uil-shield-check text-2xl"></i>
                                </div>
                                <h3 class="font-semibold text-lg mb-2">Acceso controlado</h3>
                                <p class="text-slate-200 text-sm leading-6">
                                    Cada usuario entra con su cuenta y trabaja solo dentro del contexto asignado.
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-5 text-sm text-slate-200">
                            <div class="flex items-center gap-2">
                                <i class="uil uil-check-circle text-emerald-300 text-lg"></i>
                                Multi-tenant
                            </div>
                            <div class="flex items-center gap-2">
                                <i class="uil uil-check-circle text-emerald-300 text-lg"></i>
                                Requisitos y documentos
                            </div>
                            <div class="flex items-center gap-2">
                                <i class="uil uil-check-circle text-emerald-300 text-lg"></i>
                                Seguimiento interno
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Columna derecha: login integrado --}}
                <div class="lg:col-span-5">
                    <div class="max-w-md w-full ms-auto">
                        <div class="rounded-2xl bg-white shadow-2xl shadow-slate-900/20 border border-slate-200 overflow-hidden">
                            <div class="px-8 pt-8 pb-6 border-b border-slate-100">
                                <div class="flex items-center gap-3 mb-4">
                                    <div class="size-12 rounded-2xl bg-blue-600 text-white flex items-center justify-center shadow-lg shadow-blue-600/25">
                                        <i class="uil uil-signin text-2xl"></i>
                                    </div>
                                    <div>
                                        <div class="text-sm text-slate-500">Acceso al portal</div>
                                        <h2 class="text-2xl font-bold text-slate-900">Iniciar sesión</h2>
                                    </div>
                                </div>

                                <p class="text-slate-500 leading-6">
                                    Ingresa con tu cuenta asignada para continuar al portal interno.
                                </p>
                            </div>

                            <div class="p-8">
                                @auth
                                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 mb-6 text-emerald-800">
                                        Ya tienes una sesión activa.
                                    </div>

                                    <a href="{{ route('auth.redirect') }}"
                                       class="w-full inline-flex items-center justify-center rounded-md bg-blue-600 px-5 py-3 text-white font-semibold hover:bg-blue-700 duration-200">
                                        Continuar al portal
                                    </a>
                                @else
                                    @if (session('status'))
                                        <div class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                                            {{ session('status') }}
                                        </div>
                                    @endif

                                    <form method="POST" action="{{ route('login') }}" class="space-y-5">
                                        @csrf

                                        <div>
                                            <label for="email" class="font-semibold text-slate-700">
                                                Correo electrónico
                                            </label>
                                            <input id="email"
                                                   name="email"
                                                   type="email"
                                                   value="{{ old('email') }}"
                                                   required
                                                   autofocus
                                                   autocomplete="username"
                                                   class="mt-2 w-full rounded-md border border-slate-200 bg-white px-3 py-3 text-slate-900 outline-none duration-200 focus:border-blue-500 focus:ring-0 @error('email') border-red-400 @enderror"
                                                   placeholder="nombre@empresa.com">
                                            @error('email')
                                                <div class="mt-2 text-sm text-red-600">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div>
                                            <label for="password" class="font-semibold text-slate-700">
                                                Contraseña
                                            </label>
                                            <input id="password"
                                                   name="password"
                                                   type="password"
                                                   required
                                                   autocomplete="current-password"
                                                   class="mt-2 w-full rounded-md border border-slate-200 bg-white px-3 py-3 text-slate-900 outline-none duration-200 focus:border-blue-500 focus:ring-0 @error('password') border-red-400 @enderror"
                                                   placeholder="Tu contraseña">
                                            @error('password')
                                                <div class="mt-2 text-sm text-red-600">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="flex items-center justify-between gap-3">
                                            <label for="remember" class="inline-flex items-center gap-2 text-sm text-slate-600">
                                                <input id="remember"
                                                       name="remember"
                                                       type="checkbox"
                                                       class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                                       {{ old('remember') ? 'checked' : '' }}>
                                                Recordarme
                                            </label>

                                            @if (Route::has('password.request'))
                                                <a href="{{ route('password.request') }}"
                                                   class="text-sm font-medium text-blue-600 hover:text-blue-700">
                                                    ¿Olvidaste tu contraseña?
                                                </a>
                                            @endif
                                        </div>

                                        <button type="submit"
                                                class="w-full inline-flex items-center justify-center rounded-md bg-blue-600 px-5 py-3 text-white font-semibold hover:bg-blue-700 duration-200 shadow-lg shadow-blue-600/20">
                                            Entrar
                                        </button>
                                    </form>
                                @endauth

                                <div class="mt-6 pt-6 border-t border-slate-100">
                                    <div class="flex items-start gap-3 text-sm text-slate-500">
                                        <i class="uil uil-lock text-lg text-slate-400 mt-0.5"></i>
                                        <p>
                                            Acceso restringido para personal autorizado. El contexto del tenant y permisos
                                            se resuelven automáticamente al iniciar sesión.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="text-center text-xs text-slate-300 mt-5">
                            OrbanaFlow · Portal interno
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>
</body>
</html>