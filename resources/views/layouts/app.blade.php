<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#6848dc">
    <title>@yield('title', 'Learn Kumon | Aprende jugando')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="{{ auth()->check() ? 'lk-authenticated' : 'lk-public' }}">
<div class="app-shell">
    <header class="topbar topbar-clean lk-topbar">
        <a class="brand" href="{{ route('home') }}" aria-label="Learn Kumon, inicio">
            <span class="brand-mark">✦</span>
            <span>Learn<span class="brand-accent"> Kumon</span></span>
        </a>

        @auth
            <nav class="main-nav main-nav-clean" aria-label="Navegación principal">
                <a class="{{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}">Panel</a>
                <a class="{{ request()->routeIs('quizzes.*','questions.*') ? 'is-active' : '' }}" href="{{ route('quizzes.index') }}">Cuestionarios</a>
                @if(in_array(auth()->user()->role ?? '', ['admin','teacher'], true))
                    <details class="nav-dropdown">
                        <summary class="{{ request()->routeIs('rooms.manage','rooms.create','exams.*','users.*','audit.*','archive.*') ? 'is-active' : '' }}">
                            Gestión <span aria-hidden="true">⌄</span>
                        </summary>
                        <div class="nav-dropdown-menu">
                            <a href="{{ route('rooms.manage') }}">Mis salas</a>
                            <a href="{{ route('exams.index') }}">Exámenes y notas</a>
                            <a href="{{ route('rooms.create') }}">Crear sala</a>
                            <a href="{{ route('archive.index') }}">Papelera</a>
                            @if((auth()->user()->role ?? '') === 'admin')
                                <div class="nav-dropdown-divider"></div>
                                <a href="{{ route('users.index') }}">Usuarios y perfiles</a>
                                <a href="{{ route('audit.index') }}">Auditoría institucional</a>
                            @else
                                <a href="{{ route('audit.index') }}">Mi actividad</a>
                            @endif
                        </div>
                    </details>
                @else
                    <a class="{{ request()->routeIs('archive.*') ? 'is-active' : '' }}" href="{{ route('archive.index') }}">Papelera</a>
                @endif
            </nav>
        @else
            <nav class="main-nav main-nav-clean" aria-label="Navegación principal">
                <a class="{{ request()->routeIs('rooms.index') ? 'is-active' : '' }}" href="{{ route('rooms.index') }}">Salas públicas</a>
                <a href="{{ route('help') }}">Cómo funciona</a>
            </nav>
        @endauth

        <div class="nav-actions nav-actions-clean">
            <a class="help-icon help-link-clean" href="{{ route('help') }}" aria-label="Abrir manual y ayuda" title="Ayuda">
                <span aria-hidden="true">?</span><span class="help-label">Ayuda</span>
            </a>
            @auth
                @php
                    $currentUser = auth()->user();
                    $roleLabel = match($currentUser->role ?? 'student') {
                        'admin' => 'Administrador',
                        'teacher' => 'Profesor',
                        default => 'Estudiante',
                    };
                @endphp
                <details class="account-dropdown">
                    <summary>
                        <span class="avatar-dot">{{ mb_substr($currentUser->name, 0, 1) }}</span>
                        <span class="account-summary-copy">
                            <strong>{{ $currentUser->name }}</strong>
                            <small>{{ $roleLabel }}</small>
                        </span>
                        <span class="account-chevron" aria-hidden="true">⌄</span>
                    </summary>
                    <div class="account-dropdown-menu">
                        <div class="account-dropdown-heading">
                            <strong>{{ $currentUser->name }}</strong>
                            <small>{{ $currentUser->email }}</small>
                        </div>
                        <a href="{{ route('profile.edit') }}">Mi perfil y preferencias</a>
                        <a href="{{ route('audit.index') }}">Mi actividad</a>
                        <div class="nav-dropdown-divider"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit">Cerrar sesión</button>
                        </form>
                    </div>
                </details>
            @else
                <a class="btn btn-ghost btn-sm" href="{{ route('login') }}">Ingresar</a>
                <a class="btn btn-primary btn-sm" href="{{ route('register') }}">Crear cuenta</a>
            @endauth
        </div>
    </header>

    @if(session('success'))
        <div class="flash flash-success">✓ {{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="flash flash-error">
            <strong>Revisa estos datos:</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <main class="page-content">@yield('content')</main>
    <footer class="site-footer">
        <span>✦ Learn Kumon</span>
        <span>Aprender también puede ser una competencia divertida.</span>
    </footer>
</div>
</body>
</html>
