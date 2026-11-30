@extends('layouts.app')

@section('title', 'Editar cuestionario | PlayLab')

@section('content')
    <div class="quiz-editor-header">
        <div>
            <span class="eyebrow">BIBLIOTECA DE CUESTIONARIOS</span>
            <div class="quiz-editor-title-row">
                <h1>{{ $quiz->title }}</h1>
                @if ($quiz->is_published)
                    <span class="pill pill-green">PUBLICADO</span>
                @else
                    <span class="pill">BORRADOR</span>
                @endif
            </div>
            <p>{{ $quiz->questions()->count() }} preguntas · {{ $quiz->time_limit_seconds }} segundos por pregunta</p>
        </div>
        <div class="quiz-editor-header-actions">
            @if ($quiz->is_published)
                <a class="btn btn-primary" href="{{ route('rooms.create', ['quiz_id' => $quiz->id]) }}">Crear sala →</a>
            @endif
            <a class="btn btn-ghost" href="{{ route('quizzes.index') }}">← Biblioteca</a>
        </div>
    </div>

    @if ($quiz->is_published)
        <div class="quiz-published-note">
            <span>✓</span>
            <div>
                <strong>Este cuestionario está publicado y puedes seguir editándolo.</strong>
                <small>Los cambios se aplican al cuestionario para las próximas partidas. Si hay una sala en curso basada en estas preguntas, espera a que termine antes de modificar o eliminar preguntas y alternativas.</small>
            </div>
        </div>
    @endif

    <section class="quiz-editor-card">
        <div class="quiz-editor-section-heading">
            <div>
                <h2>Configuración general</h2>
                <p>Actualiza los datos y el comportamiento del cuestionario.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('quizzes.update', $quiz) }}" class="quiz-editor-form">
            @csrf
            @method('PUT')

            <div class="quiz-editor-field">
                <label for="quiz-title">Nombre del cuestionario</label>
                <input id="quiz-title" name="title" value="{{ old('title', $quiz->title) }}" required maxlength="160">
                @error('title') <span class="field-error">{{ $message }}</span> @enderror
            </div>

            <div class="quiz-editor-field">
                <label for="quiz-description">Descripción</label>
                <textarea id="quiz-description" name="description" rows="3" maxlength="2000">{{ old('description', $quiz->description) }}</textarea>
                @error('description') <span class="field-error">{{ $message }}</span> @enderror
            </div>

            <div class="quiz-editor-field quiz-editor-time">
                <label for="time-limit">Tiempo por pregunta</label>
                <select id="time-limit" name="time_limit_seconds">
                    @foreach ([5, 10, 15, 20, 30, 60, 120] as $seconds)
                        <option value="{{ $seconds }}" @selected(old('time_limit_seconds', $quiz->time_limit_seconds) == $seconds)>
                            {{ $seconds }} segundos
                        </option>
                    @endforeach
                </select>
                @error('time_limit_seconds') <span class="field-error">{{ $message }}</span> @enderror
            </div>

            <div class="quiz-editor-checks">
                <label class="quiz-editor-check">
                    <input type="checkbox" name="randomize_questions" value="1" @checked(old('randomize_questions', $quiz->randomize_questions))>
                    <span><strong>Mezclar preguntas</strong><small>Orden diferente en cada sala nueva.</small></span>
                </label>
                <label class="quiz-editor-check">
                    <input type="checkbox" name="randomize_answers" value="1" @checked(old('randomize_answers', $quiz->randomize_answers))>
                    <span><strong>Mezclar alternativas</strong><small>Evita que la posición dé pistas.</small></span>
                </label>
                <label class="quiz-editor-check quiz-editor-publish">
                    <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $quiz->is_published))>
                    <span><strong>Publicado</strong><small>Permite utilizarlo al crear nuevas salas.</small></span>
                </label>
            </div>

            <div class="quiz-editor-form-actions">
                <span>También puedes editar preguntas después de publicar.</span>
                <button class="btn btn-primary" type="submit">Guardar cambios</button>
            </div>
        </form>
    </section>

    <section class="quiz-question-section">
        <div class="quiz-question-section-heading">
            <div>
                <span class="eyebrow">CONTENIDO</span>
                <h2>Preguntas <span>{{ $quiz->questions->count() }}</span></h2>
                <p>Agrega nuevas preguntas o modifica las que ya existen.</p>
            </div>
            <a class="btn btn-primary" href="{{ route('questions.create', $quiz) }}">＋ Agregar pregunta</a>
        </div>

        <div class="question-list">
            @forelse ($quiz->questions as $question)
                <article class="question-row quiz-editor-question">
                    <div class="question-number">{{ $loop->iteration }}</div>
                    <div class="question-row-main">
                        <strong>{{ $question->question_text }}</strong>
                        <small>
                            {{ $question->category ?: 'General' }} ·
                            {{ $question->options->count() }} alternativas ·
                            {{ $question->question_type === 'multiple_choice' ? 'Varias correctas' : ($question->question_type === 'true_false' ? 'Verdadero/Falso' : 'Una correcta') }}
                        </small>
                    </div>
                    <div class="row-actions">
                        <a class="btn btn-outline btn-sm" href="{{ route('questions.edit', $question) }}">Editar</a>
                        <form method="POST" action="{{ route('questions.destroy', $question) }}"
                            onsubmit="return confirm('¿Eliminar esta pregunta?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-danger-ghost btn-sm" type="submit">Eliminar</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="empty-state compact">
                    <span>📝</span>
                    <h3>Aún no hay preguntas</h3>
                    <p>Agrega la primera para poder utilizar este cuestionario.</p>
                    <a class="btn btn-primary" href="{{ route('questions.create', $quiz) }}">Agregar pregunta</a>
                </div>
            @endforelse
        </div>
    </section>
@endsection
