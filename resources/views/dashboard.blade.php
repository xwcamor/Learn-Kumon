@extends('layouts.app')
@section('title', 'Panel | Learn Kumon')
@section('content')
<div class="workspace-page">
    <header class="workspace-heading">
        <div class="workspace-heading-copy">
            <span class="eyebrow">TU ESPACIO DE TRABAJO</span>
            <h1>¡Hola, {{ auth()->user()->name }}!</h1>
            <p>Prepara una partida o continúa organizando tus cuestionarios.</p>
        </div>
        <div class="workspace-heading-actions">
            @if ($canTeach)
                <a class="btn btn-primary" href="{{ route('rooms.create') }}">＋ Crear sala</a>
            @else
                <a class="btn btn-primary" href="{{ route('quizzes.create') }}">＋ Crear cuestionario</a>
            @endif
        </div>
    </header>

    <div class="stats-grid">
        <article class="stat-card"><span>Cuestionarios</span><strong>{{ $quizzes }}</strong><small>En tu biblioteca</small></article>
        <article class="stat-card"><span>Salas creadas</span><strong>{{ $rooms }}</strong><small>Historial de partidas</small></article>
        <article class="stat-card"><span>Salas activas</span><strong>{{ $activeRooms }}</strong><small>Esperando o jugando</small></article>
    </div>

    <div class="dashboard-actions">
        <a class="action-card" href="{{ route('quizzes.index') }}"><span>▤</span><strong>Mis cuestionarios</strong><small>Crear, editar e importar preguntas</small><b>Administrar →</b></a>
        @if ($canTeach)
            <a class="action-card" href="{{ route('rooms.create') }}"><span>🎮</span><strong>Crear una sala</strong><small>Elige un cuestionario y comparte su código</small><b>Crear partida →</b></a>
        @endif
        <a class="action-card" href="{{ route('rooms.index') }}"><span>🌎</span><strong>Salas públicas</strong><small>Descubre partidas abiertas</small><b>Explorar →</b></a>
        @if ($canTeach)
            <a class="action-card" href="{{ route('exams.index') }}"><span>📝</span><strong>Exámenes y calificaciones</strong><small>Programar evaluaciones y revisar notas</small><b>Ver exámenes →</b></a>
            <a class="action-card" href="{{ route('rooms.manage') }}"><span>▤</span><strong>Mis salas</strong><small>Consultar, abrir y archivar tus salas</small><b>Administrar salas →</b></a>
            <a class="action-card" href="{{ route('rooms.create', ['mode' => 'exam']) }}"><span>📅</span><strong>Programar examen</strong><small>Selecciona un banco y configura fechas, nota e intentos</small><b>Preparar examen →</b></a>
        @endif
        <a class="action-card" href="{{ route('archive.index') }}"><span>▱</span><strong>Papelera</strong><small>Restaurar cuestionarios y salas archivadas</small><b>Ver archivados →</b></a>
        <a class="action-card" href="{{ route('audit.index') }}"><span>◎</span><strong>Registro de actividad</strong><small>Revisar quién hizo cambios y por qué</small><b>Ver actividad →</b></a>
        @if ($isAdmin)
            <a class="action-card" href="{{ route('users.index') }}"><span>👥</span><strong>Usuarios y perfiles</strong><small>Designar profesores y gestionar estudiantes</small><b>Administrar usuarios →</b></a>
        @endif
        <a class="action-card" href="{{ route('profile.edit') }}"><span>⚙</span><strong>Mi perfil</strong><small>Datos, contraseña y zona horaria de visualización</small><b>Configurar perfil →</b></a>
    </div>
</div>
@endsection