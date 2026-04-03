<!doctype html>
<html lang="es">
<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Portal del solicitante') - {{ session('current_tenant_name') ?: config('app.name', 'Sistema') }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link href="https://cdn.jsdelivr.net/npm/@tabler/core@latest/dist/css/tabler.min.css" rel="stylesheet"/>
    <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet"/>
@vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root{
            --inst-primary:#1f4e79;
            --inst-primary-rgb:31,78,121;
            --inst-primary-dark:#173a5b;
            --inst-accent:#5b8fb9;
            --inst-soft:#eef4f9;
            --inst-border:#d6e1ec;
            --inst-sidebar:#0f1c2e;
            --inst-sidebar-2:#14253b;
            --inst-sidebar-3:#1a314f;
            --inst-text:#243447;
            --inst-muted:#6b7a8c;

            --tblr-primary: var(--inst-primary);
            --tblr-link-color: var(--inst-primary);
            --tblr-border-color: var(--inst-border);
            --tblr-body-bg: #f4f7fb;
            --tblr-body-color: var(--inst-text);
            --tblr-card-border-color: rgba(31,78,121,.10);
            --tblr-card-box-shadow: 0 10px 30px rgba(19,44,76,.06);
        }

        html, body { min-height: 100%; }

        body{
            background:
                radial-gradient(circle at top right, rgba(91,143,185,.10), transparent 28%),
                linear-gradient(180deg, #f8fbfe 0%, #eef4f9 100%);
        }

        .app-shell{
            min-height: 100vh;
        }

        .app-sidebar{
            background: linear-gradient(180deg, var(--inst-sidebar) 0%, var(--inst-sidebar-2) 62%, var(--inst-sidebar-3) 100%);
            color: #eaf2fb;
            border-right: 1px solid rgba(255,255,255,.06);
        }

        .app-sidebar .navbar-brand{
            color: #fff !important;
        }

        .app-sidebar .brand-kicker{
            font-size: .72rem;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: rgba(234,242,251,.68);
        }

        .app-sidebar .brand-title{
            font-size: 1rem;
            font-weight: 700;
            color: #fff;
            line-height: 1.2;
        }

        .app-sidebar .nav-link{
            color: rgba(234,242,251,.78);
            border-radius: 14px;
            margin-bottom: .25rem;
            padding: .8rem .95rem;
            transition: .18s ease;
        }

        .app-sidebar .nav-link:hover{
            color: #fff;
            background: rgba(255,255,255,.08);
        }

        .app-sidebar .nav-link.active{
            color: #fff;
            background: linear-gradient(90deg, rgba(91,143,185,.28), rgba(255,255,255,.10));
            box-shadow: inset 0 0 0 1px rgba(255,255,255,.08);
        }

        .app-sidebar .nav-link .ti{
            font-size: 1.05rem;
            margin-right: .65rem;
            opacity: .95;
        }

        .sidebar-user{
            border: 1px solid rgba(255,255,255,.08);
            background: rgba(255,255,255,.05);
            border-radius: 16px;
            padding: 1rem;
        }

        .sidebar-user .avatar{
            background: rgba(255,255,255,.12);
            color: #fff;
            font-weight: 700;
        }

        .app-topbar{
            background: rgba(255,255,255,.82);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(31,78,121,.08);
        }

        .page-title-clean{
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--inst-primary-dark);
            margin: 0;
        }

        .page-kicker{
            font-size: .76rem;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: var(--inst-muted);
            margin-bottom: .15rem;
        }

        .main-wrap{
            max-width: none;
        }

        .page-section{
            padding: 1rem 1rem 1.25rem 1rem;
        }

        @media (min-width: 1200px){
            .page-section{
                padding: 1.25rem 1.5rem 1.5rem 1.5rem;
            }
        }

        .card{
            border-radius: 18px;
        }

        .card-soft{
            background: rgba(255,255,255,.88);
            backdrop-filter: blur(6px);
        }

        .metric-card{
            border-radius: 18px;
            border: 1px solid rgba(31,78,121,.10);
            background: linear-gradient(180deg, rgba(255,255,255,.95), rgba(244,248,252,.95));
            box-shadow: 0 12px 28px rgba(22,46,77,.06);
        }

        .metric-card .metric-icon{
            width: 2.6rem;
            height: 2.6rem;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(var(--inst-primary-rgb), .10);
            color: var(--inst-primary);
            font-size: 1.2rem;
        }

        .soft-badge{
            display:inline-flex;
            align-items:center;
            gap:.35rem;
            padding:.42rem .7rem;
            border-radius:999px;
            font-size:.76rem;
            font-weight:600;
            line-height:1;
        }

        .soft-badge-blue{ background:rgba(31,78,121,.10); color:#1f4e79; }
        .soft-badge-amber{ background:rgba(194,132,32,.12); color:#8a5d0c; }
        .soft-badge-green{ background:rgba(46,125,50,.12); color:#2e7d32; }
        .soft-badge-red{ background:rgba(198,40,40,.12); color:#b3261e; }
        .soft-badge-gray{ background:rgba(71,85,105,.10); color:#475569; }

        .toolbar-card{
            border-radius: 18px;
            background: rgba(255,255,255,.82);
        }

        .timeline-list{
            position: relative;
        }

        .timeline-item-app{
            position: relative;
            padding-left: 3rem;
            padding-bottom: 1.15rem;
        }

        .timeline-item-app:last-child{
            padding-bottom: 0;
        }

        .timeline-item-app::before{
            content:"";
            position:absolute;
            left:1rem;
            top:2.1rem;
            bottom:-.35rem;
            width:2px;
            background: linear-gradient(180deg, rgba(31,78,121,.16), rgba(31,78,121,.05));
        }

        .timeline-item-app:last-child::before{
            display:none;
        }

        .timeline-dot{
            position:absolute;
            left:0;
            top:.15rem;
            width:2rem;
            height:2rem;
            border-radius:999px;
            display:flex;
            align-items:center;
            justify-content:center;
            border:1px solid rgba(31,78,121,.12);
            background:#fff;
            color:var(--inst-primary);
            box-shadow:0 8px 18px rgba(19,44,76,.08);
        }

        .timeline-panel{
            border:1px solid rgba(31,78,121,.10);
            border-radius:16px;
            background:rgba(255,255,255,.92);
            padding:1rem 1rem .9rem 1rem;
        }

        .timeline-meta{
            font-size:.76rem;
            color:var(--inst-muted);
        }

        .file-chip{
            display:inline-flex;
            align-items:center;
            gap:.45rem;
            border:1px solid rgba(31,78,121,.10);
            background:rgba(31,78,121,.04);
            color:var(--inst-primary-dark);
            border-radius:12px;
            padding:.5rem .75rem;
            text-decoration:none;
        }

        .file-chip:hover{
            background:rgba(31,78,121,.08);
            color:var(--inst-primary-dark);
        }

        .section-title{
            font-size: 1rem;
            font-weight: 700;
            color: var(--inst-primary-dark);
            margin: 0;
        }

        .footer-line{
            color: #7b8794;
            font-size: .82rem;
        }

        .offcanvas-applicant{
            background: linear-gradient(180deg, var(--inst-sidebar) 0%, var(--inst-sidebar-2) 100%);
            color:#eaf2fb;
        }

        .offcanvas-applicant .nav-link{
            color: rgba(234,242,251,.82);
            border-radius: 14px;
        }

        .offcanvas-applicant .nav-link.active,
        .offcanvas-applicant .nav-link:hover{
            background: rgba(255,255,255,.09);
            color:#fff;
        }
        .mini-footer{
    margin-top: 1.5rem;
    padding-top: 1rem;
    border-top: 1px solid rgba(31,78,121,.08);
}

.mini-footer__inner{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:1rem;
    flex-wrap:wrap;
    font-size:.82rem;
    color:#7b8794;
}

.mini-footer__main,
.mini-footer__side{
    display:flex;
    align-items:center;
    gap:.5rem;
    flex-wrap:wrap;
}

.mini-footer__brand{
    font-weight:600;
    color:var(--inst-primary-dark);
}

.mini-footer__dot{
    opacity:.55;
}

.mini-footer__text{
    color:#7b8794;
}

.mini-footer__signature{
    color:#8a96a3;
}

.mini-footer__links{
    display:flex;
    align-items:center;
    gap:.75rem;
    flex-wrap:wrap;
}

.mini-footer__link{
    color:var(--inst-primary);
    text-decoration:none;
}

.mini-footer__link:hover{
    text-decoration:underline;
}

.app-sidebar .navbar-nav,
.offcanvas-applicant .navbar-nav {
    align-items: stretch;
    width: 100%;
}

.app-sidebar .nav-item {
    width: 100%;
}

.app-sidebar .nav-link,
.offcanvas-applicant .nav-link {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    text-align: left;
    width: 100%;
}

.app-sidebar .nav-link-title {
    flex: 1 1 auto;
    text-align: left;
}

.app-sidebar .nav-link-icon,
.offcanvas-applicant .nav-link i {
    flex: 0 0 auto;
}


    </style>

    @stack('styles')


</head>
<body>
<div class="page app-shell">
    <aside class="navbar navbar-vertical navbar-expand-lg app-sidebar d-none d-lg-flex">
        <div class="container-fluid">
            <h1 class="navbar-brand navbar-brand-autodark py-4 mb-2">
                <a href="{{ route('applicant.procedures.mine') }}" class="text-decoration-none">
                    <div class="brand-kicker">Portal del solicitante</div>
                    <div class="brand-title">
                        {{ session('current_tenant_name') ?: 'Portal de trámites' }}
                    </div>
                </a>
            </h1>

            <div class="navbar-nav w-100">
                <div class="nav-item">
                    <a class="nav-link {{ request()->routeIs('applicant.procedures.index') ? 'active' : '' }}"
                       href="{{ route('applicant.procedures.index') }}">
                        <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="ti ti-layout-grid"></i></span>
                        <span class="nav-link-title">Trámites disponibles</span>
                    </a>
                </div>

                <div class="nav-item">
                    <a class="nav-link {{ request()->routeIs('applicant.projects.create') ? 'active' : '' }}"
                       href="{{ route('applicant.projects.create') }}">
                        <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="ti ti-folder-plus"></i></span>
                        <span class="nav-link-title">Iniciar proyecto</span>
                    </a>
                </div>

                <div class="nav-item">
                    <a class="nav-link {{ request()->routeIs('applicant.projects.index') ? 'active' : '' }}"
                       href="{{ route('applicant.projects.index') }}">
                        <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="ti ti-folders"></i></span>
                        <span class="nav-link-title">Mis proyectos</span>
                    </a>
                </div>

                <div class="nav-item">
                    <a class="nav-link {{
                        request()->routeIs('applicant.procedures.mine')
                        || request()->routeIs('applicant.procedures.show')
                        || request()->routeIs('applicant.projects.requirements')
                            ? 'active'
                            : ''
                    }}"
                       href="{{ route('applicant.procedures.mine') }}">
                        <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="ti ti-file-text"></i></span>
                        <span class="nav-link-title">Mis trámites</span>
                    </a>
                </div>

   
@if(!empty($applicantAiEnabled))
    <div class="nav-item">
        <a class="nav-link {{ request()->routeIs('applicant.ai.*') ? 'active' : '' }}"
           href="{{ route('applicant.ai.index') }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="ti ti-sparkles"></i></span>
            <span class="nav-link-title">Asistente IA</span>
        </a>
    </div>
@endif


            </div>

            <div class="mt-auto w-100 pb-4">
                <div class="sidebar-user">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="avatar rounded">{{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}</span>
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">{{ auth()->user()->name }}</div>
                            <div class="small text-white-50 text-truncate">
                                {{ $currentRoleName ?? session('current_role_name') ?? 'Solicitante' }}
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-light w-100">
                            <i class="ti ti-logout me-1"></i>
                            Salir
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </aside>

    <div class="page-wrapper">
        <header class="navbar navbar-expand-md d-print-none app-topbar sticky-top">
            <div class="container-fluid px-3 px-xl-4">
                <button class="navbar-toggler d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#applicantSidebarMobile" aria-controls="applicantSidebarMobile">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="ms-2 ms-lg-0">
                    <div class="page-kicker">@yield('page_kicker', 'Portal del solicitante')</div>
                    <h2 class="page-title-clean">@yield('page_title', 'Mis trámites')</h2>
                </div>

                <div class="ms-auto d-flex align-items-center gap-2">
                    @yield('header_actions')

                    <span class="soft-badge soft-badge-blue d-none d-md-inline-flex">
                        <i class="ti ti-shield-check"></i>
                        {{ $currentRoleName ?? session('current_role_name') ?? 'Solicitante' }}
                    </span>
                </div>
            </div>
        </header>

        <div class="page-body">
            <div class="container-fluid main-wrap page-section">
                       <div
    id="app-flash-data"
    class="d-none"
    data-ok="{{ session('ok') }}"
    data-warning="{{ session('warning') }}"
    data-error="{{ session('error') }}"
    data-info="{{ session('info') }}"
></div>

                @if($errors->any())
                    <div class="alert alert-danger shadow-sm">
                        <div class="fw-semibold mb-1">Hay datos por corregir</div>
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

        

                @yield('page_header')

                @yield('content')

               @include('partials.mini-footer', [
    'footerBrand' => session('current_tenant_name') ?: 'Portal de trámites',
    'footerText' => 'Seguimiento del expediente del solicitante',
    'footerSignature' => 'SysApp · Gexia',
    'footerLinks' => [
        // ['label' => 'Soporte', 'url' => '#'],
        // ['label' => 'Contacto', 'url' => '#'],
    ],
])
            </div>
        </div>
    </div>
</div>

<div class="offcanvas offcanvas-start offcanvas-applicant" tabindex="-1" id="applicantSidebarMobile" aria-labelledby="applicantSidebarMobileLabel">
    <div class="offcanvas-header border-bottom border-light border-opacity-10">
        <div>
            <div class="brand-kicker">Portal del solicitante</div>
            <div class="brand-title" id="applicantSidebarMobileLabel">
                {{ session('current_tenant_name') ?: 'Portal de trámites' }}
            </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
    </div>

    <div class="offcanvas-body d-flex flex-column">
        <nav class="navbar-nav">
            <a class="nav-link {{ request()->routeIs('applicant.procedures.index') ? 'active' : '' }}"
               href="{{ route('applicant.procedures.index') }}">
                <i class="ti ti-layout-grid me-2"></i>Trámites disponibles
            </a>

            <a class="nav-link {{ request()->routeIs('applicant.projects.create') ? 'active' : '' }}"
               href="{{ route('applicant.projects.create') }}">
                <i class="ti ti-folder-plus me-2"></i>Iniciar proyecto
            </a>

            <a class="nav-link {{ request()->routeIs('applicant.projects.index') ? 'active' : '' }}"
               href="{{ route('applicant.projects.index') }}">
                <i class="ti ti-folders me-2"></i>Mis proyectos
            </a>

            <a class="nav-link {{
                request()->routeIs('applicant.procedures.mine')
                || request()->routeIs('applicant.procedures.show')
                || request()->routeIs('applicant.projects.requirements')
                    ? 'active'
                    : ''
            }}"
               href="{{ route('applicant.procedures.mine') }}">
                <i class="ti ti-file-text me-2"></i>Mis trámites
            </a>
 @if(!empty($applicantAiEnabled))
    <a class="nav-link {{ request()->routeIs('applicant.ai.*') ? 'active' : '' }}"
       href="{{ route('applicant.ai.index') }}">
        <i class="ti ti-sparkles me-2"></i>Asistente IA
    </a>
@endif
        </nav>


        <div class="mt-auto pt-4">
            <div class="small text-white-50 mb-1">{{ $currentRoleName ?? session('current_role_name') ?? 'Solicitante' }}</div>
            <div class="fw-semibold mb-3">{{ auth()->user()->name }}</div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-light w-100">
                    <i class="ti ti-logout me-1"></i>Salir
                </button>
            </form>
        </div>
    </div>
</div>
@yield('applicant_drawer')
<script src="https://cdn.jsdelivr.net/npm/@tabler/core@latest/dist/js/tabler.min.js"></script>
@stack('scripts')
</body>
</html>