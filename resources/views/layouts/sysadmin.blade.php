<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"/>
    <meta http-equiv="X-UA-Compatible" content="ie=edge"/>
    <meta name="csrf-token" content="{{ csrf_token() }}"/>

    <title>@yield('title', 'SysAdmin') - Orbana Flow</title>

    <link href="https://cdn.jsdelivr.net/npm/@tabler/core@latest/dist/css/tabler.min.css" rel="stylesheet"/>
    <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet"/>

    <style>
        :root{
            --sa-bg: #f5f7fb;
            --sa-surface: #ffffff;
            --sa-surface-soft: #f9fbfd;
            --sa-border: rgba(15, 23, 42, .08);
            --sa-border-strong: rgba(15, 23, 42, .12);
            --sa-shadow: 0 14px 34px rgba(15, 23, 42, .06);

            --sa-sidebar-w: 296px;
            --sa-header-h: 68px;

            --sa-primary: #206bc4;
            --sa-primary-soft: rgba(32, 107, 196, .10);
            --sa-primary-border: rgba(32, 107, 196, .18);
        }

        html, body{
            margin: 0;
            padding: 0;
            min-height: 100%;
            background: var(--sa-bg);
        }

        body{
            color: var(--tblr-body-color);
            text-rendering: optimizeLegibility;
        }

        .sysadmin-app{
            min-height: 100vh;
            background:
                radial-gradient(circle at top right, rgba(32,107,196,.04), transparent 26%),
                var(--sa-bg);
        }

        .sysadmin-screen-overlay{
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, .34);
            opacity: 0;
            pointer-events: none;
            transition: opacity .18s ease;
            z-index: 1035;
        }

        body.sysadmin-sidebar-mobile-open .sysadmin-screen-overlay{
            opacity: 1;
            pointer-events: auto;
        }

        .sysadmin-sidebar{
            position: fixed;
            inset: 0 auto 0 0;
            width: var(--sa-sidebar-w);
            padding: 1rem .85rem 1rem 1rem;
            z-index: 1040;
            display: flex;
        }

        .sysadmin-sidebar-shell{
            width: 100%;
            height: calc(100vh - 2rem);
            background: var(--sa-surface);
            border: 1px solid var(--sa-border);
            border-radius: 24px;
            box-shadow: var(--sa-shadow);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .sysadmin-sidebar-head{
            min-height: var(--sa-header-h);
            padding: 1rem 1rem .9rem;
            border-bottom: 1px solid var(--sa-border);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: .75rem;
            background: linear-gradient(180deg, rgba(15,23,42,.01), rgba(15,23,42,0));
        }

        .sysadmin-brand-wrap{
            min-width: 0;
        }

        .sysadmin-brand-eyebrow{
            font-size: .68rem;
            font-weight: 600;
            letter-spacing: .05em;
            color: var(--tblr-secondary);
            text-transform: uppercase;
            line-height: 1.1;
            margin-bottom: .22rem;
        }

        .sysadmin-brand-title{
            font-size: 1.05rem;
            font-weight: 600;
            line-height: 1.15;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 185px;
        }

        .sysadmin-brand-sub{
            font-size: .8rem;
            color: var(--tblr-secondary);
            margin-top: .2rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 185px;
        }

        .sysadmin-sidebar-scroll{
            flex: 1 1 auto;
            overflow-y: auto;
            padding: .95rem .8rem 1rem;
            display: flex;
            flex-direction: column;
            gap: .9rem;
        }

        .sysadmin-nav-group{
            display: flex;
            flex-direction: column;
            gap: .35rem;
            padding: .55rem;
            border: 1px solid var(--sa-border);
            border-radius: 18px;
            background: var(--sa-surface-soft);
        }

        .sysadmin-nav-title{
            padding: .18rem .4rem .35rem;
            font-size: .7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: var(--tblr-secondary);
        }

        .sysadmin-side-link{
            display: flex;
            align-items: center;
            gap: .72rem;
            padding: .72rem .78rem;
            border-radius: 14px;
            color: inherit;
            text-decoration: none;
            transition: background .15s ease, color .15s ease, border-color .15s ease, transform .15s ease;
            border: 1px solid transparent;
        }

        .sysadmin-side-link:hover{
            background: rgba(15, 23, 42, .04);
            color: inherit;
            transform: translateY(-1px);
        }

        .sysadmin-side-link.is-active{
            background: var(--sa-primary-soft);
            border-color: var(--sa-primary-border);
            color: var(--sa-primary);
        }

        .sysadmin-side-link .icon{
            width: 18px;
            height: 18px;
            flex: 0 0 auto;
        }

        .sysadmin-side-link-label{
            min-width: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sysadmin-sidebar-foot{
            border-top: 1px solid var(--sa-border);
            padding: .85rem;
            display: flex;
            flex-direction: column;
            gap: .7rem;
            background: #fff;
        }

        .sysadmin-user-card{
            border: 1px solid var(--sa-border);
            border-radius: 16px;
            background: var(--sa-surface-soft);
            padding: .72rem;
            display: flex;
            align-items: center;
            gap: .72rem;
        }

        .sysadmin-user-avatar{
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: var(--sa-primary-soft);
            color: var(--sa-primary);
            border: 1px solid var(--sa-primary-border);
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
        }

        .sysadmin-user-meta{
            min-width: 0;
        }

        .sysadmin-user-name,
        .sysadmin-user-role{
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sysadmin-user-name{
            font-weight: 600;
        }

        .sysadmin-user-role{
            font-size: .8rem;
            color: var(--tblr-secondary);
        }

        .sysadmin-main{
            margin-left: var(--sa-sidebar-w);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .sysadmin-header{
            position: sticky;
            top: 0;
            z-index: 1030;
            min-height: var(--sa-header-h);
            background: rgba(245, 247, 251, .84);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--sa-border);
        }

        .sysadmin-header-inner{
            min-height: var(--sa-header-h);
            padding: .95rem 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }

        .sysadmin-header-main{
            min-width: 0;
        }

        .sysadmin-header-title{
            margin: 0;
            font-size: 1rem;
            font-weight: 600;
            line-height: 1.1;
            letter-spacing: -.01em;
        }

        .sysadmin-header-sub{
            margin-top: .16rem;
            font-size: .81rem;
            color: var(--tblr-secondary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 720px;
        }

        .sysadmin-header-actions{
            display: flex;
            align-items: center;
            gap: .5rem;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .sysadmin-workspace{
            flex: 1 1 auto;
            padding: 1.15rem 1.25rem 1.5rem;
        }

        .sysadmin-footer{
            margin-top: auto;
            padding: 0 1.25rem 1rem;
        }

        .sysadmin-footer-inner{
            min-height: 54px;
            border-top: 1px solid var(--sa-border);
            padding-top: .8rem;
            color: var(--tblr-secondary);
            font-size: .8rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            flex-wrap: wrap;
        }

        .sysadmin-mobile-toggle{
            display: none;
        }

        @media (max-width: 991.98px){
            .sysadmin-mobile-toggle{
                display: inline-flex;
            }

            .sysadmin-sidebar{
                width: min(100vw, 320px);
                padding: 0;
                transform: translateX(-100%);
                transition: transform .18s ease;
            }

            .sysadmin-sidebar-shell{
                height: 100vh;
                border-radius: 0;
                border-left: 0;
                border-top: 0;
                border-bottom: 0;
            }

            body.sysadmin-sidebar-mobile-open .sysadmin-sidebar{
                transform: translateX(0);
            }

            .sysadmin-main{
                margin-left: 0;
            }

            .sysadmin-header-inner,
            .sysadmin-workspace,
            .sysadmin-footer{
                padding-left: .95rem;
                padding-right: .95rem;
            }

            .sysadmin-header-sub{
                max-width: 420px;
            }
        }

        @media (max-width: 767.98px){
            .sysadmin-header-inner{
                align-items: flex-start;
                flex-direction: column;
            }

            .sysadmin-header-actions{
                width: 100%;
                justify-content: flex-start;
            }
        }
    </style>

    @stack('styles')
</head>

@php
    $sysadminUserName = auth()->user()->name ?? 'Usuario';
    $sysadminInitial = strtoupper(substr($sysadminUserName, 0, 1));
@endphp

<body class="sysadmin-app">
<div class="sysadmin-screen-overlay" data-close-ui></div>

<aside class="sysadmin-sidebar">
    <div class="sysadmin-sidebar-shell">
        <div class="sysadmin-sidebar-head">
            <div class="sysadmin-brand-wrap">
                <div class="sysadmin-brand-eyebrow">Orbana Flow</div>
                <h1 class="sysadmin-brand-title">SysAdmin</h1>
                <div class="sysadmin-brand-sub">Control maestro</div>
            </div>

            <button type="button" class="btn btn-sm btn-outline-secondary sysadmin-mobile-toggle" data-sidebar-toggle>
                Menú
            </button>
        </div>

        <div class="sysadmin-sidebar-scroll">
            <div class="sysadmin-nav-group">
                <div class="sysadmin-nav-title">General</div>

                <a class="sysadmin-side-link {{ request()->routeIs('sysadmin.dashboard') ? 'is-active' : '' }}"
                   href="{{ route('sysadmin.dashboard') }}">
                    <i class="ti ti-layout-dashboard icon"></i>
                    <span class="sysadmin-side-link-label">Dashboard</span>
                </a>

                <a class="sysadmin-side-link {{ request()->routeIs('sysadmin.tenants.*') ? 'is-active' : '' }}"
                   href="{{ route('sysadmin.tenants.index') }}">
                    <i class="ti ti-building icon"></i>
                    <span class="sysadmin-side-link-label">Tenants</span>
                </a>
            </div>

            <div class="sysadmin-nav-group">
                <div class="sysadmin-nav-title">Próximamente</div>

                <div class="sysadmin-side-link text-muted">
                    <i class="ti ti-settings icon"></i>
                    <span class="sysadmin-side-link-label">Planes / licencias</span>
                </div>

                <div class="sysadmin-side-link text-muted">
                    <i class="ti ti-brain icon"></i>
                    <span class="sysadmin-side-link-label">IA / fuentes</span>
                </div>
            </div>
        </div>

        <div class="sysadmin-sidebar-foot">
            <div class="sysadmin-user-card">
                <div class="sysadmin-user-avatar">
                    {{ $sysadminInitial }}
                </div>
                <div class="sysadmin-user-meta">
                    <div class="sysadmin-user-name">{{ $sysadminUserName }}</div>
                    <div class="sysadmin-user-role">Platform Admin</div>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary w-100">
                    Salir
                </button>
            </form>
        </div>
    </div>
</aside>

<div class="sysadmin-main">
    <header class="sysadmin-header">
        <div class="sysadmin-header-inner">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button type="button" class="btn btn-outline-secondary sysadmin-mobile-toggle" data-sidebar-toggle>
                    Menú
                </button>

                <div class="sysadmin-header-main">
                    <h1 class="sysadmin-header-title">@yield('title', 'SysAdmin')</h1>
                    <div class="sysadmin-header-sub">@yield('header_subtitle', 'Administración global de plataforma')</div>
                </div>
            </div>

            <div class="sysadmin-header-actions">
                @yield('page_actions')
            </div>
        </div>
    </header>

    <div class="sysadmin-workspace">
        @yield('page-header')
        @yield('content')
    </div>

    <footer class="sysadmin-footer">
        <div class="sysadmin-footer-inner">
            <div>Orbana Flow · SysAdmin</div>
            <div>Control maestro de tenants, módulos y usuarios</div>
        </div>
    </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/@tabler/core@latest/dist/js/tabler.min.js"></script>
<script>
(function () {
    const body = document.body;

    document.addEventListener('click', function (e) {
        const sidebarToggle = e.target.closest('[data-sidebar-toggle]');
        if (sidebarToggle) {
            body.classList.toggle('sysadmin-sidebar-mobile-open');
            return;
        }

        if (e.target.matches('[data-close-ui]')) {
            body.classList.remove('sysadmin-sidebar-mobile-open');
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth >= 992) {
            body.classList.remove('sysadmin-sidebar-mobile-open');
        }
    });
})();
</script>

@stack('scripts')
</body>
</html>