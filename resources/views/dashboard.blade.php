@extends('layouts.app')
@section('title', 'Panel | Learn Fun')
@section('content')
<div class="workspace-page">
    <header class="workspace-heading">
        <div class="workspace-heading-copy">
            <span class="eyebrow">TU ESPACIO DE TRABAJO</span>
            <h1>¡Hola, {{ auth()->user()->name }}!</h1>
            <p>Prepara una partida o continúa organizando tus cuestionarios.</p>
        </div>
        <div class="workspace-heading-actions">
            <a class="btn btn-primary" href="{{ route('rooms.create') }}">＋ Crear sala</a>
        </div>
    </header>

    <div class="stats-grid">
        <article class="stat-card"><span>Cuestionarios</span><strong>{{ $quizzes }}</strong><small>En tu biblioteca</small></article>
        <article class="stat-card"><span>Salas creadas</span><strong>{{ $rooms }}</strong><small>Historial de partidas</small></article>
        <article class="stat-card"><span>Salas activas</span><strong>{{ $activeRooms }}</strong><small>Esperando o jugando</small></article>
    </div>

    <div class="dashboard-actions">
        <a class="action-card" href="{{ route('quizzes.index') }}"><span>▤</span><strong>Mis cuestionarios</strong><small>Crear, editar e importar preguntas</small><b>Administrar →</b></a>
        <a class="action-card" href="{{ route('rooms.create') }}"><span>🎮</span><strong>Crear una sala</strong><small>Elige un cuestionario y comparte su código</small><b>Crear partida →</b></a>
        <a class="action-card" href="{{ route('rooms.index') }}"><span>🌎</span><strong>Salas públicas</strong><small>Descubre partidas abiertas</small><b>Explorar →</b></a>
        <a class="action-card" href="{{ route('exams.index') }}"><span>📝</span><strong>Exámenes y calificaciones</strong><small>Programar evaluaciones y revisar notas</small><b>Ver exámenes →</b></a>
        <a class="action-card" href="{{ route('rooms.create', ['mode' => 'exam']) }}"><span>📅</span><strong>Programar examen integral</strong><small>20 preguntas · Disponible hoy hasta las 5:00 p. m.</small><b>Preparar examen →</b></a>
    </div>
</div>
@endsection