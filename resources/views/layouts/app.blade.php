<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Learn Fun | Aprende jugando')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body><div class="app-shell">
<header class="topbar">
<a class="brand" href="{{ route('home') }}" aria-label="Learn Fun, inicio"><span class="brand-mark">✦</span><span>Learn<span class="brand-accent"> Fun</span></span></a>
<nav class="main-nav" aria-label="Navegación principal">
<a class="{{ request()->routeIs('rooms.index') ? 'is-active' : '' }}" href="{{ route('rooms.index') }}" @if(request()->routeIs('rooms.index')) aria-current="page" @endif>Salas públicas</a>
@auth
<a class="{{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>Panel</a>
<a class="{{ request()->routeIs('quizzes.*','questions.*') ? 'is-active' : '' }}" href="{{ route('quizzes.index') }}" @if(request()->routeIs('quizzes.*','questions.*')) aria-current="page" @endif>Cuestionarios</a>
@if(in_array(auth()->user()->role ?? '', ['admin','teacher'], true))
<a class="{{ request()->routeIs('exams.*') ? 'is-active' : '' }}" href="{{ route('exams.index') }}" @if(request()->routeIs('exams.*')) aria-current="page" @endif>Exámenes</a>
<a class="{{ request()->routeIs('rooms.create') ? 'is-active' : '' }}" href="{{ route('rooms.create') }}" @if(request()->routeIs('rooms.create')) aria-current="page" @endif>Crear sala</a>
@endif
@if((auth()->user()->role ?? '') === 'admin')
<a class="{{ request()->routeIs('users.*') ? 'is-active' : '' }}" href="{{ route('users.index') }}" @if(request()->routeIs('users.*')) aria-current="page" @endif>Usuarios</a>
@endif
@endauth
</nav>
<div class="nav-actions"><a class="help-icon" href="{{ route('help') }}" aria-label="Abrir manual y ayuda" title="Manual y ayuda"><span aria-hidden="true">?</span><span class="help-label">Ayuda</span></a>@auth
<span class="user-chip"><span class="avatar-dot">{{ mb_substr(auth()->user()->name,0,1) }}</span><span>{{ auth()->user()->name }}</span>@if((auth()->user()->role ?? '')==='admin')<span class="admin-tag">ADMIN</span>@elseif((auth()->user()->role ?? '')==='teacher')<span class="admin-tag">PROFESOR</span>@else<span class="admin-tag">ESTUDIANTE</span>@endif</span>
<form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost btn-sm">Salir</button></form>
@else<a class="btn btn-ghost btn-sm" href="{{ route('login') }}">Ingresar</a><a class="btn btn-primary btn-sm" href="{{ route('register') }}">Crear cuenta</a>@endauth</div>
</header>
@if(session('success'))<div class="flash flash-success">✓ {{ session('success') }}</div>@endif
@if($errors->any())<div class="flash flash-error"><strong>Revisa estos datos:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<main class="page-content">@yield('content')</main>
<footer class="site-footer"><span>✦ Learn Fun</span><span>Aprender también puede ser una competencia divertida.</span></footer>
</div></body></html>
