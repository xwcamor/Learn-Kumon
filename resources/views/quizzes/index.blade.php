@extends('layouts.app')

@section('title', 'Cuestionarios | Learn Fun')

@section('content')
<div class="workspace-page">
    <nav class="workspace-breadcrumb" aria-label="Ruta de navegación">
        <a href="{{ route('dashboard') }}">Panel</a><span>/</span><strong>Cuestionarios</strong>
    </nav>

    <header class="workspace-heading">
        <div class="workspace-heading-copy">
            <span class="eyebrow">TU BIBLIOTECA</span>
            <h1>Cuestionarios</h1>
            <p>Organiza tus bancos de preguntas, edita su contenido y prepara nuevas partidas.</p>
        </div>
        <div class="workspace-heading-actions">
            <a class="btn btn-primary" href="{{ route('quizzes.create') }}">＋ Nuevo cuestionario</a>
        </div>
    </header>

    <div class="quiz-list">
        @forelse ($quizzes as $quiz)
            <article class="quiz-card">
                <div class="quiz-card-icon">▤</div>
                <div class="quiz-card-main">
                    <div class="quiz-card-title">
                        <h3>{{ $quiz->title }}</h3>
                        @if ($quiz->is_template)<span class="pill pill-purple">PLANTILLA</span>@endif
                        @if ($quiz->is_published)
                            <span class="status-pill status-published">Publicado</span>
                        @else
                            <span class="status-pill status-draft">Borrador</span>
                        @endif
                    </div>
                    <p>{{ $quiz->description ?: 'Sin descripción' }}</p>
                    <div class="quiz-meta">
                        <span>{{ $quiz->questions_count }} preguntas</span>
                        <span>{{ $quiz->time_limit_seconds }} s por pregunta</span>
                        @if ($quiz->is_published && $quiz->user_id === auth()->id())
                            <span>Editable después de publicar</span>
                        @endif
                    </div>
                </div>
                <div class="quiz-card-actions">
                    @if ($quiz->user_id === auth()->id() || auth()->user()->role === 'admin')
                        <a class="btn btn-secondary btn-sm" href="{{ route('quizzes.edit', $quiz) }}">
                            {{ $quiz->is_published ? 'Editar' : 'Editar borrador' }}
                        </a>
                    @elseif ($quiz->is_template)
                        <form method="POST" action="{{ route('quizzes.duplicate', $quiz) }}">
                            @csrf
                            <button class="btn btn-secondary btn-sm" type="submit">Crear copia</button>
                        </form>
                    @endif
                    @if ($quiz->is_published)
                        <a class="btn btn-primary btn-sm" href="{{ route('rooms.create', ['quiz_id' => $quiz->id]) }}">Crear sala</a>
                    @endif
                </div>
            </article>
        @empty
            <div class="empty-state">
                <span>▤</span>
                <h3>Aún no tienes cuestionarios</h3>
                <p>Crea uno nuevo o duplica una plantilla de demostración para empezar.</p>
                <a class="btn btn-primary" href="{{ route('quizzes.create') }}">Crear cuestionario</a>
            </div>
        @endforelse
    </div>
    {{ $quizzes->links() }}
</div>
@endsection