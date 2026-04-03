<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gexia</title>
    <meta name="description" content="Plataforma corporativa interna de gestión de trámites">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="shortcut icon" href="{{ asset('assets/images/favicon.ico') }}">
    <link href="{{ asset('assets/libs/@iconscout/unicons/css/line.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('assets/libs/@mdi/font/css/materialdesignicons.min.css') }}" rel="stylesheet" type="text/css">
    <link rel="stylesheet" href="{{ asset('assets/css/tailwind.css') }}">

    @php
        $tenantDisplayName = session('current_tenant_name')
            ?: session('tenant_name')
            ?: 'Tenant base';

        $accessLabel = auth()->check() ? 'Usuario autorizado' : 'Acceso corporativo';

        $logoPublicPath = public_path('images/gexia-logo.png');
        $hasLogo = file_exists($logoPublicPath);
    @endphp

    <style>
        :root{
            --gx-bg: #f6f7f9;
            --gx-surface: #ffffff;
            --gx-surface-soft: #fbfbfc;
            --gx-border: #dde2e8;
            --gx-text: #2f3a45;
            --gx-text-soft: #6b7280;
            --gx-accent: #8b745f;
            --gx-accent-dark: #735e4d;
            --gx-accent-soft: #efe6de;
            --gx-header-footer: #e6ddd2;
        }

        body{
            margin: 0;
            background: var(--gx-bg);
            color: var(--gx-text);
        }

        .gx-header{
            background: var(--gx-header-footer);
            border-bottom: 1px solid #d4c9bc;
        }

        .gx-footer{
            background: var(--gx-header-footer);
            border-top: 1px solid #d4c9bc;
        }

        .gx-page{
            max-width: 1480px;
            margin: 0 auto;
            padding: 32px 24px 42px;
        }

        .gx-main{
            display: grid;
            grid-template-columns: minmax(0, 1.45fr) minmax(380px, 460px);
            gap: 30px;
            align-items: start;
        }

        .gx-cards{
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .gx-login-card,
        .gx-soft{
            background: var(--gx-surface);
            border: 1px solid var(--gx-border);
            border-radius: 22px;
            box-shadow: 0 14px 30px rgba(27, 39, 51, .05);
        }

        .gx-soft{
            background: var(--gx-surface-soft);
            padding: 24px;
        }

        .gx-logo-box{
            width: 88px;
            height: 88px;
            border-radius: 20px;
            background: linear-gradient(135deg, #ffffff 0%, #f4f4f5 100%);
            border: 1px dashed #cbbdad;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gx-accent);
            margin: 0 auto 18px auto;
        }

        .gx-input{
            width: 100%;
            border-radius: 14px;
            border: 1px solid #d7dde4;
            background: #fff;
            padding: .92rem 1rem;
            color: #25303b;
            outline: none;
            transition: .2s ease;
        }

        .gx-input:focus{
            border-color: var(--gx-accent);
            box-shadow: 0 0 0 3px rgba(139,116,95,.10);
        }

        .gx-btn{
            background: var(--gx-accent);
            border: 1px solid var(--gx-accent);
            color: #fff;
            transition: .2s ease;
        }

        .gx-btn:hover{
            background: var(--gx-accent-dark);
            border-color: var(--gx-accent-dark);
        }

        .gx-badge{
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border-radius: 999px;
            padding: 10px 14px;
            background: #f7f3ee;
            border: 1px solid #dfd2c5;
            color: var(--gx-accent-dark);
            font-size: 14px;
        }

        @media (max-width: 1180px){
            .gx-main{
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 780px){
            .gx-cards{
                grid-template-columns: 1fr;
            }

            .gx-page{
                padding: 22px 16px 30px;
            }
        }
    </style>
</head>
<body class="font-nunito text-base">
    <header class="gx-header">
        <div class="max-w-[1480px] mx-auto px-6 py-4 flex items-center justify-between gap-4">
            <div class="font-semibold text-lg" style="color: var(--gx-text);">Gexia</div>
            <div class="text-sm" style="color: var(--gx-text-soft);">{{ $tenantDisplayName }}</div>
        </div>
    </header>

    <main class="gx-page">
        <div class="gx-main">

            {{-- Izquierda --}}
            <section>
                <div class="mb-8">
                    <div class="mb-6">
                        <div class="gx-badge mb-4">
                            <span class="inline-flex h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                            Plataforma corporativa interna
                        </div>

                        <h1 class="text-4xl md:text-5xl font-bold tracking-tight mb-3" style="color: var(--gx-text);">
                            Gexia
                        </h1>

                        <p class="text-lg leading-relaxed max-w-3xl" style="color: var(--gx-text-soft);">
                            Plataforma interna para la gestión de trámites, expedientes, requisitos y seguimiento documental.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <span class="gx-badge"><i class="uil uil-check-circle"></i> Multi-tenant</span>
                        <span class="gx-badge"><i class="uil uil-check-circle"></i> Gestión documental</span>
                        <span class="gx-badge"><i class="uil uil-check-circle"></i> Seguimiento operativo</span>
                    </div>
                </div>

                <div class="gx-cards">
                    <div class="gx-soft">
                        <div class="size-12 rounded-xl flex items-center justify-center mb-4" style="background:#f2ebe4; color:var(--gx-accent-dark);">
                            <i class="uil uil-folder-open text-2xl"></i>
                        </div>
                        <h3 class="font-semibold text-lg mb-2">Expedientes organizados</h3>
                        <p class="text-sm leading-6" style="color: var(--gx-text-soft);">
                            Administra proyectos, trámites y requisitos dentro de una estructura clara y controlada.
                        </p>
                    </div>

                    <div class="gx-soft">
                        <div class="size-12 rounded-xl flex items-center justify-center mb-4" style="background:#f2ebe4; color:var(--gx-accent-dark);">
                            <i class="uil uil-file-check-alt text-2xl"></i>
                        </div>
                        <h3 class="font-semibold text-lg mb-2">Control documental</h3>
                        <p class="text-sm leading-6" style="color: var(--gx-text-soft);">
                            Centraliza carga, revisión, observaciones y reutilización de documentos.
                        </p>
                    </div>

                    <div class="gx-soft">
                        <div class="size-12 rounded-xl flex items-center justify-center mb-4" style="background:#f2ebe4; color:var(--gx-accent-dark);">
                            <i class="uil uil-clock text-2xl"></i>
                        </div>
                        <h3 class="font-semibold text-lg mb-2">Seguimiento continuo</h3>
                        <p class="text-sm leading-6" style="color: var(--gx-text-soft);">
                            Consulta estados, pendientes y avance general de cada trámite desde una sola vista.
                        </p>
                    </div>

                    <div class="gx-soft">
                        <div class="size-12 rounded-xl flex items-center justify-center mb-4" style="background:#f2ebe4; color:var(--gx-accent-dark);">
                            <i class="uil uil-shield-check text-2xl"></i>
                        </div>
                        <h3 class="font-semibold text-lg mb-2">Acceso corporativo</h3>
                        <p class="text-sm leading-6" style="color: var(--gx-text-soft);">
                            El acceso se otorga a cuentas autorizadas y el contexto del tenant se resuelve automáticamente.
                        </p>
                    </div>
                </div>
            </section>

            {{-- Derecha --}}
            <aside>
                @if($hasLogo)
                    <div class="gx-logo-box overflow-hidden bg-white">
                        <img src="{{ asset('images/gexia-logo.png') }}" alt="Gexia" class="max-h-16 max-w-[72px] object-contain">
                    </div>
                @else
                    <div class="gx-logo-box">
                        <div class="text-center">
                            <i class="uil uil-image text-3xl"></i>
                            <div class="text-[11px] mt-1 font-semibold">Logo</div>
                        </div>
                    </div>
                @endif

                <div class="gx-login-card overflow-hidden">
                    <div class="px-8 pt-8 pb-6 border-b" style="border-color: var(--gx-border);">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <div class="text-sm font-semibold mb-1" style="color: var(--gx-text-soft);">
                                    {{ $accessLabel }}
                                </div>
                                <h2 class="text-2xl font-bold" style="color: var(--gx-text);">
                                    Iniciar sesión
                                </h2>
                            </div>

                            <div class="size-14 rounded-2xl flex items-center justify-center"
                                 style="background: var(--gx-accent-soft); color: var(--gx-accent-dark);">
                                <i class="uil uil-signin text-2xl"></i>
                            </div>
                        </div>
                    </div>

                    <div class="p-8">
                        @auth
                            <div class="rounded-xl border p-4 mb-6 text-sm" style="background:#eef6ef; border-color:#b9d5bd; color:#31553a;">
                                Ya tienes una sesión activa en la plataforma.
                            </div>

                            <a href="{{ route('auth.redirect') }}"
                               class="w-full inline-flex items-center justify-center rounded-xl px-5 py-3.5 font-semibold gx-btn">
                                Continuar al portal
                            </a>
                        @else
                            @if (session('status'))
                                <div class="mb-5 rounded-xl border p-4 text-sm" style="background:#eef6ef; border-color:#b9d5bd; color:#31553a;">
                                    {{ session('status') }}
                                </div>
                            @endif

                            <form method="POST" action="{{ route('login') }}" class="space-y-5">
                                @csrf

                                <div>
                                    <label for="email" class="font-semibold" style="color: var(--gx-text);">
                                        Correo electrónico
                                    </label>
                                    <input id="email"
                                           name="email"
                                           type="email"
                                           value="{{ old('email') }}"
                                           required
                                           autofocus
                                           autocomplete="username"
                                           class="gx-input @error('email') border-red-400 @enderror"
                                           placeholder="nombre@empresa.com">
                                    @error('email')
                                        <div class="mt-2 text-sm text-red-600">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div>
                                    <label for="password" class="font-semibold" style="color: var(--gx-text);">
                                        Contraseña
                                    </label>
                                    <input id="password"
                                           name="password"
                                           type="password"
                                           required
                                           autocomplete="current-password"
                                           class="gx-input @error('password') border-red-400 @enderror"
                                           placeholder="Tu contraseña">
                                    @error('password')
                                        <div class="mt-2 text-sm text-red-600">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="flex items-center justify-between gap-3">
                                    <label for="remember" class="inline-flex items-center gap-2 text-sm" style="color: var(--gx-text-soft);">
                                        <input id="remember"
                                               name="remember"
                                               type="checkbox"
                                               class="rounded border-slate-300 text-[var(--gx-accent)] focus:ring-[var(--gx-accent)]"
                                               {{ old('remember') ? 'checked' : '' }}>
                                        Recordarme
                                    </label>

                                    @if (Route::has('password.request'))
                                        <a href="{{ route('password.request') }}"
                                           class="text-sm font-medium"
                                           style="color: var(--gx-accent-dark);">
                                            ¿Olvidaste tu contraseña?
                                        </a>
                                    @endif
                                </div>

                                <button type="submit"
                                        class="w-full inline-flex items-center justify-center rounded-xl px-5 py-3.5 font-semibold gx-btn">
                                    Entrar
                                </button>
                            </form>
                        @endauth

                        <div class="mt-6 pt-6 border-t text-sm" style="border-color: var(--gx-border); color: var(--gx-text-soft);">
                            Acceso restringido para personal autorizado.
                        </div>
                    </div>
                </div>
            </aside>

        </div>
    </main>

    <footer class="gx-footer">
        <div class="max-w-[1480px] mx-auto px-6 py-8 text-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-3" style="color: var(--gx-text-soft);">
            <div>
                © {{ now()->year }} Gexia. Plataforma interna de uso corporativo.
            </div>
            <div>
                Ing. Cesar J. Mendez · Ingeniería y software · 2291492441
            </div>
        </div>
    </footer>
</body>
</html>