<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name') }}</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- DataTables -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">

    <style>
        :root {
            --brand: #2563eb;
            --brand-soft: #eff6ff;
            --ink: #0f172a;
            --muted: #64748b;
            --line: #e2e8f0;
        }

        body {
            min-height: 100vh;
            background-color: #f8fafc;
            color: var(--ink);
        }

        .sidebar {
            width: 260px;
            min-height: 100vh;
            background-color: #ffffff;
            border-right: 1px solid var(--line);
            position: fixed;
            top: 0;
            left: 0;
            z-index: 100;
            transition: all 0.3s;
        }

        .sidebar .brand {
            padding: 20px;
            border-bottom: 1px solid var(--line);
        }

        .sidebar .brand-logo {
            height: 52px;
            width: auto;
            max-width: 210px;
            object-fit: contain;
            display: block;
        }

        .sidebar .brand h5 {
            color: var(--ink);
            font-weight: 700;
            margin: 0;
        }

        .sidebar .brand small {
            color: var(--muted);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .sidebar .nav-link {
            color: var(--muted);
            padding: 11px 16px;
            margin: 4px 12px;
            font-size: 14px;
            font-weight: 500;
            border-radius: 12px;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: var(--brand);
            background-color: var(--brand-soft);
        }

        .sidebar .nav-link i {
            font-size: 16px;
            width: 20px;
        }

        .sidebar .nav-section {
            padding: 16px 20px 8px;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #94a3b8;
            font-weight: 700;
        }

        .main-content {
            margin-left: 260px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .topbar {
            background-color: #fff;
            padding: 0 24px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--line);
            position: sticky;
            top: 0;
            z-index: 99;
        }

        .topbar .page-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--ink);
            margin: 0;
        }

        .content-wrapper {
            padding: 24px;
            flex: 1;
        }

        .card {
            border: 1px solid var(--line);
            border-radius: 14px;
            box-shadow: none;
        }

        .card-header {
            background-color: #fff;
            border-bottom: 1px solid var(--line);
            border-radius: 14px 14px 0 0 !important;
            padding: 16px 20px;
            font-weight: 700;
            font-size: 15px;
        }

        .stat-card {
            border-radius: 12px;
            padding: 20px;
            color: #fff;
            border: none;
        }

        .stat-card .stat-icon {
            font-size: 32px;
            opacity: 0.7;
        }

        .stat-card .stat-value {
            font-size: 28px;
            font-weight: 800;
        }

        .stat-card .stat-label {
            font-size: 13px;
            opacity: 0.85;
        }

        .btn-primary {
            background-color: var(--brand);
            border-color: var(--brand);
        }

        .badge {
            font-size: 11px;
        }

        .btn-icon {
            width: 34px;
            height: 34px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            border: 1px solid transparent;
            background: #f8fafc;
            color: var(--muted);
        }

        .btn-icon:hover {
            background: var(--brand-soft);
            color: var(--brand);
        }

        .btn-icon.info {
            background: #eff6ff;
            color: #2563eb;
        }

        .btn-icon.warning {
            background: #fffbeb;
            color: #d97706;
        }

        .btn-icon.danger {
            background: #fef2f2;
            color: #dc2626;
        }

        .table > :not(caption) > * > * {
            padding: 0.9rem 1rem;
            color: #334155;
        }

        .dataTables_wrapper .form-control,
        .dataTables_wrapper .form-select {
            border-radius: 10px;
            border-color: var(--line);
        }
    </style>

    @stack('styles')
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="brand">
            <img src="{{ asset('logo.png') }}" alt="FormBuilder" class="brand-logo">
            <small>Administration</small>
        </div>

        <nav class="mt-2">
            <div class="nav-section">Main</div>

            <a href="{{ route('dashboard.home') }}"
               class="nav-link {{ request()->routeIs('dashboard.home') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>

            <div class="nav-section">Management</div>

            <a href="{{ route('dashboard.accounts.index') }}"
               class="nav-link {{ request()->routeIs('dashboard.accounts.*') ? 'active' : '' }}">
                <i class="bi bi-people-fill"></i> Accounts
            </a>

            <div class="nav-section">Forms</div>

            <a href="{{ route('dashboard.form-types.index') }}"
               class="nav-link {{ request()->routeIs('dashboard.form-types.*') ? 'active' : '' }}">
                <i class="bi bi-journal-text"></i> Form Types
            </a>

            <a href="{{ route('dashboard.form-fields.index') }}"
               class="nav-link {{ request()->routeIs('dashboard.form-fields.*') ? 'active' : '' }}">
                <i class="bi bi-ui-checks"></i> Form Fields
            </a>

            <div class="nav-section">Security</div>

            <a href="{{ route('dashboard.biometric-logs.index') }}"
               class="nav-link {{ request()->routeIs('dashboard.biometric-logs.*') ? 'active' : '' }}">
                <i class="bi bi-shield-lock"></i> Biometric Logs
            </a>

            <div class="nav-section">AI</div>

            <a href="{{ route('dashboard.ai-models.index') }}"
               class="nav-link {{ request()->routeIs('dashboard.ai-models.*') ? 'active' : '' }}">
                <i class="bi bi-cpu"></i> AI Models
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">

        <!-- Topbar -->
        <div class="topbar">
            <h1 class="page-title">@yield('page-title', 'Dashboard')</h1>

            <div class="d-flex align-items-center gap-3">
                <span class="text-muted small">
                    <i class="bi bi-person-circle me-1"></i>
                    {{ Auth::user()->name }}
                </span>
                <form action="{{ route('dashboard.logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn-icon danger" title="Logout">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            </div>
        </div>

        <!-- Content -->
        <div class="content-wrapper">

            {{-- Alerts --}}
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <!-- DataTables -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    @stack('scripts')
</body>
</html>
