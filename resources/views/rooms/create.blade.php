@extends('layouts.app')

@section('title', 'Crear sala | Learn Kumon')

@section('content')
<div class="workspace-page">
    <nav class="workspace-breadcrumb" aria-label="Ruta de navegación">
        <a href="{{ route('dashboard') }}">Panel</a><span>/</span><strong>Crear sala</strong>
    </nav>

    <header class="workspace-heading">
        <div class="workspace-heading-copy">
            <span class="eyebrow">NUEVA PARTIDA</span>
            <h1>Crear una sala</h1>
            <p>Elige el cuestionario, controla el acceso y define las reglas de esta partida.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('dashboard') }}">Volver al panel</a>
    </header>

    <form id="quiz-duplicate-form" method="POST" action="{{ route('quizzes.duplicate', ['quiz' => 'QUIZ_ID']) }}" hidden>
        @csrf
    </form>

    <div class="room-create-layout workspace-two-column">
        <form class="room-create-form" method="POST" action="{{ route('rooms.store') }}">
            @csrf

            <section class="workspace-panel room-create-card">
                <div class="workspace-panel-heading">
                    <div>
                        <span class="workspace-section-kicker">01 · CONTENIDO</span>
                        <h2>Selecciona el cuestionario</h2>
                        <p>Elige el banco de preguntas para esta partida.</p>
                    </div>
                    <span class="workspace-panel-icon">▤</span>
                </div>

                <div class="workspace-field">
                    <label for="quiz_id">Cuestionario publicado</label>
                    <select id="quiz_id" name="quiz_id" class="room-create-input" required>
                        @php
                            $defaultExamQuizId = request('mode') === 'exam'
                                ? optional($quizzes->firstWhere('purpose', 'exam'))->id
                                : null;
                            $selectedQuizId = old('quiz_id', request('quiz_id', $defaultExamQuizId));
                        @endphp
                        @forelse ($quizzes as $quiz)
                            <option value="{{ $quiz->id }}"
                                data-can-edit="{{ $quiz->can_edit ? '1' : '0' }}"
                                data-is-template="{{ $quiz->is_template ? '1' : '0' }}"
                                data-question-count="{{ $quiz->questions_count }}"
                                data-purpose="{{ $quiz->purpose }}"
                                data-force-exam="{{ $quiz->purpose === 'exam' ? '1' : '0' }}"
                                @selected((string) $selectedQuizId === (string) $quiz->id)>
                                {{ $quiz->title }} ({{ $quiz->questions_count }} preguntas)
                            </option>
                        @empty
                            <option value="">No hay cuestionarios publicados</option>
                        @endforelse
                    </select>
                    @error('quiz_id') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="room-quiz-actions">
                    <span id="quiz-edit-hint">Puedes revisar el contenido antes de crear la sala.</span>
                    <a id="quiz-edit-link" class="btn btn-secondary btn-sm" hidden
                        href="{{ route('quizzes.edit', ['quiz' => 'QUIZ_ID']) }}">✎ Seguir editando</a>
                    <button id="quiz-duplicate-button" class="btn btn-secondary btn-sm" type="submit"
                        form="quiz-duplicate-form" hidden>⧉ Crear copia para editar</button>
                </div>

                <div class="workspace-field">
                    <label for="room-title">Nombre de la sala</label>
                    <input id="room-title" class="room-create-input" name="title" maxlength="120"
                        value="{{ old('title', request('mode') === 'exam' ? 'Examen integral de 4 cursos' : 'Partida de ' . auth()->user()->name) }}"
                        placeholder="Ej. Evaluación de redes" required>
                    @error('title') <span class="field-error">{{ $message }}</span> @enderror
                </div>
            </section>

            <section class="workspace-panel room-create-card">
                <div class="workspace-panel-heading">
                    <div>
                        <span class="workspace-section-kicker">02 · ACCESO</span>
                        <h2>¿Quién puede participar?</h2>
                        <p>Decide cómo encontrarán y abrirán la sala.</p>
                    </div>
                    <span class="workspace-panel-icon">⌁</span>
                </div>

                <div class="room-access-options">
                    <label class="room-access-option">
                        <input type="radio" name="visibility" value="public" @checked(old('visibility', 'private') === 'public')>
                        <span class="room-access-icon room-access-public">🌎</span>
                        <span class="room-access-copy">
                            <strong>Pública</strong>
                            <small>Aparece en el catálogo de salas disponibles.</small>
                            <em>Visible para todos</em>
                        </span>
                        <span class="room-access-check"></span>
                    </label>
                    <label class="room-access-option">
                        <input type="radio" name="visibility" value="private" @checked(old('visibility', 'private') === 'private')>
                        <span class="room-access-icon room-access-private">🔒</span>
                        <span class="room-access-copy">
                            <strong>Privada</strong>
                            <small>Entran quienes reciban el enlace o código.</small>
                            <em>Por invitación</em>
                        </span>
                        <span class="room-access-check"></span>
                    </label>
                </div>
                @error('visibility') <span class="field-error">{{ $message }}</span> @enderror

                <div id="room-password-field" class="room-password-panel">
                    <div class="workspace-field">
                        <label for="room-password">Contraseña adicional <span>Opcional</span></label>
                        <input id="room-password" class="room-create-input" type="password" name="password"
                            minlength="4" maxlength="64" autocomplete="new-password"
                            placeholder="Define una contraseña para los invitados">
                        <small>Se solicitará después de abrir el enlace de invitación.</small>
                        @error('password') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                </div>
            </section>

            <section class="workspace-panel room-create-card">
                <div class="workspace-panel-heading">
                    <div>
                        <span class="workspace-section-kicker">03 · MODALIDAD</span>
                        <h2>¿Cómo se realizará?</h2>
                        <p>Elige entre una partida competitiva o un examen formal con calificación.</p>
                    </div>
                    <span class="workspace-panel-icon">🎓</span>
                </div>
                <div class="room-access-options">
                    <label class="room-access-option">
                        <input type="radio" name="mode" value="game" @checked(old('mode', request('mode', 'game')) === 'game')>
                        <span class="room-access-icon room-access-public">🎮</span>
                        <span class="room-access-copy">
                            <strong>Partida</strong>
                            <small>Competencia en vivo con puntos por rapidez y podio.</small>
                            <em>Modo Kahoot</em>
                        </span>
                        <span class="room-access-check"></span>
                    </label>
                    <label class="room-access-option">
                        <input type="radio" name="mode" value="exam" @checked(old('mode', request('mode')) === 'exam')>
                        <span class="room-access-icon room-access-private">📝</span>
                        <span class="room-access-copy">
                            <strong>Examen</strong>
                            <small>Ingreso obligatorio con cuenta, nota numérica y porcentaje.</small>
                            <em>Evaluación formal</em>
                        </span>
                        <span class="room-access-check"></span>
                    </label>
                </div>
                @error('mode') <span class="field-error">{{ $message }}</span> @enderror
                <div id="grade-max-field" class="workspace-field" hidden>
                    <label for="grade-max">Nota máxima del examen</label>
                    <input id="grade-max" class="room-create-input" type="number" name="grade_max" min="1" max="1000" step="0.01" value="{{ old('grade_max', 20) }}">
                    <small>La nota se calcula automáticamente según respuestas correctas sobre el total de preguntas.</small>
                    @error('grade_max') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div id="exam-attempt-limit-field" class="workspace-field" hidden>
                    <label for="exam-attempt-limit">Cantidad de intentos permitidos</label>
                    <select id="exam-attempt-limit" class="room-create-input" name="exam_attempt_limit" disabled>
                        @foreach ([1, 2, 3, 4, 5] as $attempts)
                            <option value="{{ $attempts }}" @selected(old('exam_attempt_limit', 1) == $attempts)>
                                {{ $attempts }} {{ $attempts === 1 ? 'intento' : 'intentos' }}
                            </option>
                        @endforeach
                    </select>
                    <small>El alumno podrá volver a rendir mientras el horario esté abierto. El sistema conservará automáticamente su nota más alta.</small>
                    @error('exam_attempt_limit') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div id="exam-invitations-field" class="workspace-field" hidden>
                    <label for="exam-allowed-emails">Correos autorizados para rendir</label>
                    <textarea id="exam-allowed-emails" class="room-create-input" name="allowed_emails" rows="5"
                        maxlength="20000" placeholder="alumno1@correo.com&#10;alumno2@correo.com&#10;alumno3@correo.com">{{ old('allowed_emails') }}</textarea>
                    <small>Escribe un correo por línea o sepáralos con coma o punto y coma. Solo podrán ingresar quienes inicien sesión con uno de estos correos.</small>
                    <small>Déjalo vacío para que cualquier usuario con cuenta y enlace pueda acceder. Si configuraste contraseña para la sala, también deberán ingresarla. Puedes autorizar hasta 200 correos.</small>
                    @error('allowed_emails') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div id="exam-schedule-fields" class="workspace-panel" hidden style="margin-top:18px">
                    <div class="workspace-section-kicker">HORARIO DE DISPONIBILIDAD</div>
                    <h3>¿Cuándo podrán rendir el examen?</h3>
                    <p class="helper-text">Los alumnos podrán iniciar sesión y comenzar su intento dentro de este horario. Cada uno avanza a su propio ritmo; al llegar la hora de cierre, el examen se cierra automáticamente.</p>
                    <div class="two-col-fields">
                        <label for="exam-opens-at">Disponible desde
                            <input id="exam-opens-at" class="room-create-input" type="datetime-local" name="exam_opens_at"
                                value="{{ old('exam_opens_at', now('America/Lima')->format('Y-m-d\\TH:i')) }}">
                            @error('exam_opens_at') <span class="field-error">{{ $message }}</span> @enderror
                        </label>
                        <label for="exam-closes-at">Disponible hasta
                            <input id="exam-closes-at" class="room-create-input" type="datetime-local" name="exam_closes_at"
                                value="{{ old('exam_closes_at', now('America/Lima')->setTime(17, 0)->format('Y-m-d\\TH:i')) }}">
                            @error('exam_closes_at') <span class="field-error">{{ $message }}</span> @enderror
                        </label>
                    </div>
                    <p class="helper-text">Zona horaria: Lima, Perú. Los intentos que no se hayan entregado se cerrarán cuando termine el plazo.</p>
                </div>
            </section>

            <section class="workspace-panel room-create-card">
                <div class="workspace-panel-heading">
                    <div>
                        <span class="workspace-section-kicker">04 · REGLAS</span>
                        <h2>Participantes y evaluación</h2>
                        <p>Ajusta el aforo y los controles especiales de la partida.</p>
                    </div>
                    <span class="workspace-panel-icon">⚑</span>
                </div>

                <div class="workspace-field room-create-field">
                    <label for="max_players">Máximo de participantes</label>
                    <select id="max_players" class="room-create-input" name="max_players">
                        @foreach ([10, 20, 30, 50, 100, 150, 200] as $number)
                            <option value="{{ $number }}" @selected(old('max_players', 50) == $number)>{{ $number }} participantes</option>
                        @endforeach
                    </select>
                    @error('max_players') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="room-exam-settings">
                    <label class="room-exam-setting">
                        <span class="room-exam-icon">⌨</span>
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
                        <input id="require-fullscreen" type="checkbox" name="require_fullscreen" value="1" @checked(old('require_fullscreen'))>
                    </label>
                </div>

                <div id="fullscreen-limit-field" class="room-password-panel">
                    <div class="workspace-field">
                        <label for="fullscreen-exit-limit">Límite de salidas antes de anular el intento</label>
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
                </div>

                <div class="room-browser-note">
                    <span>ⓘ</span>
                    <p>El navegador no permite bloquear atajos reservados por Windows, como Alt+Tab o Escape. Learn Kumon registra los cambios de pantalla completa que puede detectar.</p>
                </div>
            </section>

            <div class="room-create-submit workspace-form-submit">
                <a class="btn btn-secondary" href="{{ route('dashboard') }}">Cancelar</a>
                <button class="btn btn-primary btn-lg" type="submit">Crear sala <span>→</span></button>
            </div>
        </form>

        <aside class="room-create-aside">
            <div class="workspace-panel room-create-summary">
                <span class="workspace-section-kicker">RESUMEN DE LA PARTIDA</span>
                <div class="room-summary-icon">🎮</div>
                <h2>Todo listo para jugar</h2>
                <p>Este resumen se actualiza mientras cambias la configuración.</p>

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
                    <span>Capacidad</span>
                    <strong id="summary-player-count">50 participantes</strong>
                </div>
                <div class="room-summary-line">
                    <span>Modo de control</span>
                    <strong id="summary-exam-mode">Estándar</strong>
                </div>
                <div class="room-summary-tip">
                    <strong>Al crear la sala</strong>
                    <span>Recibirás un código y un enlace para compartir con los participantes.</span>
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
                return quizSelect ? quizSelect.options[quizSelect.selectedIndex] || null : null;
            }

            function updateQuizActions() {
                const option = selectedQuiz();
                if (!option || !option.value) {
                    editLink.hidden = true;
                    duplicateButton.hidden = true;
                    document.getElementById('summary-quiz-title').textContent = 'Sin cuestionario';
                    document.getElementById('summary-question-count').textContent = '0';
                    return;
                }

                const id = option.value;
                const canEdit = option.dataset.canEdit === '1';
                const forceExam = option.dataset.forceExam === '1';
                const modeInput = document.querySelector('input[name="mode"][value="' + (forceExam ? 'exam' : 'game') + '"]');
                if (modeInput && !modeInput.checked) {
                    modeInput.checked = true;
                    modeInput.dispatchEvent(new Event('change', { bubbles: true }));
                }
                if (forceExam) {
                    document.getElementById('grade-max').value = '20';
                }
                const isTemplate = option.dataset.isTemplate === '1';

                editLink.href = editUrlTemplate.replace('QUIZ_ID', id);
                duplicateForm.action = duplicateUrlTemplate.replace('QUIZ_ID', id);
                editLink.hidden = !canEdit;
                duplicateButton.hidden = canEdit || !isTemplate;
                editHint.textContent = canEdit
                    ? 'Este cuestionario es tuyo. Puedes seguir editándolo aunque esté publicado.'
                    : (isTemplate ? 'Esta plantilla está protegida. Crea una copia para personalizarla.' : 'Puedes seleccionar otro cuestionario de tu biblioteca.');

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

            quizSelect?.addEventListener('change', updateQuizActions);
            visibilityInputs.forEach(input => input.addEventListener('change', updateVisibility));
            fullscreenToggle.addEventListener('change', updateFullscreen);
            document.querySelector('input[name="lock_keyboard"]').addEventListener('change', updateFullscreen);
            document.getElementById('max_players').addEventListener('change', event => {
                document.getElementById('summary-player-count').textContent = event.target.value + ' participantes';
            });

            updateQuizActions();
            updateVisibility();
            updateFullscreen();
            document.getElementById('summary-player-count').textContent =
                document.getElementById('max_players').value + ' participantes';
        })();
    </script>
<script>
(() => {
    const gradeField = document.getElementById('grade-max-field');
    const scheduleField = document.getElementById('exam-schedule-fields');
    const attemptLimitField = document.getElementById('exam-attempt-limit-field');
    const attemptLimitSelect = document.getElementById('exam-attempt-limit');
    const invitationsField = document.getElementById('exam-invitations-field');
    const invitationsInput = document.getElementById('exam-allowed-emails');
    const modes = document.querySelectorAll('input[name="mode"]');
    const sync = () => {
        const isExam = document.querySelector('input[name="mode"]:checked')?.value === 'exam';
        gradeField.hidden = !isExam;
        scheduleField.hidden = !isExam;
        attemptLimitField.hidden = !isExam;
        invitationsField.hidden = !isExam;
        attemptLimitSelect.disabled = !isExam;
        invitationsInput.disabled = !isExam;
        scheduleField.querySelectorAll('input').forEach(input => {
            input.disabled = !isExam;
            input.required = isExam;
        });
    };
    modes.forEach(input => input.addEventListener('change', sync));
    sync();
})();
</script>

@endsection
