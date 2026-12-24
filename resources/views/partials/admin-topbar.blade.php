<header class="admin-topbar">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mx-auto" style="max-width: 1140px;">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <button type="button"
                    class="btn btn-masuk d-lg-none px-3"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#offcanvasAdminMenu"
                    aria-controls="offcanvasAdminMenu"
                    aria-label="Buka menu navigasi">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
            <div class="min-w-0">
                <h1 class="h4 mb-0 text-truncate">@yield('page-title', 'Panel Admin')</h1>
                @hasSection('page-subtitle')
                    <p class="small text-secondary mb-0">@yield('page-subtitle')</p>
                @endif
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            @yield('page-actions')
        </div>
    </div>
</header>