@extends('layouts.app')

@section('title', 'Crear sala | PlayLab')

@section('content')
    <div class="room-create-header">
        <div>
            <span class="eyebrow">NUEVA PARTIDA</span>
            <h1>Configura tu sala</h1>
            <p>Selecciona el cuestionario, define el acceso y ajusta las reglas del juego.</p>
        </div>
        <a class="btn btn-ghost" href="{{ route('dashboard') }}">← Volver al panel</a>
    </div>

    <form id="quiz-duplicate-form" method="POST"
        action="{{ route('quizzes.duplicate', ['quiz' => 'QUIZ_ID']) }}" hidden>
        @csrf
    </form>

    <div class="room-create-layout">
        <form class="room-create-form" method="POST" action="{{ route('rooms.store') }}">
            @csrf

            <section class="room-create-card">
                <div class="room-create-card-heading">
                    <span class="room-create-step">01</span>
                    <div>
                        <h2>Contenido</h2>
                        <p>Elige qué cuestionario usarás en esta partida.</p>
                    </div>
                </div>

                <label class="room-create-label" for="quiz_id">Cuestionario publicado</label>
                <select id="quiz_id" name="quiz_id" class="room-create-input" required>
                    @foreach ($quizzes as $quiz)
                        <option value="{{ $quiz->id }}"
                            data-can-edit="{{ $quiz->can_edit ? '1' : '0' }}"
                            data-is-template="{{ $quiz->is_template ? '1' : '0' }}"
                            data-question-count="{{ $quiz->questions_count }}"
                            @selected((string) old('quiz_id', request('quiz_id')) === (string) $quiz->id)>
                            {{ $quiz->title }} ({{ $quiz->questions_count }} preguntas)
                        </option>
                    @endforeach
                </select>
                @error('quiz_id') <span class="field-error">{{ $message }}</span> @enderror

                <div class="room-quiz-actions">
                    <span id="quiz-edit-hint">Puedes revisar el contenido antes de crear la sala.</span>
                    <a id="quiz-edit-link" class="btn btn-outline btn-sm" hidden
                        href="{{ route('quizzes.edit', ['quiz' => 'QUIZ_ID']) }}">✏️ Seguir editando</a>
                    <button id="quiz-duplicate-button" class="btn btn-outline btn-sm" type="submit"
                        form="quiz-duplicate-form" hidden>⧉ Crear copia para editar</button>
                </div>

                <label class="room-create-label" for="room-title">Nombre de la sala</label>
                <input id="room-title" class="room-create-input" name="title" maxlength="120"
                    value="{{ old('title', 'Partida de ' . auth()->user()->name) }}"
                    placeholder="Ej. Evaluación de redes" required>
                @error('title') <span class="field-error">{{ $message }}</span> @enderror
            </section>

            <section class="room-create-card">
                <div class="room-create-card-heading">
                    <span class="room-create-step">02</span>
                    <div>
                        <h2>Acceso a la sala</h2>
                        <p>Decide quién podrá encontrar y abrir la partida.</p>
                    </div>
                </div>

                <div class="room-access-options">
                    <label class="room-access-option">
                        <input type="radio" name="visibility" value="public"
                            @checked(old('visibility', 'private') === 'public')>
                        <span class="room-access-icon room-access-public">🌎</span>
                        <span class="room-access-copy">
                            <strong>Pública</strong>
                            <small>Se mostrará en el catálogo de salas disponibles.</small>
                            <em>Visible para todos</em>
                        </span>
                        <span class="room-access-check"></span>
                    </label>

                    <label class="room-access-option">
                        <input type="radio" name="visibility" value="private"
                            @checked(old('visibility', 'private') === 'private')>
                        <span class="room-access-icon room-access-private">🔒</span>
                        <span class="room-access-copy">
                            <strong>Privada</strong>
                            <small>Solo ingresan quienes reciban el enlace o código.</small>
                            <em>Por invitación</em>
                        </span>
                        <span class="room-access-check"></span>
                    </label>
                </div>
                @error('visibility') <span class="field-error">{{ $message }}</span> @enderror

                <div id="room-password-field" class="room-password-panel">
                    <label class="room-create-label" for="room-password">Contraseña adicional <span>(opcional)</span></label>
                    <input id="room-password" class="room-create-input" type="password" name="password"
                        minlength="4" maxlength="64" autocomplete="new-password"
                        placeholder="Define una contraseña de acceso">
                    <small>Los invitados deberán introducirla después de abrir el enlace.</small>
                    @error('password') <span class="field-error">{{ $message }}</span> @enderror
                </div>
            </section>

            <section class="room-create-card">
                <div class="room-create-card-heading">
                    <span class="room-create-step">03</span>
                    <div>
                        <h2>Participantes y evaluación</h2>
                        <p>Configura el aforo y las reglas para responder.</p>
                    </div>
                </div>

                <div class="room-create-field">
                    <label class="room-create-label" for="max_players">Máximo de participantes</label>
                    <select id="max_players" class="room-create-input" name="max_players">
                        @foreach ([10, 20, 30, 50, 100, 150, 200] as $number)
                            <option value="{{ $number }}" @selected(old('max_players', 50) == $number)>
                                {{ $number }} participantes
                            </option>
                        @endforeach
                    </select>
                    @error('max_players') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="room-exam-settings">
                    <label class="room-exam-setting">
                        <span class="room-exam-icon">⌨️</span>
                        <span class="room-exam-copy">
                            <strong>Bloquear teclado</strong>
                            <small>Ignora las teclas dentro de la pantalla del juego. Se responde con mouse o pantalla táctil.</small>
                        </span>
                        <input type="checkbox" name="lock_keyboard" value="1" @checked(old('lock_keyboard'))>
                    </label>

                    <label class="room-exam-setting">
                        <span class="room-exam-icon">⛶</span>
                        <span class="room-exam-copy">
                            <strong>Exigir pantalla completa</strong>
                            <small>Registra las salidas de pantalla completa durante la evaluación.</small>
                        </span>
                        <input id="require-fullscreen" type="checkbox" name="require_fullscreen" value="1"
                            @checked(old('require_fullscreen'))>
                    </label>
                </div>

                <div id="fullscreen-limit-field" class="room-password-panel">
                    <label class="room-create-label" for="fullscreen-exit-limit">Límite de salidas antes de anular el intento</label>
                    <select id="fullscreen-exit-limit" class="room-create-input" name="fullscreen_exit_limit">
                        @foreach ([1, 2, 3, 5] as $limit)
                            <option value="{{ $limit }}" @selected(old('fullscreen_exit_limit', 3) == $limit)>
                                {{ $limit }} {{ $limit === 1 ? 'salida' : 'salidas' }}
                            </option>
                        @endforeach
                    </select>
                    <small>Al alcanzar el límite, el intento se anula y el participante queda fuera del ranking.</small>
                    @error('fullscreen_exit_limit') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="room-browser-note">
                    <span>ⓘ</span>
                    <p>El navegador no permite bloquear atajos reservados por Windows, como Alt+Tab o Escape. PlayLab registra los cambios de pantalla completa que el navegador puede detectar.</p>
                </div>
            </section>

            <div class="room-create-submit">
                <a class="btn btn-ghost" href="{{ route('dashboard') }}">Cancelar</a>
                <button class="btn btn-primary btn-lg" type="submit">Crear sala <span>→</span></button>
            </div>
        </form>

        <aside class="room-create-aside">
            <div class="room-create-summary">
                <span class="eyebrow">RESUMEN</span>
                <div class="room-summary-icon">🎮</div>
                <h2>Tu próxima partida</h2>
                <p>Revisa el contenido y las reglas antes de crear la sala.</p>

                <div class="room-summary-line">
                    <span>Cuestionario</span>
                    <strong id="summary-quiz-title">{{ optional($quizzes->firstWhere('id', old('quiz_id', request('quiz_id'))))->title ?? optional($quizzes->first())->title ?? 'Sin cuestionario' }}</strong>
                </div>
                <div class="room-summary-line">
                    <span>Preguntas</span>
                    <strong id="summary-question-count">{{ optional($quizzes->firstWhere('id', old('quiz_id', request('quiz_id'))))->questions_count ?? optional($quizzes->first())->questions_count ?? 0 }}</strong>
                </div>
                <div class="room-summary-line">
                    <span>Visibilidad</span>
                    <strong id="summary-visibility">Privada</strong>
                </div>
                <div class="room-summary-line">
                    <span>Modo evaluación</span>
                    <strong id="summary-exam-mode">Estándar</strong>
                </div>

                <div class="room-summary-tip">
                    <strong>Después de crearla</strong>
                    <span>Obtendrás un enlace directo y un código para invitar a tus participantes.</span>
                </div>
            </div>
        </aside>
    </div>

    <script>
        (() => {
            const quizSelect = document.getElementById('quiz_id');
            const editLink = document.getElementById('quiz-edit-link');
            const duplicateButton = document.getElementById('quiz-duplicate-button');
            const duplicateForm = document.getElementById('quiz-duplicate-form');
            const editHint = document.getElementById('quiz-edit-hint');
            const visibilityInputs = document.querySelectorAll('input[name="visibility"]');
            const passwordPanel = document.getElementById('room-password-field');
            const fullscreenToggle = document.getElementById('require-fullscreen');
            const fullscreenPanel = document.getElementById('fullscreen-limit-field');

            const editUrlTemplate = @json(route('quizzes.edit', ['quiz' => 'QUIZ_ID']));
            const duplicateUrlTemplate = @json(route('quizzes.duplicate', ['quiz' => 'QUIZ_ID']));

            function selectedQuiz() {
                return quizSelect.options[quizSelect.selectedIndex] || null;
            }

            function updateQuizActions() {
                const option = selectedQuiz();
                if (!option) return;

                const id = option.value;
                const canEdit = option.dataset.canEdit === '1';
                const isTemplate = option.dataset.isTemplate === '1';

                editLink.href = editUrlTemplate.replace('QUIZ_ID', id);
                duplicateForm.action = duplicateUrlTemplate.replace('QUIZ_ID', id);
                editLink.hidden = !canEdit;
                duplicateButton.hidden = canEdit || !isTemplate;

                editHint.textContent = canEdit
                    ? 'Este cuestionario es tuyo. Puedes seguir editándolo aunque esté publicado.'
                    : (isTemplate
                        ? 'Esta plantilla está protegida. Crea una copia para personalizarla.'
                        : 'Puedes seleccionar otro cuestionario de tu biblioteca.');
                document.getElementById('summary-quiz-title').textContent = option.textContent.trim().replace(/\s+\(\d+ preguntas\)$/, '');
                document.getElementById('summary-question-count').textContent = option.dataset.questionCount || '0';
            }

            function updateVisibility() {
                const selected = document.querySelector('input[name="visibility"]:checked')?.value || 'private';
                passwordPanel.hidden = selected !== 'private';
                document.getElementById('summary-visibility').textContent = selected === 'public' ? 'Pública' : 'Privada';
            }

            function updateFullscreen() {
                fullscreenPanel.hidden = !fullscreenToggle.checked;
                const keyboard = document.querySelector('input[name="lock_keyboard"]').checked;
                document.getElementById('summary-exam-mode').textContent =
                    fullscreenToggle.checked && keyboard ? 'Completo' :
                    (fullscreenToggle.checked ? 'Pantalla completa' :
                    (keyboard ? 'Teclado bloqueado' : 'Estándar'));
            }

            quizSelect.addEventListener('change', updateQuizActions);
            visibilityInputs.forEach(input => input.addEventListener('change', updateVisibility));
            fullscreenToggle.addEventListener('change', updateFullscreen);
            document.querySelector('input[name="lock_keyboard"]').addEventListener('change', updateFullscreen);

            updateQuizActions();
            updateVisibility();
            updateFullscreen();
        })();
    </script>
@endsection
