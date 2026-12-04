@extends('layouts.app')

@section('title', 'Papelera | Learn Kumon')

@section('content')
<div class="workspace-page">
    <nav class="workspace-breadcrumb" aria-label="Ruta de navegación">
        <a href="{{ route('dashboard') }}">Panel</a><span>/</span><strong>Papelera</strong>
    </nav>
    <header class="workspace-heading">
        <div class="workspace-heading-copy">
            <span class="eyebrow">ARCHIVO REVERSIBLE</span>
            <h1>Papelera</h1>
            <p>Los elementos archivados no aparecen en las listas activas, pero sus datos y calificaciones se conservan.</p>
        </div>
    </header>

    <section class="workspace-panel" style="margin-bottom:24px">
        <div class="workspace-panel-heading"><div><span class="workspace-section-kicker">BIBLIOTECA</span><h2>Cuestionarios archivados</h2></div></div>
        <div class="quiz-list">
            @forelse ($quizzes as $quiz)
                <article class="quiz-card">
                    <div class="quiz-card-icon">▤</div>
                    <div class="quiz-card-main">
                        <h3>{{ $quiz->title }}</h3>
                        <p>Archivado: {{ $quiz->archived_at?->copy()->timezone($timezone)->format('d/m/Y H:i') }} · {{ $quiz->questions_count }} preguntas</p>
                    </div>
                    <form method="POST" action="{{ route('archive.quiz.restore', $quiz) }}">
                        @csrf
                        <button class="btn btn-secondary btn-sm" type="submit">Restaurar</button>
                    </form>
                </article>
            @empty
                <p class="muted">No tienes cuestionarios archivados.</p>
            @endforelse
        </div>
        @if ($quizzes->hasPages())
            {{ $quizzes->links('vendor.pagination.learn-kumon') }}
        @endif
    </section>

    <section class="workspace-panel">
        <div class="workspace-panel-heading"><div><span class="workspace-section-kicker">SALAS Y EVALUACIONES</span><h2>Salas archivadas</h2></div></div>
        <div class="quiz-list">
            @forelse ($rooms as $room)
                <article class="quiz-card">
                    <div class="quiz-card-icon">{{ $room->mode === 'exam' ? '📝' : '🎮' }}</div>
                    <div class="quiz-card-main">
                        <h3>{{ $room->title }}</h3>
                        <p>{{ $room->mode === 'exam' ? 'Examen' : 'Partida' }} · Código {{ $room->code }} · {{ $room->participants_count }} participantes · Archivado {{ $room->archived_at?->copy()->timezone($timezone)->format('d/m/Y H:i') }}</p>
                    </div>
                    <form method="POST" action="{{ route('archive.room.restore', $room->code) }}">
                        @csrf
                        <button class="btn btn-secondary btn-sm" type="submit">Restaurar</button>
                    </form>
                </article>
            @empty
                <p class="muted">No tienes salas archivadas.</p>
            @endforelse
        </div>
        @if ($rooms->hasPages())
            {{ $rooms->links('vendor.pagination.learn-kumon') }}
        @endif
    </section>
</div>
@endsection
