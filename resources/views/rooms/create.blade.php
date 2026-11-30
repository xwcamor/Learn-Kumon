@extends('layouts.app')

@section('title', 'Crear sala | PlayLab')

@section('content')
    <div class="room-builder-heading">
        <div>
            <span class="eyebrow">CONFIGURACIÓN DE PARTIDA</span>
            <h1>Prepara tu sala</h1>
            <p>Define quién puede entrar y las reglas de participación antes de comenzar.</p>
        </div>
        <a class="btn btn-ghost" href="{{ route('dashboard') }}">← Volver al panel</a>
    </div>

    <form class="room-builder" method="POST" action="{{ route('rooms.store') }}">
        @csrf

        <div class="room-builder-main">
            <section class="room-config-card">
                <div class="room-section-heading">
                    <span class="room-section-number">01</span>
                    <div>
                        <h2>Contenido de la partida</h2>
                        <p>Elige qué cuestionario vas a utilizar.</p>
                    </div>
                </div>

                <label class="field-label" for="quiz_id">Cuestionario</label>
                <select id="quiz_id" name="quiz_id" required>
                    @foreach ($quizzes as $quiz)
                        <option value="{{ $quiz->id }}" @selected((string) old('quiz_id', request('quiz_id')) === (string) $quiz->id)>
                            {{ $quiz->title }} · {{ $quiz->questions_count }} preguntas
                        </option>
                    @endforeach
                </select>
                @error('quiz_id') <span class="field-error">{{ $message }}</span> @enderror

                <label class="field-label" for="room-title">Nombre de la sala</label>
                <input id="room-title" name="title" maxlength="120"
                    value="{{ old('title', 'Partida de ' . auth()->user()->name) }}"
                    placeholder="Ej. Evaluación de redes" required>
                @error('title') <span class="field-error">{{ $message }}</span> @enderror
            </section>

            <section class="room-config-card">
                <div class="room-section-heading">
                    <span class="room-section-number">02</span>
                    <div>
                        <h2>¿Cómo podrán ingresar?</h2>
                        <p>Selecciona la visibilidad de tu sala.</p>
                    </div>
                </div>

                <div class="visibility-options">
                    <label class="visibility-card">
                        <input type="radio" name="visibility" value="public" @checked(old('visibility', 'private') === 'public')>
                        <span class="visibility-card-icon public-icon">🌎</span>
                        <span class="visibility-card-copy">
                            <strong>Pública</strong>
                            <small>Aparecerá en el listado de salas para que cualquiera pueda encontrarla.</small>
                            <em>Visible en salas públicas</em>
                        </span>
                        <span class="visibility-radio"></span>
                    </label>

                    <label class="visibility-card">
                        <input type="radio" name="visibility" value="private" @checked(old('visibility', 'private') === 'private')>
                        <span class="visibility-card-icon private-icon">🔒</span>
                        <span class="visibility-card-copy">
                            <strong>Privada</strong>
                            <small>Solo podrán ingresar quienes tengan el enlace o código de la sala.</small>
                            <em>Acceso por invitación</em>
                        </span>
                        <span class="visibility-radio"></span>
                    </label>
                </div>
                @error('visibility') <span class="field-error">{{ $message }}</span> @enderror

                <div class="private-password-field" id="room-password-field">
                    <label class="field-label" for="room-password">Contraseña adicional <span>(opcional)</span></label>
                    <input id="room-password" type="password" name="password" minlength="4" maxlength="64"
                        autocomplete="new-password" placeholder="Mínimo 4 caracteres">
                    <small>El enlace llevará a la sala; si activas contraseña, también deberán ingresarla.</small>
                    @error('password') <span class="field-error">{{ $message }}</span> @enderror
                </div>
            </section>

            <section class="room-config-card">
                <div class="room-section-heading">
                    <span class="room-section-number">03</span>
                    <div>
                        <h2>Control de participantes</h2>
                        <p>Establece el aforo máximo de tu sala.</p>
                    </div>
                </div>

                <label class="field-label" for="max_players">Límite de participantes</label>
                <select id="max_players" name="max_players">
                    @foreach ([10, 20, 30, 50, 100, 150, 200] as $number)
                        <option value="{{ $number }}" @selected(old('max_players', 50) == $number)>{{ $number }} participantes</option>
                    @endforeach
                </select>
                @error('max_players') <span class="field-error">{{ $message }}</span> @enderror
            </section>

            <section class="room-config-card room-security-card">
                <div class="room-section-heading">
                    <span class="room-section-number">04</span>
                    <div>
                        <h2>Modo evaluación</h2>
                        <p>Controles adicionales para reducir distracciones durante la partida.</p>
                    </div>
                </div>

                <label class="room-setting-row">
                    <span class="room-setting-icon">⌨️</span>
                    <span class="room-setting-copy">
                        <strong>Bloquear el teclado</strong>
                        <small>Ignora las pulsaciones dentro de la página del juego. Los participantes deberán responder con el mouse o la pantalla táctil.</small>
                    </span>
                    <input type="checkbox" name="lock_keyboard" value="1" @checked(old('lock_keyboard'))>
                </label>

                <label class="room-setting-row">
                    <span class="room-setting-icon">⛶</span>
                    <span class="room-setting-copy">
                        <strong>Exigir pantalla completa</strong>
                        <small>El participante deberá activar pantalla completa para jugar. Cada salida se registra en la sala.</small>
                    </span>
                    <input id="require-fullscreen" type="checkbox" name="require_fullscreen" value="1" @checked(old('require_fullscreen'))>
                </label>

                <div class="fullscreen-limit-field" id="fullscreen-limit-field">
                    <label class="field-label" for="fullscreen-exit-limit">Salidas permitidas antes de anular el intento</label>
                    <select id="fullscreen-exit-limit" name="fullscreen_exit_limit">
                        @foreach ([1, 2, 3, 5] as $limit)
                            <option value="{{ $limit }}" @selected(old('fullscreen_exit_limit', 3) == $limit)>{{ $limit }} {{ $limit === 1 ? 'salida' : 'salidas' }}</option>
                        @endforeach
                    </select>
                    <small>Al alcanzar el límite, el intento del participante se anula y deja de aparecer en el ranking.</small>
                    @error('fullscreen_exit_limit') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="notice notice-info room-security-note">
                    <strong>Importante:</strong> el navegador permite bloquear las teclas dentro de la página, pero no puede impedir atajos del sistema operativo, como Alt+Tab, ni garantizar que Escape no cierre la pantalla completa. Esas salidas se contabilizan cuando el navegador notifica el cambio.
                </div>
            </section>

            <div class="room-builder-actions">
                <a class="btn btn-ghost" href="{{ route('dashboard') }}">Cancelar</a>
                <button class="btn btn-primary btn-lg" type="submit">Crear sala y obtener enlace <span>→</span></button>
            </div>
        </div>

        <aside class="room-builder-aside">
            <div class="room-preview-card">
                <span class="eyebrow">VISTA PREVIA</span>
                <div class="room-preview-art">🎮</div>
                <h3>Tu sala está casi lista</h3>
                <p>Al crearla recibirás un código y un enlace directo para compartir con tus participantes.</p>
                <div class="room-preview-feature"><span>🔗</span><span><strong>Enlace directo</strong><small>Acceso desde celular o computadora</small></span></div>
                <div class="room-preview-feature"><span>🧩</span><span><strong>Ingreso sencillo</strong><small>Nombre y avatar para participar</small></span></div>
                <div class="room-preview-feature"><span>🏆</span><span><strong>Ranking en vivo</strong><small>Resultados sincronizados con la sala</small></span></div>
            </div>
        </aside>
    </form>

    <script>
        (() => {
            const visibilityInputs = document.querySelectorAll('input[name="visibility"]');
            const passwordField = document.getElementById('room-password-field');
            const fullscreenToggle = document.getElementById('require-fullscreen');
            const limitField = document.getElementById('fullscreen-limit-field');

            function updateVisibility() {
                const selected = document.querySelector('input[name="visibility"]:checked')?.value;
                passwordField.hidden = selected !== 'private';
            }

            function updateFullscreen() {
                limitField.hidden = !fullscreenToggle.checked;
            }

            visibilityInputs.forEach(input => input.addEventListener('change', updateVisibility));
            fullscreenToggle.addEventListener('change', updateFullscreen);
            updateVisibility();
            updateFullscreen();
        })();
    </script>
@endsection
