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

        <div class="navbar-nav w-100 applicant-nav">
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
                        <span>Salir</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</aside>