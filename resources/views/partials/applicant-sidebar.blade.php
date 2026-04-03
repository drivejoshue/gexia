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
        <nav class="navbar-nav applicant-nav">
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