@extends('layouts.app')

@section('title', 'Manual de uso | Learn Fun')

@section('content')
<div class="help-page">
    <nav class="workspace-breadcrumb" aria-label="Ruta de navegación">
        <a href="{{ route('home') }}">Inicio</a><span>/</span><strong>Manual y ayuda</strong>
    </nav>

    <header class="help-hero">
        <div class="help-hero-icon">?</div>
        <span class="eyebrow">CENTRO DE AYUDA</span>
        <h1>Bienvenido a Learn Fun</h1>
        <p>Una guía práctica para crear cuestionarios, preparar partidas, invitar participantes y revisar los resultados.</p>
        <div class="help-hero-actions">
            @auth
                <a class="btn btn-primary" href="{{ route('quizzes.create') }}">Crear cuestionario</a>
                <a class="btn btn-outline" href="{{ route('dashboard') }}">Ir al panel</a>
            @else
                <a class="btn btn-primary" href="{{ route('register') }}">Crear una cuenta</a>
                <a class="btn btn-outline" href="{{ route('login') }}">Ingresar</a>
            @endauth
        </div>
    </header>

    <div class="help-layout">
        <aside class="help-index">
            <strong>En esta guía</strong>
            <a href="#flujo">Proceso completo</a>
            <a href="#cuestionarios">1. Cuestionarios</a>
            <a href="#preguntas">2. Preguntas</a>
            <a href="#multimedia">Multimedia</a>
            <a href="#ia">3. Importación con IA</a>
            <a href="#salas">4. Crear una sala</a>
            <a href="#anfitrion">5. Dirigir la partida</a>
            <a href="#participante">6. Participar</a>
            <a href="#puntuacion">Puntuación y ranking</a>
            <a href="#evaluacion">Modo evaluación</a>
            <a href="#examenes">Exámenes formales</a>
            <a href="#solucion">Solución de problemas</a>
        </aside>

        <div class="help-content">
            <section class="help-card" id="flujo">
                <span class="help-step">EL PROCESO COMPLETO</span>
                <h2>De la idea a la partida en vivo</h2>
                <div class="help-flow">
                    <article><b>01</b><span>📝</span><strong>Cuestionario</strong><small>Crea un banco de preguntas.</small></article>
                    <i>→</i>
                    <article><b>02</b><span>🎯</span><strong>Preguntas</strong><small>Define respuestas y tiempos.</small></article>
                    <i>→</i>
                    <article><b>03</b><span>🚀</span><strong>Sala</strong><small>Configura acceso y reglas.</small></article>
                    <i>→</i>
                    <article><b>04</b><span>🏆</span><strong>Resultados</strong><small>Compite y revisa estadísticas.</small></article>
                </div>
            </section>

            <section class="help-card" id="cuestionarios">
                <span class="help-step">01 · PREPARAR CONTENIDO</span>
                <h2>Crear y organizar un cuestionario</h2>
                <ol>
                    <li>Ingresa al panel y abre <strong>Cuestionarios</strong>.</li>
                    <li>Selecciona <strong>Crear cuestionario</strong>, escribe el nombre y una descripción.</li>
                    <li>Configura el tiempo predeterminado por pregunta y decide si deseas mezclar preguntas o alternativas.</li>
                    <li>Guarda el cuestionario y abre su editor para agregar preguntas.</li>
                    <li>Publica el cuestionario cuando esté revisado. Podrás seguir editando tus propios cuestionarios publicados; evita modificarlos mientras haya una sala activa que los esté usando.</li>
                </ol>
                <p class="help-note">Las plantillas compartidas se pueden duplicar para personalizarlas sin alterar el cuestionario original.</p>
            </section>

            <section class="help-card" id="preguntas">
                <span class="help-step">02 · DISEÑAR LA EVALUACIÓN</span>
                <h2>Agregar preguntas</h2>
                <p>Cada pregunta puede tener entre dos y seis alternativas. Escribe el enunciado, selecciona el tipo y marca la respuesta correcta.</p>
                <div class="help-type-grid">
                    <article><span>🔘</span><strong>Una respuesta</strong><small>El participante marca una alternativa.</small></article>
                    <article><span>☑️</span><strong>Varias respuestas</strong><small>Debe seleccionar todas las alternativas correctas.</small></article>
                    <article><span>✓ / ✕</span><strong>Verdadero / Falso</strong><small>Dos alternativas y una respuesta correcta.</small></article>
                </div>
                <p>También puedes asignar un tiempo individual, dejar que use el tiempo general del cuestionario y agregar una explicación que aparecerá al revelar la respuesta.</p>
            </section>

            <section class="help-card" id="multimedia">
                <span class="help-step">CONTENIDO MULTIMEDIA</span>
                <h2>Imágenes, audio y videos de YouTube</h2>
                <ul>
                    <li><strong>Imagen:</strong> agrega JPG, PNG o WebP al enunciado de la pregunta.</li>
                    <li><strong>Audio:</strong> adjunta MP3, WAV, OGG, M4A o AAC para que el participante lo reproduzca.</li>
                    <li><strong>YouTube:</strong> pega el enlace del video y define el segundo de inicio y, opcionalmente, el segundo de finalización.</li>
                    <li><strong>Fondo:</strong> personaliza el cuestionario con una imagen de fondo desde su configuración.</li>
                </ul>
                <p class="help-note">Los videos se reproducen dentro de Learn Fun mediante el reproductor oficial de YouTube. La disponibilidad depende de que el propietario permita la inserción del video.</p>
            </section>

            <section class="help-card" id="ia">
                <span class="help-step">03 · AHORRAR TIEMPO</span>
                <h2>Crear preguntas con ayuda de IA</h2>
                <ol>
                    <li>En el editor del cuestionario abre <strong>Crear preguntas con IA</strong>.</li>
                    <li>Indica tema, subtemas, cantidad, dificultad y tipo de pregunta.</li>
                    <li>Copia el prompt generado y pégalo en ChatGPT, Gemini, Claude u otra IA.</li>
                    <li>Copia el JSON que genere la IA y pégalo en Learn Fun.</li>
                    <li>Importa el contenido, revisa las preguntas y corrige lo necesario antes de publicar.</li>
                </ol>
                <p class="help-note">La importación actual admite lotes de 1 a 50 preguntas. No requiere configurar una clave API dentro de Learn Fun.</p>
            </section>

            <section class="help-card" id="salas">
                <span class="help-step">04 · PREPARAR LA PARTIDA</span>
                <h2>Crear una sala e invitar participantes</h2>
                <ol>
                    <li>Abre <strong>Crear sala</strong> y selecciona un cuestionario publicado que contenga preguntas.</li>
                    <li>Escribe el nombre de la sala.</li>
                    <li>Elige si será pública o privada. Una sala privada puede tener contraseña adicional.</li>
                    <li>Define el máximo de participantes y, si corresponde, activa los controles de evaluación.</li>
                    <li>Crea la sala y comparte el código de seis caracteres o el enlace de invitación.</li>
                </ol>
                <p class="help-note">Learn Fun no permite iniciar una partida si todavía no ingresó ningún participante.</p>
            </section>

            <section class="help-card" id="anfitrion">
                <span class="help-step">05 · DURANTE LA PARTIDA</span>
                <h2>Funciones del anfitrión</h2>
                <ul>
                    <li><strong>Sala de espera:</strong> revisa quién ingresó y espera a los participantes.</li>
                    <li><strong>Iniciar:</strong> comienza la primera pregunta cuando haya al menos un participante.</li>
                    <li><strong>Revelar respuesta:</strong> cierra la recepción de respuestas y muestra la alternativa correcta, las explicaciones y el resumen.</li>
                    <li><strong>Siguiente pregunta:</strong> avanza el cuestionario hasta finalizarlo.</li>
                    <li><strong>Finalizar:</strong> permite cerrar la partida desde el control del anfitrión.</li>
                </ul>
                <p>El anfitrión puede seguir la clasificación y revisar las respuestas registradas en cada pregunta.</p>
            </section>

            <section class="help-card" id="participante">
                <span class="help-step">06 · PARA QUIEN JUEGA</span>
                <h2>Cómo participar</h2>
                <ol>
                    <li>Abre el enlace que te compartieron o ingresa el código de sala desde la página de inicio.</li>
                    <li>Escribe tu nombre, selecciona un avatar y, si la sala lo requiere, ingresa la contraseña.</li>
                    <li>Espera en la sala hasta que el anfitrión inicie la partida.</li>
                    <li>Lee cada pregunta y marca la alternativa o alternativas antes de que termine el tiempo.</li>
                    <li>Revisa el resultado, los puntos obtenidos y la clasificación final.</li>
                </ol>
                <p class="help-note">Si la respuesta se está registrando, no cierres ni recargues la página. Learn Fun recupera el resultado guardado cuando vuelve la conexión.</p>
            </section>

            <section class="help-card" id="puntuacion">
                <span class="help-step">PUNTUACIÓN</span>
                <h2>¿Cómo se calculan los puntos?</h2>
                <p>El servidor valida cada respuesta. Una respuesta correcta recibe puntos según el tiempo transcurrido; una respuesta incorrecta o no enviada recibe cero.</p>
                <div class="help-score-example">
                    <div><strong>Hasta 1.000</strong><span>puntos por acierto, si la pregunta tiene ese valor configurado.</span></div>
                    <div><strong>50 % mínimo</strong><span>para una respuesta correcta dentro del plazo.</span></div>
                    <div><strong>Más rapidez</strong><span>significa más puntos. Una respuesta correcta en menos de medio segundo recibe el máximo.</span></div>
                </div>
                <p>En el ranking, el sistema ordena por puntaje total; si hay empate, considera más respuestas correctas y luego menor tiempo acumulado en respuestas correctas.</p>
            </section>

            <section class="help-card" id="evaluacion">
                <span class="help-step">CONTROLES DE EVALUACIÓN</span>
                <h2>Teclado y pantalla completa</h2>
                <p>Al crear una sala puedes activar el bloqueo de teclado dentro de la página y exigir pantalla completa. También puedes configurar cuántas salidas se permiten antes de anular un intento.</p>
                <p class="help-note">Importante: los navegadores y sistemas operativos reservan atajos como Alt+Tab y Escape. Estos controles registran las salidas que el navegador permite detectar; no bloquean por completo el dispositivo.</p>
            </section>

            <section class="help-card" id="examenes">
                <span class="help-step">EVALUACIÓN FORMAL</span>
                <h2>Crear y calificar exámenes</h2>
                <ol>
                    <li>Prepara y publica un cuestionario con sus preguntas y respuestas correctas.</li>
                    <li>Al crear una sala, selecciona la modalidad <strong>Examen</strong> y define la nota máxima, por ejemplo 20 o 100.</li>
                    <li>Comparte el código o enlace. Cada alumno deberá ingresar con su propia cuenta de Learn Fun; su nombre y correo quedarán asociados al intento.</li>
                    <li>El sistema calcula el porcentaje y la nota proporcional según la cantidad de respuestas correctas. En modo examen, la rapidez no aumenta la calificación.</li>
                    <li>Al finalizar, abre el acta para revisar notas, descargar el archivo compatible con Excel y enviar las calificaciones por correo.</li>
                </ol>
                <p class="help-note">El alumno solo ve su propia calificación; el docente consulta el acta completa. Para enviar las notas, pulsa <strong>Enviar notas por correo</strong> en el acta. Los mensajes se envían a la dirección registrada en la cuenta del alumno y requieren SMTP configurado en el archivo .env.</p>
            </section>

            <section class="help-card" id="solucion">
                <span class="help-step">AYUDA RÁPIDA</span>
                <h2>Problemas frecuentes</h2>
                <details><summary>No puedo iniciar la partida</summary><p>Comprueba que haya ingresado al menos un participante y que la sala siga en estado de espera.</p></details>
                <details><summary>Marqué una respuesta y no aparece el puntaje</summary><p>Espera a que se complete el registro y revisa el resultado cuando el anfitrión revele la pregunta. Si la conexión se interrumpió, Learn Fun intentará recuperar la respuesta que el servidor haya guardado.</p></details>
                <details><summary>No puedo entrar a una sala privada</summary><p>Confirma que el código y la contraseña sean correctos y que la sala no haya comenzado o terminado.</p></details>
                <details><summary>No se activa la pantalla completa</summary><p>Usa el botón de activación dentro de la sala y acepta la solicitud del navegador. Algunos navegadores móviles tienen restricciones adicionales.</p></details>
                <details><summary>¿Dónde reviso mis resultados?</summary><p>Al terminar la partida aparecerá el podio, la posición, los puntos y el detalle de respuestas correctas, incorrectas y sin responder.</p></details>
            </section>

            <div class="help-footer-cta">
                <strong>¿Listo para aprender jugando?</strong>
                <span>Vuelve al panel y prepara tu primer cuestionario.</span>
                @auth
                    <a class="btn btn-primary" href="{{ route('dashboard') }}">Ir al panel</a>
                @else
                    <a class="btn btn-primary" href="{{ route('register') }}">Crear cuenta</a>
                @endauth
            </div>
        </div>
    </div>
</div>
@endsection
