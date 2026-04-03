<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Portal')</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link href="https://cdn.jsdelivr.net/npm/@tabler/core@latest/dist/css/tabler.min.css" rel="stylesheet"/>
    <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet"/>

    <style>
        :root{
            --pw-bg: #f5f7fb;
            --pw-surface: #ffffff;
            --pw-surface-soft: #f9fbfd;
            --pw-border: rgba(15, 23, 42, .08);
            --pw-border-strong: rgba(15, 23, 42, .12);
            --pw-shadow: 0 14px 34px rgba(15, 23, 42, .06);

            --pw-radius: 22px;
            --pw-radius-sm: 16px;

            --pw-sidebar-w: 304px;
            --pw-drawer-w: 420px;
            --pw-header-h: 68px;

            --pw-primary: #206bc4;
            --pw-primary-soft: rgba(32, 107, 196, .10);
            --pw-primary-border: rgba(32, 107, 196, .18);
            --pw-text-soft: #6b7280;
        }

        html, body{
            margin: 0;
            padding: 0;
            min-height: 100%;
            background: var(--pw-bg);
        }

        body{
            color: var(--tblr-body-color);
            font-weight: 400;
            text-rendering: optimizeLegibility;
        }

        .portal-app{
            min-height: 100vh;
            background:
                radial-gradient(circle at top right, rgba(32,107,196,.04), transparent 26%),
                var(--pw-bg);
        }

        .portal-screen-overlay{
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, .34);
            opacity: 0;
            pointer-events: none;
            transition: opacity .18s ease;
            z-index: 1035;
        }

        body.portal-sidebar-mobile-open .portal-screen-overlay,
        body.portal-drawer-open-mobile .portal-screen-overlay{
            opacity: 1;
            pointer-events: auto;
        }

        .portal-sidebar{
            position: fixed;
            inset: 0 auto 0 0;
            width: var(--pw-sidebar-w);
            padding: 1rem .85rem 1rem 1rem;
            z-index: 1040;
            display: flex;
        }

        .portal-sidebar-shell{
            width: 100%;
            height: calc(100vh - 2rem);
            background: var(--pw-surface);
            border: 1px solid var(--pw-border);
            border-radius: 24px;
            box-shadow: var(--pw-shadow);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .portal-sidebar-head{
            min-height: var(--pw-header-h);
            padding: 1rem 1rem .9rem;
            border-bottom: 1px solid var(--pw-border);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: .75rem;
            background: linear-gradient(180deg, rgba(15,23,42,.01), rgba(15,23,42,0));
        }

        .portal-brand-wrap{
            min-width: 0;
        }

        .portal-brand-eyebrow{
            font-size: .68rem;
            font-weight: 500;
            letter-spacing: .05em;
            color: var(--tblr-secondary);
            text-transform: uppercase;
            line-height: 1.1;
            margin-bottom: .22rem;
        }

        .portal-brand-title{
            font-size: 1.02rem;
            font-weight: 500;
            line-height: 1.15;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 188px;
        }

        .portal-brand-sub{
            font-size: .8rem;
            color: var(--tblr-secondary);
            margin-top: .2rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 188px;
        }

        .portal-sidebar-scroll{
            flex: 1 1 auto;
            overflow-y: auto;
            padding: .95rem .8rem 1rem;
            display: flex;
            flex-direction: column;
            gap: .9rem;
        }

        .portal-nav-group{
            display: flex;
            flex-direction: column;
            gap: .35rem;
            padding: .55rem;
            border: 1px solid var(--pw-border);
            border-radius: 18px;
            background: var(--pw-surface-soft);
        }

        .portal-nav-title{
            padding: .18rem .4rem .35rem;
            font-size: .7rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: var(--tblr-secondary);
        }

        .portal-side-link{
            display: flex;
            align-items: center;
            gap: .72rem;
            padding: .72rem .78rem;
            border-radius: 14px;
            color: inherit;
            text-decoration: none;
            transition: background .15s ease, color .15s ease, border-color .15s ease, transform .15s ease;
            border: 1px solid transparent;
            font-weight: 400;
        }

        .portal-side-link:hover{
            background: rgba(15, 23, 42, .04);
            color: inherit;
            transform: translateY(-1px);
        }

        .portal-side-link.is-active{
            background: var(--pw-primary-soft);
            border-color: var(--pw-primary-border);
            color: var(--pw-primary);
        }

        .portal-side-link .icon{
            width: 18px;
            height: 18px;
            stroke-width: 1.8;
            flex: 0 0 auto;
        }

        .portal-side-link-label{
            min-width: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .portal-sidebar-foot{
            border-top: 1px solid var(--pw-border);
            padding: .85rem;
            display: flex;
            flex-direction: column;
            gap: .7rem;
            background: #fff;
        }

        .portal-user-card{
            border: 1px solid var(--pw-border);
            border-radius: 16px;
            background: var(--pw-surface-soft);
            padding: .72rem;
            display: flex;
            align-items: center;
            gap: .72rem;
        }

        .portal-user-avatar{
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: var(--pw-primary-soft);
            color: var(--pw-primary);
            border: 1px solid var(--pw-primary-border);
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
        }

        .portal-user-meta{
            min-width: 0;
        }

        .portal-user-name,
        .portal-user-role{
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .portal-user-name{
            font-weight: 400;
        }

        .portal-user-role{
            font-size: .8rem;
            color: var(--tblr-secondary);
        }

        .portal-main{
            margin-left: var(--pw-sidebar-w);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        body.portal-has-drawer.portal-drawer-open .portal-main{
            margin-right: var(--pw-drawer-w);
        }

        .portal-header{
            position: sticky;
            top: 0;
            z-index: 1030;
            min-height: var(--pw-header-h);
            background: rgba(245, 247, 251, .84);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--pw-border);
        }

        .portal-header-inner{
            min-height: var(--pw-header-h);
            padding: .95rem 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }

        .portal-header-main{
            min-width: 0;
        }

        .portal-header-title{
            margin: 0;
            font-size: 1rem;
            font-weight: 500;
            line-height: 1.1;
            letter-spacing: -.01em;
        }

        .portal-header-sub{
            margin-top: .16rem;
            font-size: .81rem;
            color: var(--tblr-secondary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 720px;
        }

        .portal-header-actions{
            display: flex;
            align-items: center;
            gap: .5rem;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .portal-workspace{
            flex: 1 1 auto;
            padding: 1.15rem 1.25rem 1.5rem;
        }

        .portal-footer{
            margin-top: auto;
            padding: 0 1.25rem 1rem;
        }

        .portal-footer-inner{
            min-height: 54px;
            border-top: 1px solid var(--pw-border);
            padding-top: .8rem;
            color: var(--tblr-secondary);
            font-size: .8rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            flex-wrap: wrap;
        }

        .portal-mobile-toggle{
            display: none;
        }

        .portal-drawer{
            position: fixed;
            inset: 0 0 0 auto;
            width: var(--pw-drawer-w);
            background: #fff;
            border-left: 1px solid var(--pw-border);
            z-index: 1050;
            box-shadow: -12px 0 30px rgba(15, 23, 42, .08);
            transform: translateX(100%);
            transition: transform .18s ease;
            display: flex;
            flex-direction: column;
        }

        body.portal-has-drawer.portal-drawer-open .portal-drawer{
            transform: translateX(0);
        }

        .portal-drawer-head{
            min-height: var(--pw-header-h);
            padding: .85rem 1rem;
            border-bottom: 1px solid var(--pw-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
        }

        .portal-drawer-tabs{
            padding: .8rem 1rem .2rem;
            border-bottom: 1px solid var(--pw-border);
        }

        .portal-drawer-body{
            flex: 1 1 auto;
            overflow-y: auto;
            padding: 1rem;
        }

        .portal-tab-panel{
            display: none;
        }

        .portal-tab-panel.is-active{
            display: block;
        }

        .portal-viewer-frame{
            width: 100%;
            min-height: calc(100vh - 210px);
            border: 0;
            border-radius: 14px;
            background: #f8fafc;
        }

        .portal-viewer-empty{
            min-height: 240px;
            border: 1px dashed var(--pw-border-strong);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 1rem;
            color: var(--tblr-secondary);
            background: rgba(15, 23, 42, .02);
        }

        .badge{
            font-weight: 500;
        }

        @media (max-width: 1199.98px){
            body.portal-has-drawer.portal-drawer-open .portal-main{
                margin-right: 0;
            }

            .portal-drawer{
                width: min(100vw, 420px);
                transform: translateX(100%);
            }

            body.portal-has-drawer.portal-drawer-open-mobile .portal-drawer{
                transform: translateX(0);
            }
        }

        @media (max-width: 991.98px){
            .portal-mobile-toggle{
                display: inline-flex;
            }

            .portal-sidebar{
                width: min(100vw, 320px);
                padding: 0;
                transform: translateX(-100%);
                transition: transform .18s ease;
            }

            .portal-sidebar-shell{
                height: 100vh;
                border-radius: 0;
                border-left: 0;
                border-top: 0;
                border-bottom: 0;
            }

            body.portal-sidebar-mobile-open .portal-sidebar{
                transform: translateX(0);
            }

            .portal-main{
                margin-left: 0;
            }

            .portal-header-inner,
            .portal-workspace,
            .portal-footer{
                padding-left: .95rem;
                padding-right: .95rem;
            }

            .portal-header-sub{
                max-width: 420px;
            }
        }

        @media (max-width: 767.98px){
            .portal-header-inner{
                align-items: flex-start;
                flex-direction: column;
            }

            .portal-header-actions{
                width: 100%;
                justify-content: flex-start;
            }

            .portal-viewer-frame{
                min-height: 60vh;
            }
        }
    </style>

    @stack('styles')
</head>
@php
    $tenantTitle = session('current_tenant_name')
        ?? session('tenant_name')
        ?? ($currentTenantName ?? 'Tenant');

    $currentRole = $currentRoleName ?? session('current_role_name') ?? 'Operación interna';
    $hasDrawer = trim($__env->yieldContent('portal_drawer')) !== '';
    $headerSubtitle = trim($__env->yieldContent('header_subtitle'));

    $tenantId = (int) session('current_tenant_id');
    $authId = auth()->id();

    $permissionKeys = collect();

    if ($tenantId > 0 && $authId) {
        $permissionKeys = \Illuminate\Support\Facades\DB::table('tenant_user_memberships as tum')
            ->join('role_permissions as rp', 'rp.role_id', '=', 'tum.role_id')
            ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->where('tum.tenant_id', $tenantId)
            ->where('tum.user_id', $authId)
            ->where('tum.status', 'active')
            ->pluck('p.permission_key')
            ->unique()
            ->values();
    }

    $canManageCatalog = $permissionKeys->contains('catalog.manage');
    $canManageUsers = $permissionKeys->contains('users.manage');

    $tenantAiEnabled = false;

    if ($tenantId > 0) {
        $tenantAiEnabled = (bool) \Illuminate\Support\Facades\DB::table('tenant_ai_settings')
            ->where('tenant_id', $tenantId)
            ->value('enabled');
    }
@endphp

<body class="portal-app {{ $hasDrawer ? 'portal-has-drawer' : 'portal-no-drawer' }}">
<div class="portal-screen-overlay" data-close-ui></div>

@include('partials.portal-sidebar', [
    'tenantTitle' => $tenantTitle,
    'currentRole' => $currentRole,
    'canManageCatalog' => $canManageCatalog,
    'canManageUsers' => $canManageUsers,
    'tenantAiEnabled' => $tenantAiEnabled,
])

<div class="portal-main">
    <header class="portal-header">
        <div class="portal-header-inner">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button type="button" class="btn btn-outline-secondary portal-mobile-toggle" data-sidebar-toggle>
                    Menú
                </button>

                <div class="portal-header-main">
                    <h1 class="portal-header-title">@yield('title', 'Portal')</h1>
                    @if($headerSubtitle !== '')
                        <div class="portal-header-sub">{{ $headerSubtitle }}</div>
                    @endif
                </div>
            </div>

            <div class="portal-header-actions">
                @yield('workspace_header_actions')
                @if($hasDrawer)
                    <button type="button" class="btn btn-outline-secondary" data-drawer-toggle>
                        Timeline / visor
                    </button>
                @endif
            </div>
        </div>
    </header>

    <main class="portal-workspace">
        @yield('content')
    </main>

    <footer class="portal-footer">
        @include('partials.mini-footer', [
            'footerBrand' => session('current_tenant_name') ?: 'Portal de trámites',
            'footerText' => 'Seguimiento del expediente del solicitante',
            'footerSignature' => 'SysApp · Gexia',
            'footerLinks' => [],
        ])
    </footer>
</div>

@yield('portal_drawer')

<script src="https://cdn.jsdelivr.net/npm/@tabler/core@latest/dist/js/tabler.min.js"></script>
<script>
(function () {
    const body = document.body;
    const desktopMq = window.matchMedia('(min-width: 1200px)');
    const drawerStorageKey = 'portal_workspace_drawer_open';
    const hasDrawer = !!document.querySelector('.portal-drawer');

    function applyDrawerState(open) {
        if (!hasDrawer) {
            body.classList.remove('portal-drawer-open', 'portal-drawer-open-mobile');
            return;
        }

        if (desktopMq.matches) {
            body.classList.toggle('portal-drawer-open', !!open);
            body.classList.remove('portal-drawer-open-mobile');
        } else {
            body.classList.toggle('portal-drawer-open-mobile', !!open);
            body.classList.remove('portal-drawer-open');
        }
    }

    function saveDrawerState(open) {
        if (!hasDrawer) return;
        localStorage.setItem(drawerStorageKey, open ? '1' : '0');
    }

    function currentDrawerState() {
        if (!hasDrawer) return false;

        const saved = localStorage.getItem(drawerStorageKey);
        if (saved === null) {
            return desktopMq.matches;
        }

        return saved === '1';
    }

    function setDrawerOpen(open) {
        if (!hasDrawer) return;
        applyDrawerState(open);
        saveDrawerState(open);
    }

    function toggleDrawer() {
        if (!hasDrawer) return;

        const isOpen = desktopMq.matches
            ? body.classList.contains('portal-drawer-open')
            : body.classList.contains('portal-drawer-open-mobile');

        setDrawerOpen(!isOpen);
    }

    function setDrawerTab(tabName) {
        if (!hasDrawer) return;

        document.querySelectorAll('[data-drawer-tab]').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.drawerTab === tabName);
        });

        document.querySelectorAll('[data-drawer-panel]').forEach(panel => {
            panel.classList.toggle('is-active', panel.dataset.drawerPanel === tabName);
        });
    }

    function openDocument(url, title) {
        const iframe = document.querySelector('[data-workspace-viewer]');
        const titleNode = document.querySelector('[data-workspace-viewer-title]');
        const empty = document.querySelector('[data-workspace-viewer-empty]');
        const wrap = document.querySelector('[data-workspace-viewer-wrap]');

        if (!iframe || !wrap) return;

        iframe.src = url;

        if (titleNode) {
            titleNode.textContent = title || 'Documento';
        }

        if (empty) empty.classList.add('d-none');
        wrap.classList.remove('d-none');

        setDrawerTab('viewer');
        setDrawerOpen(true);
    }

    document.addEventListener('click', function (e) {
        const sidebarToggle = e.target.closest('[data-sidebar-toggle]');
        if (sidebarToggle) {
            body.classList.toggle('portal-sidebar-mobile-open');
            return;
        }

        const drawerToggle = e.target.closest('[data-drawer-toggle]');
        if (drawerToggle) {
            toggleDrawer();
            return;
        }

        const drawerTab = e.target.closest('[data-drawer-tab]');
        if (drawerTab) {
            setDrawerTab(drawerTab.dataset.drawerTab);
            return;
        }

        const docBtn = e.target.closest('[data-open-doc]');
        if (docBtn) {
            e.preventDefault();
            openDocument(docBtn.dataset.docUrl, docBtn.dataset.docTitle || 'Documento');
            return;
        }

        if (e.target.matches('[data-close-ui]')) {
            body.classList.remove('portal-sidebar-mobile-open', 'portal-drawer-open-mobile');
        }
    });

    window.addEventListener('resize', function () {
        applyDrawerState(currentDrawerState());
    });

    window.PortalWorkspace = {
        openDrawer: function () { setDrawerOpen(true); },
        closeDrawer: function () { setDrawerOpen(false); },
        setDrawerTab,
        openDocument,
    };

    applyDrawerState(currentDrawerState());
    if (hasDrawer) {
        setDrawerTab('timeline');
    }
})();
</script>

@stack('scripts')
</body>
</html>