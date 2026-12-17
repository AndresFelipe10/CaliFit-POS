<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@hasSection('title')@yield('title') | @endif{{ config('app.name', 'CaliFit POS') }} — SaborCaliFit Bochalema</title>
    @include('partials.brand-head')

    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --califit-primary: #10B981;
            --califit-primary-hover: #059669;
            --califit-primary-light: #D1FAE5;
            --califit-dark: #111827;
            --califit-surface: #1F2937;
            --califit-bg: #F9FAFB;
            --califit-accent: #34D399;
            --bs-primary: #10B981;
            --bs-primary-rgb: 16, 185, 129;
            --bs-font-sans-serif: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
            --bs-body-font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
            --bs-font-monospace: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        html, body, input, select, textarea, button, table, .form-control, .form-select, .btn, .badge, .modal-title {
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        body {
            font-size: 0.9375rem;
            background-color: #F4F7FA;
            color: var(--califit-dark);
            min-height: 100vh;
            overflow-x: clip;
            -webkit-font-smoothing: antialiased;
        }
        h1, h2, h3, h4, h5, h6, .h1, .h2, .h3, .h4, .h5, .h6 {
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
            letter-spacing: -0.015em;
            line-height: 1.25;
        }
        .fw-black {
            font-weight: 800 !important;
        }
        .font-monospace:not(pre):not(code) {
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif !important;
            font-variant-numeric: tabular-nums !important;
        }
        .font-monospace, .badge, td, th, .califit-kpi-value, .cop-currency-input, .cop-qty-input, .currency-input {
            font-variant-numeric: tabular-nums;
        }
        /* Sistema visual unificado CaliFit POS */
        .califit-page-title {
            font-size: 1.375rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #111827;
            line-height: 1.25;
            margin-bottom: 0.2rem;
            display: flex;
            align-items: center;
            gap: 0.45rem;
        }
        .califit-page-subtitle {
            font-size: 0.84rem;
            color: #64748B;
            margin-bottom: 0;
        }
        .califit-header-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            align-items: center;
        }
        .califit-header-actions .btn {
            min-height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            font-size: 0.825rem;
            font-weight: 600;
        }
        .califit-kpi-card {
            border-radius: 0.875rem !important;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 1rem 1.05rem !important;
        }
        .califit-kpi-label {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748B;
            line-height: 1.25;
        }
        .califit-kpi-value {
            font-size: 1.375rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            line-height: 1.2;
            margin: 0.2rem 0;
        }
        .califit-kpi-icon {
            width: 42px;
            height: 42px;
            border-radius: 9999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 1.15rem;
        }
        .card.shadow-sm {
            border: 1px solid rgba(15, 23, 42, 0.06) !important;
        }
        .card.rounded-3, .card.rounded-4 {
            border-radius: 0.875rem !important;
        }
        .table thead th {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748B;
            padding-top: 0.75rem;
            padding-bottom: 0.75rem;
            border-bottom-color: #E2E8F0;
        }
        .table tbody td {
            padding-top: 0.68rem;
            padding-bottom: 0.68rem;
            vertical-align: middle;
        }
        .main-content > main.container > .container-fluid {
            padding-left: 0 !important;
            padding-right: 0 !important;
            padding-top: 0 !important;
        }
        i.bi {
            flex-shrink: 0;
            vertical-align: -0.125em;
        }
        .sidebar-nav-container .nav-link,
        .btn {
            max-width: 100%;
        }
        select.form-select {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            padding-right: 2rem;
            background-position: right 0.65rem center;
            background-repeat: no-repeat;
        }

        .navbar-califit, .sidebar-califit {
            background-color: var(--califit-dark);
            color: #FFFFFF;
        }

        .btn-califit {
            background-color: var(--califit-primary);
            color: #FFFFFF;
            font-weight: 600;
            border: none;
        }

        .btn-califit:hover {
            background-color: var(--califit-primary-hover);
            color: #FFFFFF;
        }

        /* Paleta Oficial CaliFit: Cero Botones Azules y Pestañas Esmeralda */
        .btn-primary {
            background-color: var(--califit-primary) !important;
            border-color: var(--califit-primary) !important;
            color: #FFFFFF !important;
            font-weight: 600;
        }
        .btn-primary:hover, .btn-primary:focus, .btn-primary:active {
            background-color: var(--califit-primary-hover) !important;
            border-color: var(--califit-primary-hover) !important;
            color: #FFFFFF !important;
        }
        .btn-outline-primary {
            border-color: var(--califit-primary) !important;
            color: var(--califit-primary) !important;
            font-weight: 600;
        }
        .btn-outline-primary:hover, .btn-outline-primary:focus, .btn-outline-primary:active {
            background-color: var(--califit-primary) !important;
            border-color: var(--califit-primary) !important;
            color: #FFFFFF !important;
        }
        .nav-pills .nav-link.active, .nav-pills .show > .nav-link {
            background-color: var(--califit-primary) !important;
            color: #FFFFFF !important;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25) !important;
        }
        .nav-pills .nav-link:not(.active) {
            background-color: #FFFFFF;
            color: #374151 !important;
            border: 1px solid #E5E7EB;
            font-weight: 500;
        }
        .nav-pills .nav-link:not(.active):hover {
            background-color: #ECFDF5 !important;
            color: var(--califit-primary-hover) !important;
            border-color: #A7F3D0 !important;
        }
        .text-primary {
            color: var(--califit-primary) !important;
        }
        .bg-primary {
            background-color: var(--califit-primary) !important;
        }
        .bg-primary-subtle {
            background-color: #ECFDF5 !important;
            color: #065F46 !important;
        }

        /* Paginación en Paleta CaliFit (Verde Esmeralda #10B981) */
        .page-item.active .page-link {
            background-color: #10B981 !important;
            border-color: #10B981 !important;
            color: #FFFFFF !important;
            font-weight: 700 !important;
            box-shadow: 0 2px 6px rgba(16, 185, 129, 0.25) !important;
        }
        .page-link {
            color: #111827 !important;
            border-radius: 8px !important;
            margin: 0 3px !important;
            border: 1px solid #E5E7EB !important;
            transition: all 0.15s ease-in-out !important;
        }
        .page-link:hover {
            background-color: #ECFDF5 !important;
            color: #059669 !important;
            border-color: #10B981 !important;
        }
        .page-link:focus {
            box-shadow: 0 0 0 0.2rem rgba(16, 185, 129, 0.25) !important;
        }
        .page-item.disabled .page-link {
            color: #9CA3AF !important;
            background-color: #F9FAFB !important;
            border-color: #E5E7EB !important;
        }

        .badge-status-available { background-color: #10B981; color: #FFFFFF; }
        .badge-status-occupied { background-color: #EF4444; color: #FFFFFF; }
        .badge-status-billed { background-color: #F59E0B; color: #FFFFFF; }

        /* Forzar visibilidad permanente de spinners numéricos en navegadores WebKit/Chromium */
        input[type=number]::-webkit-inner-spin-button,
        input[type=number]::-webkit-outer-spin-button {
            opacity: 1 !important;
            visibility: visible !important;
            display: block !important;
        }
        /* Soporte en Firefox */
        input[type=number] {
            -moz-appearance: number-input;
        }

        /* Ocultar flechas nativas SÓLO en inputs con controles externos dedicados */
        .input-stepper::-webkit-outer-spin-button,
        .input-stepper::-webkit-inner-spin-button,
        .qty-input::-webkit-outer-spin-button,
        .qty-input::-webkit-inner-spin-button {
            -webkit-appearance: none !important;
            margin: 0 !important;
            display: none !important;
            visibility: hidden !important;
            opacity: 0 !important;
        }
        .input-stepper,
        .qty-input {
            -moz-appearance: textfield !important;
        }

        /* Flechas visibles siempre para inputs numéricos estándar y de grupo */
        input[type=number].always-spinners::-webkit-inner-spin-button,
        input[type=number].always-spinners::-webkit-outer-spin-button,
        .input-group input[type=number]::-webkit-inner-spin-button,
        .input-group input[type=number]::-webkit-outer-spin-button {
            opacity: 1 !important;
            display: inline-block !important;
            cursor: pointer;
        }
        .navbar-custom {
            background-color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
            min-height: 64px;
            z-index: 1030;
        }
        .navbar-brand-logo {
            height: 42px;
            width: auto;
            max-height: 44px;
            object-fit: contain;
            transition: height 0.2s ease;
        }
        @media (min-width: 992px) {
            .navbar-custom {
                min-height: 70px;
            }
            .navbar-brand-logo {
                height: 48px;
                max-height: 50px;
            }
        }
        .table-responsive {
            -webkit-overflow-scrolling: touch;
        }
        .navbar-brand {
            font-weight: 700;
            color: var(--califit-primary) !important;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.15rem;
        }
        .card-custom {
            background: #ffffff;
            border-radius: 1rem;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        }
        .user-pill {
            background: #f1f5f9;
            padding: 0.35rem 0.85rem;
            border-radius: 2rem;
            font-size: 0.875rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
        }
        .location-badge {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            border-radius: 2rem;
            padding: 0.35rem 0.95rem;
            font-size: 0.875rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        /* Ocultar flechas numéricas nativas intrusivas para inputs amplios en POS, formularios y modales */
        input[type="number"].no-spinners::-webkit-inner-spin-button,
        input[type="number"].no-spinners::-webkit-outer-spin-button,
        .no-spinners::-webkit-inner-spin-button,
        .no-spinners::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        input[type="number"].no-spinners,
        .no-spinners {
            -moz-appearance: textfield;
            appearance: textfield;
        }
        .input-group > input[type="number"],
        .input-group > .currency-input {
            min-width: 78px;
            font-variant-numeric: tabular-nums;
        }
        .form-label {
            color: #374151;
        }

        /* Layout con Sidebar */
        .app-layout {
            display: flex;
            min-height: calc(100vh - 64px);
        }

        @media (min-width: 992px) {
            .app-layout {
                min-height: calc(100vh - 70px);
            }
            .sidebar-desktop {
                position: fixed;
                top: 70px;
                bottom: 0;
                left: 0;
                width: 250px;
                height: calc(100vh - 70px);
                background-color: #ffffff;
                border-right: 1px solid #e2e8f0;
                overflow-y: auto;
                padding: 1.25rem 0.75rem;
                z-index: 1020;
                scrollbar-width: thin;
                scrollbar-color: #cbd5e1 transparent;
            }
            .sidebar-desktop::-webkit-scrollbar {
                width: 6px;
            }
            .sidebar-desktop::-webkit-scrollbar-track {
                background: transparent;
            }
            .sidebar-desktop::-webkit-scrollbar-thumb {
                background-color: #cbd5e1;
                border-radius: 9999px;
            }
            .sidebar-desktop::-webkit-scrollbar-thumb:hover {
                background-color: #94a3b8;
            }
            .main-content {
                margin-left: 250px;
                width: calc(100% - 250px);
                min-height: calc(100vh - 70px);
            }
        }

        @media (max-width: 991.98px) {
            .sidebar-desktop {
                display: none !important;
            }
            .main-content {
                margin-left: 0;
                width: 100%;
                min-height: calc(100vh - 64px);
            }
        }

        /* Estilos del Sidebar */
        .sidebar-nav-container .nav-link {
            display: flex;
            align-items: center;
            padding: 0.65rem 0.85rem;
            border-radius: 0.5rem;
            font-size: 0.9rem;
            color: #4b5563;
            text-decoration: none;
            transition: all 0.15s ease-in-out;
        }

        .sidebar-nav-container .nav-link:hover {
            background-color: #ecfdf5;
            color: var(--califit-primary-hover) !important;
        }

        .sidebar-nav-container .nav-link.active {
            background-color: var(--califit-primary);
            color: #ffffff !important;
            font-weight: 600;
        }

        .sidebar-nav-container .nav-link.active i {
            color: #ffffff !important;
        }

        .sidebar-nav-container .nav-link i {
            font-size: 1.15rem;
            width: 1.5rem;
            text-align: center;
            flex-shrink: 0;
        }

        /* Sobrescrituras de estilo de Bootstrap para identidad visual CaliFit POS */
        .btn-primary {
            background-color: var(--califit-primary) !important;
            border-color: var(--califit-primary) !important;
            color: #ffffff !important;
        }
        .btn-primary:hover, .btn-primary:focus, .btn-primary:active {
            background-color: var(--califit-primary-hover) !important;
            border-color: var(--califit-primary-hover) !important;
            color: #ffffff !important;
        }
        .btn-outline-primary {
            color: var(--califit-primary) !important;
            border-color: var(--califit-primary) !important;
        }
        .btn-outline-primary:hover, .btn-outline-primary:focus, .btn-outline-primary:active {
            background-color: var(--califit-primary) !important;
            border-color: var(--califit-primary) !important;
            color: #ffffff !important;
        }
        .text-primary {
            color: var(--califit-primary) !important;
        }
        .bg-primary:not([class*="bg-opacity-"]):not([class*="bg-primary-subtle"]) {
            background-color: var(--califit-primary) !important;
        }
        .border-primary {
            border-color: var(--califit-primary) !important;
        }

        /* Salvaguarda para iconos de paginación SVG */
        .pagination svg {
            width: 1em !important;
            height: 1em !important;
            max-width: 16px !important;
            max-height: 16px !important;
            vertical-align: middle;
        }
        @media (max-width: 767.98px) {
            .main-content main.container {
                padding-left: 0.75rem !important;
                padding-right: 0.75rem !important;
                padding-top: 0.9rem !important;
            }
            .califit-page-title {
                font-size: 1.2rem;
            }
            .califit-kpi-value {
                font-size: 1.2rem;
            }
            .navbar-brand-logo {
                height: 36px;
            }
        }
    </style>
</head>
<body>
    {{-- Navbar Superior --}}
    <nav class="navbar navbar-custom sticky-top py-2 py-lg-3">
        <div class="container-fluid px-3 px-lg-4">
            <div class="d-flex align-items-center gap-2">
                {{-- Botón hamburguesa para móvil/tablet que abre el Offcanvas (área táctil mínima 44x44 px) --}}
                <button class="btn btn-outline-secondary d-lg-none p-1 border-0" 
                        type="button" 
                        data-bs-toggle="offcanvas" 
                        data-bs-target="#sidebarOffcanvas" 
                        aria-controls="sidebarOffcanvas" 
                        aria-label="Abrir menú de navegación"
                        style="min-width: 44px; min-height: 44px; display: inline-flex; align-items: center; justify-content: center;">
                    <i class="bi bi-list fs-3"></i>
                </button>

                <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none">
                    <img src="{{ asset('images/brand/logo-califit.png') }}" 
                         alt="SaborCaliFit" 
                         class="navbar-brand-logo" 
                         style="object-fit: contain;">
                    <div class="d-flex flex-column">
                        <span class="fw-bold text-dark lh-1 fs-5">CaliFit <span class="badge bg-success-subtle text-success fs-xs fw-semibold px-2 py-0 ms-1">POS</span></span>
                        <span class="text-muted text-uppercase" style="font-size: 0.65rem; letter-spacing: 0.05em; font-weight: 700;">SaborCaliFit</span>
                    </div>
                </a>
            </div>

            {{-- Elementos de escritorio (>= 768px) --}}
            <div class="d-none d-md-flex align-items-center gap-2 gap-md-3">
                <span class="location-badge">
                    <i class="bi bi-geo-alt-fill text-success"></i> <span>Bochalema • Arbolatta Mall</span>
                </span>

                <span class="user-pill">
                    <i class="bi bi-person-circle me-1 text-success"></i> <span>{{ auth()->user()->name }}</span>
                </span>

                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                        <i class="bi bi-box-arrow-right me-1"></i> Salir
                    </button>
                </form>
            </div>

            {{-- Menú de usuario móvil (< 768px) --}}
            <div class="d-md-none dropdown">
                <button class="btn btn-light rounded-circle border shadow-sm p-0 d-flex align-items-center justify-content-center" 
                        type="button" 
                        id="mobileUserMenu" 
                        data-bs-toggle="dropdown" 
                        aria-expanded="false"
                        style="width: 40px; height: 40px;"
                        aria-label="Menú de usuario">
                    <i class="bi bi-person-circle text-success fs-5"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 py-2 mt-2" aria-labelledby="mobileUserMenu" style="min-width: 250px; border-radius: 0.85rem;">
                    <li class="px-3 py-2 bg-light border-bottom mb-1">
                        <span class="text-muted small fw-semibold text-uppercase d-block" style="font-size: 0.7rem; letter-spacing: 0.5px;">Sede Activa</span>
                        <div class="fw-bold text-dark text-truncate d-flex align-items-center gap-2 mt-1">
                            <i class="bi bi-geo-alt-fill text-success"></i>
                            <span class="text-truncate">SABORCALIFIT | Bochalema</span>
                        </div>
                    </li>
                    <li class="px-3 py-2">
                        <span class="text-muted small fw-semibold text-uppercase d-block" style="font-size: 0.7rem; letter-spacing: 0.5px;">Usuario</span>
                        <div class="fw-semibold text-dark text-truncate d-flex align-items-center gap-2 mt-1">
                            <i class="bi bi-person-badge text-secondary"></i>
                            <span class="text-truncate">{{ auth()->user()->name }}</span>
                        </div>
                        <span class="badge bg-secondary-subtle text-secondary border mt-1">
                            {{ auth()->user()->role?->name ?? (auth()->user()->isAdmin() ? 'Administrador' : 'Mesero') }}
                        </span>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li class="px-2 pt-1">
                        <form method="POST" action="{{ route('logout') }}" class="w-100 m-0">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100 rounded-pill py-2 d-flex align-items-center justify-content-center gap-2 fw-semibold">
                                <i class="bi bi-box-arrow-right"></i> Salir
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    {{-- Offcanvas para pantallas móviles y tablets (< 992px) --}}
    <div class="offcanvas offcanvas-start" tabindex="-1" id="sidebarOffcanvas" aria-labelledby="sidebarOffcanvasLabel">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title fw-bold text-success d-flex align-items-center gap-2" id="sidebarOffcanvasLabel">
                <i class="bi bi-box-seam-fill"></i> Módulos
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
        </div>
        <div class="offcanvas-body p-3" style="overflow-y: auto;">
            @include('layouts.sidebar')
        </div>
    </div>

    {{-- Contenedor principal con Sidebar de escritorio y contenido --}}
    <div class="app-layout">
        {{-- Sidebar fijo para pantallas de escritorio (>= 992px) --}}
        <aside class="sidebar-desktop d-none d-lg-block">
            @include('layouts.sidebar')
        </aside>

        {{-- Área de contenido principal --}}
        <div class="main-content flex-grow-1">
            <main class="container py-4">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-3 d-flex align-items-center" role="alert" style="background-color: #ecfdf5; border-left: 4px solid #10b981 !important; color: #065f46;">
                        <i class="bi bi-check-circle-fill me-2 fs-5 text-success"></i>
                        <div class="flex-grow-1 fw-semibold">{{ session('success') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                    </div>
                @endif

                @if (session('status'))
                    <div class="alert alert-success alert-dismissible fade show rounded-3 mb-3 d-flex align-items-center" role="alert" style="background-color: #ecfdf5; border-left: 4px solid #10b981 !important; color: #065f46;">
                        <i class="bi bi-check-circle-fill me-2 fs-5 text-success"></i>
                        <div class="flex-grow-1 fw-semibold">{{ session('status') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-3 d-flex align-items-center" role="alert" style="background-color: #fef2f2; border-left: 4px solid #ef4444 !important; color: #991b1b;">
                        <i class="bi bi-exclamation-triangle-fill me-2 fs-5 text-danger"></i>
                        <div class="flex-grow-1 fw-semibold">{{ session('error') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                    </div>
                @endif

                @if (session('warning'))
                    <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm rounded-3 mb-3 d-flex align-items-center" role="alert">
                        <i class="bi bi-exclamation-circle-fill me-2 fs-5 text-warning"></i>
                        <div class="flex-grow-1 fw-semibold">{{ session('warning') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                    </div>
                @endif

                @if (session('info'))
                    <div class="alert alert-info alert-dismissible fade show rounded-3 mb-3" role="alert">
                        <i class="bi bi-info-circle-fill me-2"></i> {{ session('info') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-3" role="alert" style="background-color: #fef2f2; border-left: 4px solid #ef4444 !important; color: #991b1b;">
                        <div class="d-flex align-items-center mb-1">
                            <i class="bi bi-exclamation-octagon-fill me-2 fs-5 text-danger"></i>
                            <strong class="fw-bold">Por favor verifique los siguientes errores:</strong>
                        </div>
                        <ul class="mb-0 ps-4 small">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle (incluye Popper para dropdowns y offcanvas) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // =========================================================================
        // MOTOR ANTI-FREEZE & GESTIÓN RESILIENTE DE BOTONES DE ACCIÓN (CALIFIT POS)
        // =========================================================================

        // 1. Función global accesible en todo el DOM para restaurar botones de carga
        window.resetLoadingButtons = function(container = document) {
            const scope = (container instanceof HTMLElement || container instanceof Document) ? container : document;
            scope.querySelectorAll('button[type="submit"][disabled], button[data-loading-state="active"]').forEach(btn => {
                btn.disabled = false;
                delete btn.dataset.loadingState;
                if (btn.dataset.originalHtml !== undefined) {
                    btn.innerHTML = btn.dataset.originalHtml;
                    delete btn.dataset.originalHtml;
                }
            });
        };

        // 2. Restaurar estado en eventos de ciclo de vida del navegador (navegación atrás / caché bfcache)
        window.addEventListener('pageshow', function () {
            window.resetLoadingButtons();
        });
        window.addEventListener('pagehide', function () {
            window.resetLoadingButtons();
        });

        // 3. Restaurar botones si cualquier modal de Bootstrap es cerrado o cancelado
        document.addEventListener('hidden.bs.modal', function (e) {
            window.resetLoadingButtons(e.target);
            window.resetLoadingButtons(document);
        });

        // 4. Restaurar botones si falla la validación nativa HTML5 en cualquier formulario
        document.addEventListener('invalid', function (e) {
            const form = e.target.closest('form');
            if (form) {
                window.resetLoadingButtons(form);
            }
        }, true);

        // 5. Manejo seguro de envíos de formularios con feedback táctil y prevención de dobles envíos
        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!form || form.tagName !== 'FORM') return;

            // Formularios excluidos (abren en nueva pestaña o tienen bypass explícito)
            if (form.hasAttribute('data-no-disable') || form.getAttribute('target') === '_blank') {
                return;
            }

            // Si el formulario requiere confirmación modal interactiva y aún no ha sido confirmado
            if (form.hasAttribute('data-confirm') && !form.dataset.confirmed) {
                e.preventDefault();
                e.stopImmediatePropagation();
                window.califitConfirm({
                    title: form.getAttribute('data-confirm-title') || 'Confirmar Acción',
                    message: form.getAttribute('data-confirm'),
                    confirmText: form.getAttribute('data-confirm-btn') || 'Confirmar',
                    confirmClass: form.getAttribute('data-confirm-btn-class') || 'btn-danger',
                    icon: form.getAttribute('data-confirm-icon') || 'bi-exclamation-triangle',
                    onConfirm: function() {
                        form.dataset.confirmed = 'true';
                        if (typeof form.requestSubmit === 'function') {
                            form.requestSubmit();
                        } else {
                            form.submit();
                        }
                    }
                });
                return;
            }

            // Si ya fue confirmado, limpiamos el flag para futuros envíos
            if (form.dataset.confirmed) {
                delete form.dataset.confirmed;
            }

            // Si el envío fue prevenido por validaciones previas o confirm cancelado
            if (e.defaultPrevented) {
                window.resetLoadingButtons(form);
                return;
            }

            // Si falla la validación HTML5
            if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
                window.resetLoadingButtons(form);
                return;
            }

            // Localizar el botón exacto que disparó el submit
            const submitBtn = e.submitter || form.querySelector('button[type="submit"]:not([disabled])');
            if (submitBtn) {
                if (submitBtn.dataset.originalHtml === undefined) {
                    submitBtn.dataset.originalHtml = submitBtn.innerHTML;
                }
                setTimeout(() => {
                    if (e.defaultPrevented || (typeof form.checkValidity === 'function' && !form.checkValidity())) {
                        window.resetLoadingButtons(form);
                        return;
                    }
                    submitBtn.disabled = true;
                    submitBtn.dataset.loadingState = 'active';
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Procesando...';
                }, 20);
            }
        });

        // Motor Global de Formato Monetario Colombiano (COP)
        window.formatCOP = function(val, allowDecimals = true, liveInput = false) {
            if (val === null || val === undefined || val === '') return '';
            let str = String(val).trim();
            if (!str) return '';

            // Si contiene coma, es decimal en formato colombiano (ej: 140000,50 o 140.000,50)
            if (str.includes(',')) {
                let parts = str.split(',');
                let intPart = parts[0].replace(/[^\d]/g, '').slice(0, 10);
                let decPart = parts.slice(1).join('').replace(/[^\d]/g, '').substring(0, 2);
                if (intPart === '') intPart = '0';
                intPart = intPart.replace(/^0+(?=\d)/, '');
                intPart = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                return allowDecimals && decPart.length > 0 ? `${intPart},${decPart}` : intPart;
            }

            // Solo interpretar punto como decimal cuando viene del backend/BD sin separadores de miles (ej: "140000.00", "20000.5", "0.50")
            // Nunca interpretar "200.00" o "20.00" (producto de borrar un cero en 200.000 / 20.000) como decimal
            if (!liveInput && (/^\d{4,}\.\d{1,2}$/.test(str) || /^0\.\d{1,2}$/.test(str))) {
                let parts = str.split('.');
                let intPart = parts[0].replace(/[^\d]/g, '').slice(0, 10);
                let decPart = parts[1].replace(/[^\d]/g, '');
                if (intPart === '') intPart = '0';
                intPart = intPart.replace(/^0+(?=\d)/, '');
                intPart = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                if (decPart === '0' || decPart === '00' || !allowDecimals) {
                    return intPart;
                }
                return `${intPart},${decPart}`;
            }

            // Entero puro o con puntos de miles (soporta borrar dígitos sin perder ceros)
            let clean = str.replace(/[^\d]/g, '').slice(0, 10);
            if (clean === '') return '';
            clean = clean.replace(/^0+(?=\d)/, '');
            return clean.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        };

        window.unformatCOP = function(val) {
            if (val === null || val === undefined || val === '') return '0';
            let str = String(val).trim();
            if (!str) return '0';
            str = str.replace(/[$ \s]/g, '');
            if (str.includes(',')) {
                let parts = str.split(',');
                let intPart = parts[0].replace(/\./g, '').replace(/[^\d-]/g, '');
                let decPart = parts[1].replace(/[^\d]/g, '') || '0';
                return `${intPart || '0'}.${decPart}`;
            }
            if (/^\d{4,}\.\d{1,2}$/.test(str) || /^0\.\d{1,2}$/.test(str)) {
                return str;
            }
            return str.replace(/\./g, '').replace(/[^\d-]/g, '') || '0';
        };

        function formatLiveCurrencyInputWithCaret(inputEl, allowZeroPlaceholder) {
            const raw = String(inputEl.value || '');
            const selStart = typeof inputEl.selectionStart === 'number' ? inputEl.selectionStart : raw.length;
            const digitsBefore = raw.slice(0, selStart).replace(/[^\d]/g, '').length;

            let rawDigits = raw.replace(/[^\d]/g, '');
            if (rawDigits.length > 1) {
                rawDigits = rawDigits.replace(/^0+(?=\d)/, '');
            }
            if (rawDigits.length > 10) rawDigits = rawDigits.slice(0, 10);

            if (!rawDigits) {
                inputEl.value = '';
                return;
            }
            if (rawDigits === '0' && !allowZeroPlaceholder) {
                inputEl.value = '0';
                return;
            }

            const formatted = rawDigits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            inputEl.value = formatted;

            if (document.activeElement === inputEl && typeof inputEl.setSelectionRange === 'function') {
                let targetPos = 0, seen = 0;
                while (targetPos < formatted.length && seen < digitsBefore) {
                    if (/\d/.test(formatted[targetPos])) seen++;
                    targetPos++;
                }
                inputEl.setSelectionRange(targetPos, targetPos);
            }
        }

        // Formatea automáticamente cualquier input con clase .currency-input
        window.setupCurrencyInputs = function() {
            document.querySelectorAll('.currency-input, input[data-currency="true"]').forEach(input => {
                if (input.dataset.currencyAttached) return;
                input.dataset.currencyAttached = 'true';

                if (input.value && input.value !== '') {
                    input.value = window.formatCOP(input.value, false, false);
                }

                input.addEventListener('input', function() {
                    formatLiveCurrencyInputWithCaret(this, false);
                });
            });
        };

        // Antes de enviar cualquier formulario tradicional, desformatear los .currency-input
        document.addEventListener('submit', function(e) {
            const form = e.target;
            if (form && form.matches('form')) {
                form.querySelectorAll('.currency-input, input[data-currency="true"]').forEach(input => {
                    input.value = window.unformatCOP(input.value);
                });
            }
        });

        // Ergonomía global: Auto-selección en foco y eliminación reactiva de ceros parásitos
        function setupNumberInputErgonomics() {
            document.querySelectorAll('input[type="number"], .currency-input, input[name="cost_price"], input[name="sale_price"], input[name="stock"], input[name="min_stock"]').forEach(input => {
                if (input.dataset.ergonomicsAttached) return;
                input.dataset.ergonomicsAttached = 'true';

                input.addEventListener('focus', function () {
                    this.select();
                });
            });
        }

        // Delegación de eventos para inputs numéricos y monetarios estáticos y dinámicos
        document.addEventListener('focusin', function (e) {
            const target = e.target;
            if (target && target.matches('input[type="number"], .currency-input, input[name="cost_price"], input[name="sale_price"], input[name="stock"], input[name="min_stock"]')) {
                setTimeout(() => {
                    target.select();
                }, 0);
            }
        });

        document.addEventListener('input', function (e) {
            const target = e.target;
            if (target && target.matches('input[type="number"]:not(.currency-input)')) {
                const val = target.value;
                if (/^0+[1-9]/.test(val)) {
                    target.value = val.replace(/^0+/, '');
                }
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            setupNumberInputErgonomics();
            setupCurrencyInputs();
        });

        // Sistema Global de Notificaciones Visuales CaliFit (Reemplazo elegante de alert)
        window.califitNotify = function(message, type = 'info', title = null) {
            let container = document.getElementById('califit-toast-container');
            if (!container) {
                container = document.createElement('div');
                container.id = 'califit-toast-container';
                container.className = 'toast-container position-fixed top-0 end-0 p-3';
                container.style.zIndex = '10999';
                document.body.appendChild(container);
            }

            const bgMap = {
                success: { bg: '#ecfdf5', border: '#10B981', text: '#065f46', icon: 'bi-check-circle-fill', defaultTitle: 'Operación Exitosa' },
                danger: { bg: '#fef2f2', border: '#EF4444', text: '#991b1b', icon: 'bi-x-circle-fill', defaultTitle: 'Atención requerida' },
                error: { bg: '#fef2f2', border: '#EF4444', text: '#991b1b', icon: 'bi-x-circle-fill', defaultTitle: 'Atención requerida' },
                warning: { bg: '#fffbeb', border: '#F59E0B', text: '#92400e', icon: 'bi-exclamation-triangle-fill', defaultTitle: 'Aviso importante' },
                info: { bg: '#eff6ff', border: '#3B82F6', text: '#1e40af', icon: 'bi-info-circle-fill', defaultTitle: 'Información' }
            };

            const cfg = bgMap[type] || bgMap.info;
            const toastId = 'toast-' + Date.now() + '-' + Math.floor(Math.random() * 1000);
            const toastTitle = title || cfg.defaultTitle;

            const toastHtml = `
                <div id="${toastId}" class="toast align-items-center shadow-lg border-0 mb-2 fade show" role="alert" aria-live="assertive" aria-atomic="true" style="background-color: ${cfg.bg}; border-left: 5px solid ${cfg.border} !important; border-radius: 0.5rem; min-width: 290px; max-width: 420px;">
                    <div class="d-flex p-3 align-items-start">
                        <i class="bi ${cfg.icon} me-2 fs-5" style="color: ${cfg.border}; line-height: 1.2;"></i>
                        <div class="flex-grow-1 me-2" style="color: ${cfg.text};">
                            <div class="fw-bold small mb-1" style="color: ${cfg.text};">${toastTitle}</div>
                            <div class="small fw-normal" style="font-size: 0.85rem; line-height: 1.35;">${message}</div>
                        </div>
                        <button type="button" class="btn-close ms-auto me-1" style="font-size: 0.75rem;" onclick="document.getElementById('${toastId}').remove()"></button>
                    </div>
                </div>
            `;

            container.insertAdjacentHTML('beforeend', toastHtml);
            setTimeout(() => {
                const el = document.getElementById(toastId);
                if (el) {
                    el.classList.remove('show');
                    setTimeout(() => el.remove(), 300);
                }
            }, 4500);
        };

        // Salvaguarda global obligatoria: Previene cualquier pop-up nativo 'localhost:8080 dice...'
        window.alert = function(msg) {
            window.califitNotify(msg, 'warning', 'Aviso del Sistema');
        };

        // Salvaguarda fail-safe: Previene cualquier pop-up confirm nativo residual del navegador
        window.confirm = function(msg) {
            console.warn('[CaliFit UX] Invocación nativa a window.confirm interceptada:', msg);
            window.califitNotify(msg, 'warning', 'Confirmación Requerida');
            window.resetLoadingButtons();
            return false;
        };

        // Modal global interactivo CaliFit POS (Reemplazo ergonómico de window.confirm)
        window.califitConfirm = function(options) {
            const modalEl = document.getElementById('globalConfirmModal');
            if (!modalEl) {
                if (typeof options.onConfirm === 'function') options.onConfirm();
                return;
            }

            const titleEl = document.getElementById('globalConfirmModalLabel');
            const messageEl = document.getElementById('globalConfirmMessage');
            const submitBtn = document.getElementById('globalConfirmSubmitBtn');
            const iconEl = document.getElementById('globalConfirmIcon');
            const iconWrapper = document.getElementById('globalConfirmIconWrapper');

            if (titleEl) titleEl.textContent = options.title || 'Confirmar Acción';
            if (messageEl) messageEl.textContent = options.message || '¿Deseas continuar con esta acción?';

            const btnClass = options.confirmClass || 'btn-danger';
            const iconClass = options.icon || 'bi-exclamation-triangle';

            if (iconEl) {
                iconEl.className = `bi ${iconClass} fs-5`;
                if (btnClass.includes('danger')) {
                    iconEl.className = `bi ${iconClass} text-danger fs-5`;
                    if (iconWrapper) iconWrapper.className = 'rounded-circle bg-danger-subtle d-flex align-items-center justify-content-center';
                } else if (btnClass.includes('warning')) {
                    iconEl.className = `bi ${iconClass} text-warning fs-5`;
                    if (iconWrapper) iconWrapper.className = 'rounded-circle bg-warning-subtle d-flex align-items-center justify-content-center';
                } else {
                    iconEl.className = `bi ${iconClass} text-success fs-5`;
                    if (iconWrapper) iconWrapper.className = 'rounded-circle bg-success-subtle d-flex align-items-center justify-content-center';
                }
            }

            if (submitBtn) {
                submitBtn.className = `btn ${btnClass} px-4 fw-semibold`;
                submitBtn.innerHTML = `<i class="bi bi-check-circle me-1"></i> ${options.confirmText || 'Confirmar'}`;

                submitBtn.onclick = function() {
                    const bsModal = bootstrap.Modal.getInstance(modalEl);
                    if (bsModal) bsModal.hide();
                    if (typeof options.onConfirm === 'function') {
                        options.onConfirm();
                    }
                };
            }

            const bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
            bsModal.show();
        };

        // =========================================================================
        // HIGIENIZACIÓN REACTIVA Y CONTROL ESTRICTO DE INPUTS (CALIFIT POS)
        // =========================================================================
        document.addEventListener('input', function(e) {
            const target = e.target;
            if (!target || !target.matches('input, textarea')) return;

            const name = (target.name || '').toLowerCase();
            const id = (target.id || '').toLowerCase();
            const role = (target.dataset.sanitize || '').toLowerCase();

            // 0. Exclusión estricta de productos, insumos, recetas, adiciones, categorías y proveedores
            if (
                role === 'none' ||
                role === 'product' ||
                role === 'product-name' ||
                target.dataset.sanitize === 'none' ||
                target.closest('#productForm, #recipeCreateForm, #recipeForm, #additionForm, form[action*="products"], form[action*="recipes"], form[action*="additions"], form[action*="categories"], form[action*="suppliers"]') !== null ||
                ['product', 'producto', 'recipe', 'receta', 'addition', 'adicion', 'item', 'category', 'supplier'].some(term => id.includes(term) || name.includes(term))
            ) {
                return;
            }

            // 1. Nombres de Personas (waiter_name, contact_name, recipient_name, customer_name, o usuarios/clientes)
            // Solo permitir letras (incluyendo tildes, diéresis y ñ/Ñ) y espacios
            const isPersonField = role === 'person-name' || 
                                ['waiter_name', 'contact_name', 'recipient_name', 'customer_name'].includes(name) ||
                                id.includes('customername') || id.includes('custname') || id === 'opentablewaitername' || id === 'customclientname' ||
                                (target.closest('#userModal, #newUserModal, #customerModal, #newCustomerModal, #dispatchQuickCustomerModal, form[action*="customers"], form[action*="users"]') !== null && ['name', 'nombre'].includes(name));

            if (isPersonField) {
                const cleaned = target.value.replace(/[^a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s]/g, '').slice(0, 100);
                if (target.value !== cleaned) {
                    target.value = cleaned;
                }
            }

            // 2. Teléfono / Celular / WhatsApp
            // Filtrado estricto de solo dígitos numéricos (hasta 10 dígitos)
            const isPhoneField = role === 'phone' || 
                                 ['phone', 'telefono', 'customer_phone', 'dispatchphone'].includes(name) ||
                                 id.includes('phone') || id.includes('telefono');

            if (isPhoneField) {
                const cleaned = target.value.replace(/[^0-9]/g, '').slice(0, 10);
                if (target.value !== cleaned) {
                    target.value = cleaned;
                }
            }

            // 3. Documento / Cédula de Clientes (Solo dígitos, hasta 12)
            const isDocField = role === 'customer-doc' || 
                               ['document', 'document_number', 'cedula', 'customer_document'].includes(name) ||
                               id.includes('customerdoc') || id === 'customclientdoc' || id === 'quickcustomerdoc';

            if (isDocField) {
                const cleaned = target.value.replace(/[^0-9]/g, '').slice(0, 12);
                if (target.value !== cleaned) {
                    target.value = cleaned;
                }
            }

            // 4. Proveedores: NIT (dígitos y un guion, hasta 15)
            const isNitField = role === 'supplier-nit' || name === 'nit' || id === 'supplier_nit' || id === 'nit';
            if (isNitField) {
                const cleaned = target.value.replace(/[^0-9-]/g, '').slice(0, 15);
                if (target.value !== cleaned) {
                    target.value = cleaned;
                }
            }
        });

        // Prevenir caracteres no válidos (e, E, +, -) en inputs numéricos monetarios/cantidades >= 0
        document.addEventListener('keydown', function(e) {
            const target = e.target;
            if (target && target.matches('input[type="number"]') && !target.classList.contains('allow-negative')) {
                if (['e', 'E', '+', '-'].includes(e.key)) {
                    e.preventDefault();
                }
            }
        });

        // =========================================================================
        // UTILIDADES GLOBALES DE MONEDA COLOMBIANA ($ COP) - (REGLAMENTACIÓN ESTRICTA)
        // =========================================================================
        window.parseCopNumber = function(val) {
            if (val === null || val === undefined) return 0;
            if (typeof val === 'number') return isNaN(val) ? 0 : val;
            let clean = String(val).trim().replace(/[^\d.,-]/g, '');
            if (!clean || clean === '-') return 0;
            if (clean.includes(',')) {
                clean = clean.replace(/\./g, '').replace(',', '.');
            } else if (!/^\d{4,}\.\d{1,2}$/.test(clean) && !/^0\.\d{1,2}$/.test(clean)) {
                // En inputs COP formateados ("200.000", "200.00" al borrar un 0, "20.00"), todo punto es separador de miles
                clean = clean.replace(/\./g, '');
            }
            const n = parseFloat(clean);
            return isNaN(n) ? 0 : n;
        };

        window.formatCopNumber = function(val) {
            const n = window.parseCopNumber(val);
            return new Intl.NumberFormat('es-CO', { maximumFractionDigits: 0 }).format(n);
        };

        window.parseCopQty = function(val) {
            if (val === null || val === undefined) return 0;
            if (typeof val === 'number') return isNaN(val) ? 0 : val;
            let clean = String(val).trim().replace(/[^\d.,-]/g, '');
            if (!clean || clean === '-') return 0;
            if (clean.includes(',')) {
                clean = clean.replace(/\./g, '').replace(',', '.');
            } else if (!/^\d{4,}\.\d{1,3}$/.test(clean) && !/^0\.\d{1,3}$/.test(clean)) {
                // En inputs de cantidad en Colombia ("5.000" = 5000, decimales van con coma "2,5")
                clean = clean.replace(/\./g, '');
            }
            const n = parseFloat(clean);
            return isNaN(n) ? 0 : n;
        };

        window.formatCopQty = function(val) {
            const n = Math.round((window.parseCopQty(val) || 0) * 1000) / 1000;
            if (Math.abs(n - Math.round(n)) < 0.0005) {
                return new Intl.NumberFormat('es-CO', { maximumFractionDigits: 0 }).format(Math.round(n));
            }
            return new Intl.NumberFormat('es-CO', { minimumFractionDigits: 0, maximumFractionDigits: 3 }).format(n);
        };

        function formatLiveQtyInputWithCaret(inputEl) {
            const raw = String(inputEl.value || '');
            const selStart = typeof inputEl.selectionStart === 'number' ? inputEl.selectionStart : raw.length;
            const tokensBefore = raw.slice(0, selStart).replace(/[^\d,]/g, '').length;

            // Normalizar entrada manteniendo a lo sumo una coma decimal (, hasta 3 dígitos) y puntos de miles en parte entera
            let cleaned = raw.replace(/[^\d,]/g, '');
            const firstComma = cleaned.indexOf(',');
            let intPart = firstComma >= 0 ? cleaned.slice(0, firstComma) : cleaned;
            let decPart = firstComma >= 0 ? cleaned.slice(firstComma + 1).replace(/,/g, '').slice(0, 3) : null;

            if (intPart.length > 1) {
                intPart = intPart.replace(/^0+(?=\d)/, '');
            }
            if (intPart.length > 9) intPart = intPart.slice(0, 9);
            if (!intPart && decPart !== null) intPart = '0';

            const intFormatted = intPart ? intPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
            const formatted = decPart !== null ? `${intFormatted},${decPart}` : intFormatted;
            inputEl.value = formatted;

            if (document.activeElement === inputEl && typeof inputEl.setSelectionRange === 'function') {
                let targetPos = 0, seen = 0;
                while (targetPos < formatted.length && seen < tokensBefore) {
                    if (/[\d,]/.test(formatted[targetPos])) seen++;
                    targetPos++;
                }
                inputEl.setSelectionRange(targetPos, targetPos);
            }
        }

        // Formateador en vivo en fase de captura para .cop-currency-input y .cop-qty-input (formatea ANTES de que corran handlers oninput inline)
        document.addEventListener('input', function(e) {
            const target = e.target;
            if (!target) return;
            if (target.classList.contains('cop-currency-input')) {
                formatLiveCurrencyInputWithCaret(target, true);
            } else if (target.classList.contains('cop-qty-input')) {
                formatLiveQtyInputWithCaret(target);
            }
        }, true);

        // Si el cursor está justo después de un punto de miles (ej: "200.|000") y se presiona Backspace, borrar el dígito anterior al punto
        document.addEventListener('keydown', function(e) {
            const target = e.target;
            if (!target || (!target.classList.contains('cop-currency-input') && !target.classList.contains('currency-input') && !target.classList.contains('cop-qty-input'))) return;
            if (e.key === 'Backspace' && target.selectionStart === target.selectionEnd && target.selectionStart > 1) {
                const pos = target.selectionStart;
                if (target.value[pos - 1] === '.') {
                    e.preventDefault();
                    const before = target.value.slice(0, pos - 2);
                    const after = target.value.slice(pos);
                    target.value = before + after;
                    target.setSelectionRange(Math.max(0, pos - 2), Math.max(0, pos - 2));
                    target.dispatchEvent(new Event('input', { bubbles: true }));
                }
            }
        }, true);

        // Limpiar inputs .cop-currency-input y .cop-qty-input antes del envío de formularios para enviar valor numérico limpio
        document.addEventListener('submit', function(e) {
            const form = e.target;
            if (!form || form.tagName !== 'FORM') return;
            form.querySelectorAll('.cop-currency-input').forEach(inp => {
                if (inp.value) {
                    inp.value = window.parseCopNumber(inp.value);
                }
            });
            form.querySelectorAll('.cop-qty-input').forEach(inp => {
                if (inp.value) {
                    inp.value = window.parseCopQty(inp.value);
                }
            });
        }, true);

        // =========================================================================
        // HELPER GLOBAL PARA ENVIAR TICKETS A LA COLA DE IMPRESIÓN CENTRALIZADA
        // =========================================================================
        window.sendPrintToQueue = function(tipo, id, extra = {}) {
            const payload = Object.assign({ tipo: tipo, id: id }, extra);
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            return fetch('{{ route("print-jobs.enqueue") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                },
                body: JSON.stringify(payload),
            })
            .then(res => res.json())
            .then(data => {
                if (data.ok && typeof window.califitNotify === 'function') {
                    window.califitNotify(data.message || 'Ticket enviado a la cola de impresión', 'success', 'Impresora Local POS');
                }
                return data;
            })
            .catch(err => {
                console.error('Error enviando a la cola de impresión:', err);
                if (typeof window.califitNotify === 'function') {
                    window.califitNotify('No se pudo comunicar con la cola de impresión', 'danger');
                }
            });
        };

        // Evitar vistas obsoletas al navegar con Atrás/Adelante del navegador (bfcache)
        window.addEventListener('pageshow', function(e) {
            if (e.persisted) {
                window.location.reload();
            }
        });

        // Refresco en vivo inteligente de secciones sin recargar la página completa ni interrumpir modales/inputs
        window.califitStartLiveSectionRefresh = function(regionId, options = {}) {
            const intervalMs = Number(options.intervalMs || 4000);
            let inFlight = false;
            let lastHtml = '';

            const initRegion = document.getElementById(regionId);
            if (initRegion) lastHtml = initRegion.innerHTML;

            async function tick() {
                if (inFlight || document.visibilityState !== 'visible') return;
                if (document.querySelector('.modal.show')) return;
                const region = document.getElementById(regionId);
                if (!region) return;
                const activeEl = document.activeElement;
                if (activeEl && region.contains(activeEl) && /^(INPUT|SELECT|TEXTAREA)$/.test(activeEl.tagName)) {
                    return;
                }

                inFlight = true;
                try {
                    const url = new URL(window.location.href);
                    url.searchParams.set('_live_ts', String(Date.now()));
                    const res = await fetch(url.toString(), {
                        cache: 'no-store',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
                    });
                    if (!res.ok) return;
                    const html = await res.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const nextRegion = doc.getElementById(regionId);
                    if (!nextRegion) return;

                    const nextHtml = nextRegion.innerHTML;
                    if (nextHtml === lastHtml) return;

                    const preserved = typeof options.beforeSwap === 'function' ? options.beforeSwap(region) : null;
                    region.innerHTML = nextHtml;
                    lastHtml = nextHtml;
                    if (typeof options.afterSwap === 'function') options.afterSwap(region, preserved);
                } catch (e) {
                } finally {
                    inFlight = false;
                }
            }

            if (!window._califitLiveTimers) window._califitLiveTimers = {};
            if (window._califitLiveTimers[regionId]) clearInterval(window._califitLiveTimers[regionId]);
            window._califitLiveTimers[regionId] = setInterval(tick, intervalMs);
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') tick();
            });
        };
    </script>

    {{-- MODAL GLOBAL DE CONFIRMACIÓN DE ACCIONES DESTRUCTIVAS (CALIFIT POS) --}}
    <div class="modal fade" id="globalConfirmModal" tabindex="-1" aria-labelledby="globalConfirmModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
                <div class="modal-header bg-light border-bottom py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <div id="globalConfirmIconWrapper" class="rounded-circle bg-danger-subtle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                            <i id="globalConfirmIcon" class="bi bi-exclamation-triangle text-danger fs-5"></i>
                        </div>
                        <h6 class="modal-title fw-bold text-dark mb-0" id="globalConfirmModalLabel">Confirmar Acción</h6>
                    </div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body py-4 px-4 bg-white">
                    <p id="globalConfirmMessage" class="text-muted mb-0" style="line-height: 1.6;">¿Deseas continuar con esta acción?</p>
                </div>
                <div class="modal-footer bg-light border-top py-3 px-4 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-light border px-3" data-bs-dismiss="modal">Volver</button>
                    <button type="button" id="globalConfirmSubmitBtn" class="btn btn-danger px-4 fw-semibold">
                        <i class="bi bi-check-circle me-1"></i> Confirmar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div id="califit-toast-container" class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 10999;"></div>
    @include('partials.payment-methods-ux')
    <script>
        (function () {
            const PREFIX = 'califit_sticky_filter_';

            function readFormFilters(form) {
                const params = new URLSearchParams();
                form.querySelectorAll('input[name], select[name]').forEach(el => {
                    if (!el.name || el.name === 'clear_filters' || el.name === 'page' || el.disabled) return;
                    if (el.type === 'checkbox' || el.type === 'radio') {
                        if (!el.checked) return;
                    }
                    const val = String(el.value || '').trim();
                    if (val !== '') params.set(el.name, val);
                });
                return params;
            }

            function saveFilters(scope, params) {
                if (!scope) return;
                const str = params.toString();
                try {
                    if (str) {
                        localStorage.setItem(PREFIX + scope, str);
                    } else {
                        localStorage.removeItem(PREFIX + scope);
                    }
                } catch (e) {}
            }

            function clearFilters(scope) {
                if (!scope) return;
                try {
                    localStorage.removeItem(PREFIX + scope);
                } catch (e) {}
            }

            document.addEventListener('DOMContentLoaded', function () {
                const serverCleared = @json(session('cleared_sticky_filter'));
                if (serverCleared) {
                    clearFilters(String(serverCleared));
                }

                document.querySelectorAll('[data-clear-sticky-filters]').forEach(el => {
                    el.addEventListener('click', () => {
                        clearFilters(el.getAttribute('data-clear-sticky-filters'));
                    });
                });

                document.querySelectorAll('form[data-sticky-filter]').forEach(form => {
                    const scope = form.getAttribute('data-sticky-filter');
                    if (!scope) return;

                    const urlParams = new URLSearchParams(window.location.search);
                    const fieldNames = Array.from(form.querySelectorAll('input[name], select[name]'))
                        .map(el => el.name)
                        .filter(n => n && n !== 'clear_filters' && n !== 'page');

                    if (urlParams.get('clear_filters') === '1') {
                        clearFilters(scope);
                    } else {
                        const urlFilterParams = new URLSearchParams();
                        fieldNames.forEach(name => {
                            const v = urlParams.get(name);
                            if (v !== null && v.trim() !== '') {
                                urlFilterParams.set(name, v.trim());
                            }
                        });

                        if (urlFilterParams.toString() !== '') {
                            saveFilters(scope, urlFilterParams);
                        } else if (window.location.search === '') {
                            try {
                                const saved = localStorage.getItem(PREFIX + scope);
                                if (saved && saved.trim() !== '') {
                                    const parsed = new URLSearchParams(saved);
                                    const sanitized = new URLSearchParams();
                                    fieldNames.forEach(name => {
                                        const v = parsed.get(name);
                                        if (v !== null && v.trim() !== '') {
                                            sanitized.set(name, v.trim());
                                        }
                                    });
                                    const cleanQs = sanitized.toString();
                                    if (cleanQs !== '') {
                                        window.location.replace(window.location.pathname + '?' + cleanQs);
                                        return;
                                    }
                                    clearFilters(scope);
                                }
                            } catch (e) {}
                        }
                    }

                    form.addEventListener('submit', () => {
                        saveFilters(scope, readFormFilters(form));
                    });

                    form.querySelectorAll('select[name]').forEach(sel => {
                        sel.addEventListener('change', () => {
                            saveFilters(scope, readFormFilters(form));
                            form.submit();
                        });
                    });

                    form.querySelectorAll('input[name="search"]').forEach(inp => {
                        inp.addEventListener('input', () => {
                            saveFilters(scope, readFormFilters(form));
                        });
                    });

                    document.querySelectorAll(`[data-sticky-type-card="${scope}"]`).forEach(cardLink => {
                        cardLink.addEventListener('click', (e) => {
                            const tipoVal = cardLink.getAttribute('data-sticky-type-val') || '';
                            const insumoVal = cardLink.getAttribute('data-sticky-insumo-val') || '';
                            const params = readFormFilters(form);
                            if (tipoVal !== '') {
                                params.set('tipo', tipoVal);
                            } else {
                                params.delete('tipo');
                            }
                            if (cardLink.hasAttribute('data-sticky-insumo-val')) {
                                if (insumoVal !== '') {
                                    params.set('insumo_tipo', insumoVal);
                                } else {
                                    params.delete('insumo_tipo');
                                }
                            }
                            saveFilters(scope, params);
                            e.preventDefault();
                            const qs = params.toString();
                            window.location.href = form.action + (qs ? '?' + qs : '?clear_filters=1');
                        });
                    });
                });
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
