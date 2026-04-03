<aside class="portal-sidebar">
    <div class="portal-sidebar-shell">
        <div class="portal-sidebar-head">
            <div class="portal-brand-wrap">
                <div class="portal-brand-eyebrow">Portal</div>
                <h1 class="portal-brand-title">{{ $tenantTitle }}</h1>
                <div class="portal-brand-sub">{{ $currentRole }}</div>
            </div>

            <button type="button" class="btn btn-sm btn-outline-secondary portal-mobile-toggle" data-sidebar-toggle>
                Menú
            </button>
        </div>

        <div class="portal-sidebar-scroll">
            <div class="portal-nav-group">
                <div class="portal-nav-title">Operación</div>

                <a class="portal-side-link {{ request()->routeIs('portal.dashboard') ? 'is-active' : '' }}"
                   href="{{ route('portal.dashboard') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="M4 13h6v7H4z"/>
                        <path d="M14 4h6v16h-6z"/>
                        <path d="M4 4h6v5H4z"/>
                    </svg>
                    <span class="portal-side-link-label">Inicio</span>
                </a>

                <a class="portal-side-link {{ request()->routeIs('portal.procedures.*') ? 'is-active' : '' }}"
                   href="{{ route('portal.procedures.index') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="M7 3h8l4 4v14H7z"/>
                        <path d="M15 3v4h4"/>
                        <path d="M10 12h4"/>
                        <path d="M10 16h4"/>
                    </svg>
                    <span class="portal-side-link-label">Trámites</span>
                </a>

                <a class="portal-side-link {{ request()->routeIs('portal.validation.*') ? 'is-active' : '' }}"
                   href="{{ route('portal.validation.index') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="M9 12l2 2l4 -4"/>
                        <path d="M12 3c7.2 0 8 4.8 8 9c0 7 -8 9 -8 9s-8 -2 -8 -9c0 -4.2 .8 -9 8 -9z"/>
                    </svg>
                    <span class="portal-side-link-label">Validación documental</span>
                </a>

                <a class="portal-side-link {{ request()->routeIs('portal.biologist.*') ? 'is-active' : '' }}"
                   href="{{ route('portal.biologist.index') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="M4 13h5"/>
                        <path d="M12 13h8"/>
                        <path d="M14 7h6"/>
                        <path d="M4 7h6"/>
                        <path d="M6 7a2 2 0 1 0 4 0a2 2 0 0 0 -4 0"/>
                        <path d="M10 13a2 2 0 1 0 4 0a2 2 0 0 0 -4 0"/>
                        <path d="M17 17a2 2 0 1 0 4 0a2 2 0 0 0 -4 0"/>
                        <path d="M4 17h11"/>
                    </svg>
                    <span class="portal-side-link-label">Revisión biológica</span>
                </a>

                <a class="portal-side-link {{ request()->routeIs('portal.filing-and-payment.*') ? 'is-active' : '' }}"
                   href="{{ route('portal.filing-and-payment.index') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="M7 3h10l4 4v11a3 3 0 0 1 -3 3h-11a3 3 0 0 1 -3 -3v-12a3 3 0 0 1 3 -3"/>
                        <path d="M14 3v4a1 1 0 0 0 1 1h4"/>
                        <path d="M8 13h8"/>
                        <path d="M8 17h6"/>
                    </svg>
                    <span class="portal-side-link-label">Presentación / pago / acuse</span>
                </a>

                <a class="portal-side-link {{ request()->routeIs('portal.publications.*') ? 'is-active' : '' }}"
                   href="{{ route('portal.publications.index') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="M5 4m0 2a2 2 0 0 1 2 -2h10a2 2 0 0 1 2 2v12a2 2 0 0 1 -2 2h-10a2 2 0 0 1 -2 -2z"/>
                        <path d="M8 8h8"/>
                        <path d="M8 12h8"/>
                        <path d="M8 16h5"/>
                    </svg>
                    <span class="portal-side-link-label">Publicaciones</span>
                </a>

                <a class="portal-side-link {{ request()->routeIs('portal.resolution.*') ? 'is-active' : '' }}"
                   href="{{ route('portal.resolution.index') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="M7 12l3 3l7 -7"/>
                        <path d="M5 12a7 7 0 1 0 14 0a7 7 0 1 0 -14 0"/>
                    </svg>
                    <span class="portal-side-link-label">Resolutivo</span>
                </a>

                <a class="portal-side-link {{ request()->routeIs('portal.guarantee-policy.*') ? 'is-active' : '' }}"
                   href="{{ route('portal.guarantee-policy.index') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="M12 3l7 4v5c0 5 -3.5 8 -7 9c-3.5 -1 -7 -4 -7 -9v-5l7 -4z"/>
                    </svg>
                    <span class="portal-side-link-label">Póliza de fianza</span>
                </a>

                <a class="portal-side-link {{ request()->routeIs('portal.works-evidence.*') ? 'is-active' : '' }}"
                   href="{{ route('portal.works-evidence.index') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="M4 19l4 -8l4 4l4 -6l4 10"/>
                        <path d="M4 19h16"/>
                    </svg>
                    <span class="portal-side-link-label">Evidencias de obra</span>
                </a>

                <a class="portal-side-link {{ request()->routeIs('portal.conditional-compliance.*') ? 'is-active' : '' }}"
                   href="{{ route('portal.conditional-compliance.index') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="M9 12l2 2l4 -4"/>
                        <path d="M12 3a9 9 0 1 0 9 9"/>
                    </svg>
                    <span class="portal-side-link-label">Cumplimiento de condicionales</span>
                </a>

                <a class="portal-side-link {{ request()->routeIs('portal.registry-closure.*') ? 'is-active' : '' }}"
                   href="{{ route('portal.registry-closure.index') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="M8 7h8"/>
                        <path d="M8 11h8"/>
                        <path d="M8 15h5"/>
                        <path d="M6 3h9l5 5v11a2 2 0 0 1 -2 2h-12a2 2 0 0 1 -2 -2v-14a2 2 0 0 1 2 -2"/>
                    </svg>
                    <span class="portal-side-link-label">Cierre de registro</span>
                </a>


          @if (!empty($tenantAiEnabled))
    <a class="portal-side-link {{ request()->routeIs('portal.ai.*') ? 'is-active' : '' }}"
       href="{{ route('portal.ai.index') }}">
        <svg xmlns="http://www.w3.org/2000/svg" class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
            <path d="M9.5 2a2.5 2.5 0 0 0 -2.5 2.5v1.5h-1a2 2 0 0 0 -2 2v3a2 2 0 0 0 2 2h1v2h-1a2 2 0 0 0 -2 2v1a2 2 0 0 0 2 2h3v-4h6v4h3a2 2 0 0 0 2 -2v-1a2 2 0 0 0 -2 -2h-1v-2h1a2 2 0 0 0 2 -2v-3a2 2 0 0 0 -2 -2h-1v-1.5a2.5 2.5 0 0 0 -2.5 -2.5h-5z"/>
            <path d="M9 12h6"/>
            <path d="M12 9v6"/>
        </svg>
        <span class="portal-side-link-label">Asistente IA</span>
    </a>
@endif


            </div>

            <div class="portal-nav-group">
                <div class="portal-nav-title">Configuración</div>

                @if($canManageCatalog)
                    <a class="portal-side-link {{ request()->routeIs('portal.catalog.*') ? 'is-active' : '' }}"
                       href="{{ route('portal.catalog.index') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.757.426 1.757 2.924 0 3.35a1.724 1.724 0 0 0-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 0 0-2.572 1.065c-.426 1.757-2.924 1.757-3.35 0a1.724 1.724 0 0 0-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 0 0-1.065-2.572c-1.757-.426-1.757-2.924 0-3.35a1.724 1.724 0 0 0 1.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path d="M9 12a3 3 0 1 0 6 0a3 3 0 0 0 -6 0"/>
                        </svg>
                        <span class="portal-side-link-label">Catálogo y flujo</span>
                    </a>
                @endif

                @if($canManageUsers)
                    <a class="portal-side-link {{ request()->routeIs('portal.users.*') ? 'is-active' : '' }}"
                       href="{{ route('portal.users.index') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path d="M9 7a4 4 0 1 0 0 8a4 4 0 0 0 0 -8"/>
                            <path d="M17 11a4 4 0 1 0 0 .01"/>
                            <path d="M3 21v-1a4 4 0 0 1 4 -4h4"/>
                            <path d="M17 17h6"/>
                            <path d="M20 14v6"/>
                        </svg>
                        <span class="portal-side-link-label">Usuarios</span>
                    </a>
                @endif

                <a class="portal-side-link {{ request()->routeIs('portal.manager-reusable.*') ? 'is-active' : '' }}"
                   href="{{ route('portal.manager-reusable.index') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="M7 3h8l4 4v14H7z"/>
                        <path d="M15 3v4h4"/>
                        <path d="M10 13h4"/>
                        <path d="M10 17h4"/>
                    </svg>
                    <span class="portal-side-link-label">Mis reutilizables</span>
                </a>
            </div>
        </div>

        <div class="portal-sidebar-foot">
            <div class="portal-user-card">
                <div class="portal-user-avatar">
                    {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                </div>
                <div class="portal-user-meta">
                    <div class="portal-user-name">{{ auth()->user()->name ?? 'Usuario' }}</div>
                    <div class="portal-user-role">{{ $currentRole }}</div>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary w-100">Salir</button>
            </form>
        </div>
    </div>
</aside>