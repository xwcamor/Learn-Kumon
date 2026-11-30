@extends('layouts.app')

@section('title', 'Cuestionarios | PlayLab')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">TU BIBLIOTECA</span>
            <h1>Cuestionarios</h1>
            <p class="muted">Administra tus preguntas, actualiza cuestionarios publicados y prepara nuevas partidas.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('quizzes.create') }}">＋ Nuevo cuestionario</a>
    </div>

    <div class="quiz-list">
        @forelse ($quizzes as $quiz)
            <article class="quiz-card">
                <div class="quiz-card-icon">📚</div>

                <div class="quiz-card-main">
                    <div class="quiz-card-title">
                        <h3>{{ $quiz->title }}</h3>

                        @if ($quiz->is_template)
                            <span class="pill pill-purple">PLANTILLA</span>
                        @endif

                        @if ($quiz->is_published)
                            <span class="pill pill-green">PUBLICADO</span>
                        @else
                            <span class="pill">BORRADOR</span>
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
                        <a class="btn btn-outline btn-sm" href="{{ route('quizzes.edit', $quiz) }}">
                            {{ $quiz->is_published ? 'Seguir editando' : 'Editar borrador' }}
                        </a>
                    @elseif ($quiz->is_template)
                        <form method="POST" action="{{ route('quizzes.duplicate', $quiz) }}">
                            @csrf
                            <button class="btn btn-outline btn-sm" type="submit">Crear copia para editar</button>
                        </form>
                    @endif

                    @if ($quiz->is_published)
                        <a class="btn btn-primary btn-sm" href="{{ route('rooms.create', ['quiz_id' => $quiz->id]) }}">Crear sala</a>
                    @endif
                </div>
            </article>
        @empty
            <div class="empty-state">
                <span>📝</span>
                <h3>Aún no tienes cuestionarios</h3>
                <p>Crea el primero o crea una copia editable de la plantilla de demostración.</p>
                <a class="btn btn-primary" href="{{ route('quizzes.create') }}">Crear cuestionario</a>
            </div>
        @endforelse
    </div>

    {{ $quizzes->links() }}
@endsection
