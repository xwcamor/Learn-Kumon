@extends('layouts.app')

@section('title', 'Editar cuestionario | Learn Kumon')

@section('content')
    <div class="workspace-page">
        <nav class="workspace-breadcrumb" aria-label="Ruta de navegación">
            <a href="{{ route('dashboard') }}">Panel</a>
            <span>/</span>
            <a href="{{ route('quizzes.index') }}">Cuestionarios</a>
            <span>/</span>
            <strong>Editar</strong>
        </nav>

        <header class="workspace-heading">
            <div class="workspace-heading-copy">
                <span class="eyebrow">EDITOR DE CUESTIONARIOS</span>
                <div class="workspace-title-line">
                    <h1>{{ $quiz->title }}</h1>
                    @if ($quiz->is_published)
                        <span class="status-pill status-published">Publicado</span>
                    @else
                        <span class="status-pill status-draft">Borrador</span>
                    @endif
                </div>
                <p>Organiza el contenido, ajusta las reglas y prepara el cuestionario para tu próxima partida.</p>
            </div>
            <div class="workspace-heading-actions">
                @if ($quiz->is_published && $quiz->questions->isNotEmpty())
                    <a class="btn btn-primary" href="{{ route('rooms.create', ['quiz_id' => $quiz->id]) }}">Crear sala <span>→</span></a>
                @endif
                <a class="btn btn-secondary" href="{{ route('quizzes.index') }}">Volver a biblioteca</a>
                @if (! $quiz->is_template && ! $quiz->is_shared && ($quiz->user_id === auth()->id() || (auth()->user()->role ?? '') === 'admin'))
                    <details class="archive-details">
                        <summary class="btn btn-danger-ghost">Archivar cuestionario</summary>
                        <form method="POST" action="{{ route('archive.quiz', $quiz) }}" class="archive-form">
                            @csrf
                            <label>Motivo del archivo
                                <textarea name="reason" rows="2" minlength="5" maxlength="1000" placeholder="Indica por qué archivas este cuestionario..." required></textarea>
                            </label>
                            <button class="btn btn-danger-ghost btn-sm" type="submit">Confirmar archivo</button>
                        </form>
                    </details>
                @endif
            </div>
        </header>

        <div class="workspace-metrics">
            <div class="workspace-metric">
                <span class="workspace-metric-icon">▤</span>
                <div><strong>{{ $quiz->questions->count() }}</strong><small>Preguntas</small></div>
            </div>
            <div class="workspace-metric">
                <span class="workspace-metric-icon">◷</span>
                <div><strong>{{ $quiz->time_limit_seconds }} s</strong><small>Tiempo por pregunta</small></div>
            </div>
            <div class="workspace-metric">
                <span class="workspace-metric-icon">↗</span>
                <div><strong>{{ $quiz->randomize_questions ? 'Activado' : 'Desactivado' }}</strong><small>Orden aleatorio</small></div>
            </div>
        </div>

        @if ($quiz->is_published)
            <div class="workspace-notice workspace-notice-success">
                <span>✓</span>
                <div>
                    <strong>Este cuestionario está publicado y puedes seguir editándolo.</strong>
                    <p>Los cambios afectan a las próximas partidas. Evita modificar preguntas mientras haya una sala activa que utilice este cuestionario.</p>
                </div>
            </div>
        @endif

        <div class="quiz-workspace-grid">
            <section class="workspace-panel quiz-settings-panel">
                <div class="workspace-panel-heading">
                    <div>
                        <span class="workspace-section-kicker">01 · CONFIGURACIÓN</span>
                        <h2>Datos del cuestionario</h2>
                        <p>Define su nombre y las reglas generales.</p>
                    </div>
                    <span class="workspace-panel-icon">⚙</span>
                </div>

                <form enctype="multipart/form-data" method="POST" action="{{ route('quizzes.update', $quiz) }}" class="workspace-form">
                    @csrf
                    @method('PUT')

                    <div class="workspace-field">
                        <label for="quiz-title">Nombre</label>
                        <input id="quiz-title" name="title" value="{{ old('title', $quiz->title) }}" required maxlength="160">
                        @error('title') <span class="field-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="workspace-field">
                        <label for="quiz-description">Descripción <span>Opcional</span></label>
                        <textarea id="quiz-description" name="description" rows="4" maxlength="2000" placeholder="Describe los temas que incluye...">{{ old('description', $quiz->description) }}</textarea>
                        @error('description') <span class="field-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="workspace-field quiz-background-field">
                        <label for="quiz-background">Fondo del cuestionario <span>Opcional · JPG, PNG o WebP · Máximo 5 MB</span></label>
                        <input id="quiz-background" type="file" name="background" accept="image/jpeg,image/png,image/webp">
                        @if($quiz->background_path)
                            <div class="question-media-current">
                                <img src="{{ asset($quiz->background_path) }}" alt="Fondo actual del cuestionario">
                                <label><input type="checkbox" name="remove_background" value="1"> Quitar fondo actual</label>
                            </div>
                        @endif
                        @error('background')<span class="field-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="workspace-field">
                        <label for="time-limit">Tiempo por pregunta</label>
                        <select id="time-limit" name="time_limit_seconds">
                            @foreach ([5, 10, 15, 20, 30, 60, 120] as $seconds)
                                <option value="{{ $seconds }}" @selected(old('time_limit_seconds', $quiz->time_limit_seconds) == $seconds)>{{ $seconds }} segundos</option>
                            @endforeach
                        </select>
                        @error('time_limit_seconds') <span class="field-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="workspace-check-list">
                        <label class="workspace-check-row">
                            <input type="checkbox" name="randomize_questions" value="1" @checked(old('randomize_questions', $quiz->randomize_questions))>
                            <span><strong>Mezclar preguntas</strong><small>El orden cambia en cada sala.</small></span>
                        </label>
                        <label class="workspace-check-row">
                            <input type="checkbox" name="randomize_answers" value="1" @checked(old('randomize_answers', $quiz->randomize_answers))>
                            <span><strong>Mezclar alternativas</strong><small>Evita pistas por la posición.</small></span>
                        </label>
                        <label class="workspace-check-row workspace-check-publish">
                            <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $quiz->is_published))>
                            <span><strong>Publicar cuestionario</strong><small>Permite seleccionarlo al crear salas.</small></span>
                        </label>
                    </div>

                    <div class="workspace-form-footer">
                        <button class="btn btn-primary btn-block" type="submit">Guardar configuración</button>
                    </div>
                </form>
            </section>

            <section class="workspace-panel quiz-questions-panel">
                <div class="workspace-panel-heading quiz-questions-heading">
                    <div>
                        <span class="workspace-section-kicker">02 · CONTENIDO</span>
                        <h2>Banco de preguntas <span class="workspace-count">{{ $quiz->questions->count() }}</span></h2>
                        <p>Agrega, importa con IA o edita preguntas individualmente.</p>
                    </div>
                    <a class="btn btn-secondary btn-sm" href="{{ route('questions.create', $quiz) }}">＋ Una pregunta</a>
                </div>

                @include('questions._ai-import', ['quiz' => $quiz])

                <div class="question-bank-heading">
                    <strong>Preguntas del cuestionario</strong>
                    <span>{{ $quiz->questions->count() }} en total</span>
                </div>

                @if ($quiz->questions->isNotEmpty())
                    <form id="bulk-question-delete" method="POST" action="{{ route('questions.bulk-destroy', $quiz) }}" class="question-bulk-form">
                        @csrf
                        @method('DELETE')
                        <div class="question-bulk-toolbar">
                            <label class="question-select-all">
                                <input type="checkbox" id="question-select-all">
                                <span>Seleccionar todas</span>
                            </label>
                            <span class="question-selection-count" data-selected-count>0 seleccionadas</span>
                            <button class="btn btn-danger-ghost btn-sm" type="submit" data-bulk-delete disabled>Eliminar seleccionadas</button>
                        </div>
                        <label class="question-bulk-reason">
                            Motivo de eliminación
                            <textarea name="reason" rows="2" minlength="5" maxlength="1000" placeholder="Ej. Preguntas duplicadas, contenido desactualizado..." required></textarea>
                        </label>
                        @error('question_ids') <span class="field-error">{{ $message }}</span> @enderror
                        @error('reason') <span class="field-error">{{ $message }}</span> @enderror
                    </form>
                @endif

                <div class="workspace-question-list">
                    @forelse ($quiz->questions as $question)
                        <article class="workspace-question-row">
                            <div class="question-select-leading">
                                <label>
                                    <input type="checkbox" name="question_ids[]" value="{{ $question->id }}" form="bulk-question-delete" data-question-select aria-label="Seleccionar pregunta {{ $loop->iteration }}">
                                </label>
                                <span class="workspace-question-number">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            </div>
                            <div class="workspace-question-content">
                                <strong>{{ $question->question_text }}</strong>
                                <div class="workspace-question-meta">
                                    <span>{{ $question->category ?: 'General' }}</span>
                                    <i>·</i>
                                    <span>{{ $question->options->count() }} alternativas</span>
                                    <i>·</i>
                                    <span>{{ $question->question_type === 'multiple_choice' ? 'Varias correctas' : ($question->question_type === 'true_false' ? 'Verdadero / Falso' : 'Una correcta') }}</span>
                                </div>
                            </div>
                            <div class="workspace-question-actions">
                                <a href="{{ route('questions.edit', $question) }}" class="btn btn-secondary btn-xs">Editar</a>
                                <details class="archive-details">
                                    <summary class="btn btn-danger-soft btn-xs">Eliminar</summary>
                                    <form method="POST" action="{{ route('questions.destroy', $question) }}" class="archive-form">
                                        @csrf
                                        @method('DELETE')
                                        <label>Motivo de eliminación
                                            <textarea name="reason" rows="2" minlength="5" maxlength="1000" placeholder="Indica por qué se elimina esta pregunta..." required></textarea>
                                        </label>
                                        <button class="btn btn-danger-ghost btn-sm" type="submit">Confirmar eliminación</button>
                                    </form>
                                </details>
                            </div>
                        </article>
                    @empty
                        <div class="workspace-empty">
                            <span>✦</span>
                            <strong>Todavía no hay preguntas</strong>
                            <p>Agrega una manualmente o utiliza el asistente de IA para crear varias en un solo paso.</p>
                            <a href="{{ route('questions.create', $quiz) }}" class="btn btn-primary btn-sm">Agregar primera pregunta</a>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

    <script>
        (() => {
            const form = document.getElementById('bulk-question-delete');
            if (!form) return;

            const checkboxes = [...document.querySelectorAll('[data-question-select]')];
            const selectAll = document.getElementById('question-select-all');
            const button = form.querySelector('[data-bulk-delete]');
            const countLabel = form.querySelector('[data-selected-count]');

            const updateSelection = () => {
                const selected = checkboxes.filter((checkbox) => checkbox.checked).length;
                if (countLabel) countLabel.textContent = selected + (selected === 1 ? ' seleccionada' : ' seleccionadas');
                if (button) button.disabled = selected === 0;
                if (selectAll) {
                    selectAll.checked = selected > 0 && selected === checkboxes.length;
                    selectAll.indeterminate = selected > 0 && selected < checkboxes.length;
                }
            };

            checkboxes.forEach((checkbox) => checkbox.addEventListener('change', updateSelection));
            selectAll?.addEventListener('change', () => {
                checkboxes.forEach((checkbox) => { checkbox.checked = selectAll.checked; });
                updateSelection();
            });

            form.addEventListener('submit', (event) => {
                const selected = checkboxes.filter((checkbox) => checkbox.checked).length;
                if (selected === 0 || !window.confirm('¿Eliminar ' + selected + ' pregunta(s)? Esta acción no se puede deshacer.')) {
                    event.preventDefault();
                }
            });

            updateSelection();
        })();
    </script>
@endsection
