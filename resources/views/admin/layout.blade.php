<!DOCTYPE html>
<html lang="es" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel · Gateway')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono&display=swap" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}" rel="stylesheet">
</head>
<body>
    @auth('admin')
    <nav class="navbar navbar-expand">
        <div class="container">
            <a class="navbar-brand" href="{{ route('admin.dashboard') }}">
                <i class="bi bi-shield-check"></i> Verification Gateway
            </a>
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">Resumen</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.sessions.*') ? 'active' : '' }}" href="{{ route('admin.sessions.index') }}">Sesiones</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.integrators.*') ? 'active' : '' }}" href="{{ route('admin.integrators.index') }}">Integradores</a></li>
            </ul>
            <span class="text-muted small me-3 d-none d-sm-inline">{{ auth('admin')->user()->email }}</span>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button class="btn btn-sm btn-outline-secondary">Cerrar sesión</button>
            </form>
        </div>
    </nav>
    @endauth

    <main class="container py-4">
        @if (session('status'))
            <div class="alert alert-info">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>
</body>
</html>
