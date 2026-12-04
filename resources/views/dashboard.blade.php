@extends('layouts.app')
@section('title', 'Panel | Learn Kumon')
@section('content')
@php
    $dashboardRoleLabel = match(auth()->user()->role ?? 'student') {
        'admin' => 'Administrador',
        'teacher' => 'Profesor',
        default => 'Estudiante',
    };
@endphp
<div class="lk-dashboard">
    <section class="lk-welcome">
        <div class="lk-welcome-copy">
            <span class="lk-kicker"><span class="lk-kicker-dot"></span> LEARN KUMON · TU ESPACIO</span>
            <h1>¡Hola, {{ auth()->user()->name }}!</h1>
            <p>Todo lo que necesitas para crear experiencias de aprendizaje, compartirlas y seguir el progreso de tus actividades.</p>
            <div class="lk-welcome-meta">
                <span><span class="lk-meta-check">✓</span> Tu espacio está listo</span>
                <span class="lk-meta-divider"></span>
                <span>{{ $canTeach ? 'Herramientas de creación y gestión' : 'Aprende, practica y participa' }}</span>
            </div>
        </div>
        <div class="lk-welcome-art" aria-hidden="true">
            <div class="lk-art-orbit lk-art-orbit-one"></div>
            <div class="lk-art-orbit lk-art-orbit-two"></div>
            <div class="lk-art-spark lk-art-spark-one">✦</div>
            <div class="lk-art-spark lk-art-spark-two">✧</div>
            <div class="lk-art-tile lk-art-tile-back"></div>
            <div class="lk-art-tile lk-art-tile-front">
                <span class="lk-art-tile-label">LEARN · PLAY · GROW</span>
                <strong>Tu próxima<br>gran idea.</strong>
                <span class="lk-art-tile-symbol">✦</span>
            </div>
            <div class="lk-art-float"><span>⚡</span><div><strong>Aprendizaje activo</strong><small>Una pregunta a la vez</small></div></div>
        </div>
        <div class="lk-welcome-actions">
            @if ($canTeach)
                <a class="lk-button lk-button-white" href="{{ route('rooms.create') }}">＋ Crear sala <span>→</span></a>
                <a class="lk-button lk-button-glass" href="{{ route('quizzes.create') }}">Crear cuestionario</a>
            @else
                <a class="lk-button lk-button-white" href="{{ route('quizzes.create') }}">＋ Crear cuestionario <span>→</span></a>
                <a class="lk-button lk-button-glass" href="{{ route('rooms.index') }}">Explorar salas</a>
            @endif
        </div>
    </section>

    <section class="lk-stat-grid" aria-label="Resumen de actividad">
        <article class="lk-stat-card lk-stat-violet">
            <div class="lk-stat-top"><span class="lk-stat-icon">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 3.75h7.5L19 8.2v11.05A1.75 1.75 0 0 1 17.25 21h-10.5A1.75 1.75 0 0 1 5 19.25V5.5A1.75 1.75 0 0 1 6.75 3.75Z" stroke="currentColor" stroke-width="1.7"/><path d="M14 4v4.5h4.5M8.5 12h7M8.5 15.5h7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            </span><span class="lk-stat-trend">Biblioteca</span></div>
            <strong>{{ $quizzes }}</strong>
            <span class="lk-stat-label">Cuestionarios</span>
            <small>Actividades en tu biblioteca</small>
        </article>
        <article class="lk-stat-card lk-stat-blue">
            <div class="lk-stat-top"><span class="lk-stat-icon">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7.25A2.25 2.25 0 0 1 6.25 5h11.5A2.25 2.25 0 0 1 20 7.25v9.5A2.25 2.25 0 0 1 17.75 19H6.25A2.25 2.25 0 0 1 4 16.75v-9.5Z" stroke="currentColor" stroke-width="1.7"/><path d="m10 9 5 3-5 3V9Z" fill="currentColor"/></svg>
            </span><span class="lk-stat-trend">Historial</span></div>
            <strong>{{ $rooms }}</strong>
            <span class="lk-stat-label">Salas creadas</span>
            <small>Partidas que has organizado</small>
        </article>
        <article class="lk-stat-card lk-stat-green">
            <div class="lk-stat-top"><span class="lk-stat-icon">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3.5v3M12 17.5v3M3.5 12h3m11 0h3M6 6l2.1 2.1m7.8 7.8L18 18m0-12-2.1 2.1m-7.8 7.8L6 18" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><circle cx="12" cy="12" r="4.25" stroke="currentColor" stroke-width="1.7"/></svg>
            </span><span class="lk-stat-trend">En este momento</span></div>
            <strong>{{ $activeRooms }}</strong>
            <span class="lk-stat-label">Salas activas</span>
            <small>Esperando participantes o en juego</small>
        </article>
    </section>

    <div class="lk-dashboard-content">
        <section class="lk-main-tools">
            <div class="lk-section-heading">
                <div><span class="lk-section-kicker">EMPIEZA POR AQUÍ</span><h2>¿Qué quieres hacer hoy?</h2><p>Accesos directos para continuar con tu aprendizaje.</p></div>
            </div>
            <div class="lk-primary-actions">
                @if ($canTeach)
                    <a class="lk-primary-action lk-action-purple" href="{{ route('rooms.create') }}">
                        <span class="lk-action-icon">🎮</span><span class="lk-action-tag">PARTIDAS EN VIVO</span>
                        <strong>Crear una sala</strong><small>Elige un cuestionario y comparte el código con tus participantes.</small><span class="lk-action-link">Preparar partida <b>↗</b></span>
                    </a>
                    <a class="lk-primary-action lk-action-coral" href="{{ route('rooms.create', ['mode' => 'exam']) }}">
                        <span class="lk-action-icon">📝</span><span class="lk-action-tag">EVALUACIÓN FORMAL</span>
                        <strong>Programar examen</strong><small>Define fechas, intentos, calificación y quiénes pueden rendirlo.</small><span class="lk-action-link">Configurar examen <b>↗</b></span>
                    </a>
                @else
                    <a class="lk-primary-action lk-action-purple" href="{{ route('quizzes.create') }}">
                        <span class="lk-action-icon">✍️</span><span class="lk-action-tag">CREA A TU MANERA</span>
                        <strong>Crear cuestionario</strong><small>Construye tu propio banco de preguntas y practica a tu ritmo.</small><span class="lk-action-link">Crear actividad <b>↗</b></span>
                    </a>
                    <a class="lk-primary-action lk-action-coral" href="{{ route('rooms.index') }}">
                        <span class="lk-action-icon">🌎</span><span class="lk-action-tag">APRENDE CON OTROS</span>
                        <strong>Explorar salas</strong><small>Encuentra partidas públicas y participa con otros estudiantes.</small><span class="lk-action-link">Ver salas disponibles <b>↗</b></span>
                    </a>
                @endif
            </div>
            <div class="lk-section-heading lk-tools-heading">
                <div><span class="lk-section-kicker">TU PLATAFORMA</span><h2>Otras herramientas</h2></div>
            </div>
            <div class="lk-tool-grid">
                <a class="lk-tool-link" href="{{ route('quizzes.index') }}"><span class="lk-tool-icon lk-tool-purple">▤</span><span><strong>Mis cuestionarios</strong><small>Crear, editar e importar preguntas</small></span><b>→</b></a>
                @if ($canTeach)
                    <a class="lk-tool-link" href="{{ route('rooms.manage') }}"><span class="lk-tool-icon lk-tool-blue">▣</span><span><strong>Mis salas</strong><small>Abrir, consultar y archivar partidas</small></span><b>→</b></a>
                    <a class="lk-tool-link" href="{{ route('exams.index') }}"><span class="lk-tool-icon lk-tool-orange">◎</span><span><strong>Exámenes y notas</strong><small>Evaluaciones y resultados</small></span><b>→</b></a>
                @endif
                <a class="lk-tool-link" href="{{ route('archive.index') }}"><span class="lk-tool-icon lk-tool-slate">▱</span><span><strong>Papelera</strong><small>Restaurar actividades archivadas</small></span><b>→</b></a>
                <a class="lk-tool-link" href="{{ route('audit.index') }}"><span class="lk-tool-icon lk-tool-green">⌁</span><span><strong>Registro de actividad</strong><small>Consultar cambios y movimientos</small></span><b>→</b></a>
                @if ($isAdmin)
                    <a class="lk-tool-link" href="{{ route('users.index') }}"><span class="lk-tool-icon lk-tool-pink">♙</span><span><strong>Usuarios y perfiles</strong><small>Administrar permisos y cuentas</small></span><b>→</b></a>
                @endif
                <a class="lk-tool-link" href="{{ route('profile.edit') }}"><span class="lk-tool-icon lk-tool-slate">⚙</span><span><strong>Mi perfil</strong><small>Datos personales y zona horaria</small></span><b>→</b></a>
            </div>
        </section>

        <aside class="lk-dashboard-aside">
            <section class="lk-aside-card lk-aside-guide">
                <span class="lk-aside-icon">✦</span>
                <span class="lk-section-kicker">UN CONSEJO</span>
                <h3>Aprender funciona mejor cuando participas.</h3>
                <p>Combina cuestionarios de práctica con partidas en vivo para reforzar lo que vas estudiando.</p>
                <a href="{{ route('help') }}">Conoce cómo funciona <span>→</span></a>
            </section>
            <section class="lk-aside-card lk-aside-profile">
                <div class="lk-profile-avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</div>
                <div><strong>{{ auth()->user()->name }}</strong><small>{{ $dashboardRoleLabel }}</small></div>
                <a href="{{ route('profile.edit') }}" aria-label="Editar perfil">↗</a>
            </section>
        </aside>
    </div>
</div>
@endsection
