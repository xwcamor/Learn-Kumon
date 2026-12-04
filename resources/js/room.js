(() => {
  const root = document.getElementById('game-app');
  if (!root) return;

  const cfg = root.dataset;
  const stage = document.getElementById('game-stage');
  if (cfg.backgroundUrl) {
    stage.style.backgroundImage = 'linear-gradient(rgba(248,246,255,.88), rgba(248,246,255,.88)), url("' + cfg.backgroundUrl + '")';
    stage.style.backgroundPosition = 'center';
    stage.style.backgroundSize = 'cover';
    stage.style.backgroundAttachment = 'fixed';
    stage.style.padding = '18px';
    stage.style.borderRadius = '18px';
  }
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const host = cfg.isHost === '1';
  const isExam = cfg.mode === 'exam';
  const lockKeyboard = cfg.lockKeyboard === '1';
  const requireFullscreen = cfg.requireFullscreen === '1';

  let state = null;
  let hasEnteredFullscreen = Boolean(document.fullscreenElement);
  let exitReported = false;
  let exitInFlight = false;
  let fullscreenExitCount = 0;
  let fullscreenExitLimit = Number(cfg.fullscreenExitLimit || 3);
  let disqualified = false;
  let busy = false;
  let poller = null;
  let timer = null;
  let lastStateKey = '';
  let lastRosterKey = '';
  let fullscreenGateVisible = false;
  let seconds = null;
  let sound = true;
  let audio = null;
  let selectedMultiple = new Set();
  let answerSubmitted = false;
  let feedbackText = '';
  let feedbackCorrect = null;
  let finishedCelebrated = false;

  const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[char]));

  const formatLimaDateTime = value => value
    ? new Intl.DateTimeFormat('es-PE', {
        timeZone: 'America/Lima',
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false
      }).format(new Date(value))
    : 'Sin configurar';

  async function post(url, data = {}) {
    const response = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrf
      },
      body: JSON.stringify(data)
    });
    const payload = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(payload.message || 'No se pudo completar la acción.');
    return payload;
  }

  function isLiveGame() {
    return Boolean(state && state.status === 'running' && state.phase !== 'finished');
  }

  function roomShareUrl() {
    return window.location.origin + '/salas/' + encodeURIComponent(cfg.roomCode);
  }

  async function copyRoomLink(button = null) {
    const url = roomShareUrl();
    try {
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(url);
      } else {
        const field = document.createElement('textarea');
        field.value = url;
        field.setAttribute('readonly', '');
        field.style.position = 'fixed';
        field.style.opacity = '0';
        document.body.appendChild(field);
        field.select();
        const copied = document.execCommand('copy');
        field.remove();
        if (!copied) throw new Error('No se pudo copiar el enlace.');
      }

      button ||= document.getElementById('copy-room-link');
      if (button) {
        const oldLabel = button.textContent;
        button.textContent = '✓ Enlace copiado';
        setTimeout(() => { button.textContent = oldLabel; }, 2200);
      }
    } catch (error) {
      window.prompt('Copia este enlace para compartir la sala:', url);
    }
  }

  function renderDisqualified(message, retryData = null) {
    fullscreenGateVisible = false;
    disqualified = true;
    clearTimeout(poller);
    clearInterval(timer);
    const retryForm = isExam && !host && retryData?.can_retry
      ? '<p class="notice notice-info">Has usado ' + Number(retryData.attempts_used || 0) + ' de ' +
        Number(retryData.attempt_limit || 1) + ' intentos. Puedes volver a rendir y conservar tu mejor nota.</p>' +
        '<form method="POST" action="' + esc(cfg.joinUrl) + '" style="margin:18px 0">' +
        '<input type="hidden" name="_token" value="' + esc(csrf) + '">' +
        '<input type="hidden" name="code" value="' + esc(retryData.code || cfg.roomCode) + '">' +
        '<input type="hidden" name="display_name" value="' + esc(retryData.display_name || '') + '">' +
        '<input type="hidden" name="avatar" value="🎓">' +
        '<button class="btn btn-primary btn-lg" type="submit">Iniciar siguiente intento</button></form>'
      : '';
    stage.innerHTML = '<section class="room-control-screen room-disqualified-screen">' +
      '<div class="room-control-symbol">⛔</div>' +
      '<span class="eyebrow">INTENTO ANULADO</span>' +
      '<h2>Has superado el límite de salidas</h2>' +
      '<p>' + esc(message || 'Tu intento fue anulado por salir de la pantalla completa demasiadas veces.') + '</p>' +
      '<div class="room-exit-counter">Salidas registradas: <strong>' +
      fullscreenExitCount + ' / ' + fullscreenExitLimit + '</strong></div>' +
      retryForm +
      (isExam && host ? '<a class="btn btn-primary" href="' + esc(cfg.examResultsUrl) + '">Ver notas y resultados</a>' : '') +
      '<a class="btn btn-outline" href="/">Volver al inicio</a></section>';
  }

  function renderFullscreenGate() {
    fullscreenGateVisible = true;
    const countLabel = fullscreenExitCount > 0
      ? '<div class="room-exit-counter">Salidas registradas <strong>' + fullscreenExitCount + ' / ' + fullscreenExitLimit + '</strong></div>'
      : '<div class="room-exit-counter">Pantalla completa obligatoria para esta partida</div>';

    stage.innerHTML = '<section class="room-control-screen">' +
      '<div class="room-control-symbol">⛶</div>' +
      '<span class="eyebrow">MODO EVALUACIÓN</span>' +
      '<h2>Activa la pantalla completa</h2>' +
      '<p>Para continuar, mantén el juego en pantalla completa. Cada vez que salgas, se registrará una incidencia.</p>' +
      countLabel +
      '<button class="btn btn-primary btn-lg" type="button" data-enter-fullscreen>Entrar a pantalla completa</button>' +
      '<small>Utiliza el mouse o la pantalla táctil. El navegador puede permitir salir con Escape o con controles del sistema.</small>' +
      '</section>';
  }

  async function enterFullscreen() {
    try {
      if (!document.fullscreenElement) {
        if (!document.documentElement.requestFullscreen) {
          throw new Error('Este navegador no admite pantalla completa.');
        }
        await document.documentElement.requestFullscreen();
      }
    } catch (error) {
      window.alert('No se pudo activar la pantalla completa. Pulsa nuevamente el botón y acepta la solicitud del navegador. ' + error.message);
    }
  }

  async function recordFullscreenExit() {
    if (!requireFullscreen || host || exitReported || exitInFlight || !isLiveGame() || disqualified) return;

    exitReported = true;
    exitInFlight = true;

    try {
      const result = await post(cfg.fullscreenExitUrl);
      fullscreenExitCount = Number(result.count || 0);
      fullscreenExitLimit = Number(result.limit || fullscreenExitLimit);

      if (result.disqualified) {
        renderDisqualified(result.message);
        return;
      }

      if (document.fullscreenElement) {
        await refresh();
      } else {
        renderFullscreenGate();
      }
    } catch (error) {
      // Permite que el siguiente sondeo reconstruya la vista al recuperarse la red.
      lastStateKey = '';
      lastRosterKey = '';
      fullscreenGateVisible = false;
      stage.innerHTML = '<section class="room-control-screen">' +
        '<div class="room-control-symbol">⚠️</div><h2>No se pudo registrar la salida</h2>' +
        '<p>' + esc(error.message) + '</p>' +
        '<button class="btn btn-primary" type="button" data-retry-fullscreen>Reintentar</button></section>';
    } finally {
      exitInFlight = false;
    }
  }

  function installKeyboardLock() {
    if (!lockKeyboard || host) return;

    const blockKeys = event => {
      if (!isLiveGame() || disqualified) return;
      event.preventDefault();
      event.stopPropagation();
      if (typeof event.stopImmediatePropagation === 'function') event.stopImmediatePropagation();
    };

    ['keydown', 'keyup', 'keypress'].forEach(type => {
      document.addEventListener(type, blockKeys, true);
    });

    ['contextmenu', 'copy', 'cut', 'paste', 'dragstart'].forEach(type => {
      document.addEventListener(type, event => {
        if (!isLiveGame() || disqualified) return;
        event.preventDefault();
        event.stopPropagation();
      }, true);
    });
  }

  function tone(frequency, duration = .12, type = 'sine') {
    if (!sound) return;
    try {
      audio ||= new (window.AudioContext || window.webkitAudioContext)();
      if (audio.state === 'suspended') audio.resume();
      const oscillator = audio.createOscillator();
      const gain = audio.createGain();
      oscillator.type = type;
      oscillator.frequency.value = frequency;
      gain.gain.setValueAtTime(.05, audio.currentTime);
      gain.gain.exponentialRampToValueAtTime(.001, audio.currentTime + duration);
      oscillator.connect(gain);
      gain.connect(audio.destination);
      oscillator.start();
      oscillator.stop(audio.currentTime + duration);
    } catch (_) { /* Audio puede estar bloqueado hasta la primera interacción. */ }
  }

  function sfx(kind) {
    if (kind === 'correct') {
      tone(660); setTimeout(() => tone(880), 140);
    } else if (kind === 'wrong') {
      tone(260, .18, 'triangle'); setTimeout(() => tone(190, .2, 'triangle'), 150);
    } else if (kind === 'start') {
      [523, 659, 784].forEach((note, index) => setTimeout(() => tone(note, .15), index * 130));
    } else if (kind === 'tick') {
      tone(750, .07, 'square');
    } else if (kind === 'reveal') {
      [440, 554, 659].forEach((note, index) => setTimeout(() => tone(note, .18), index * 120));
    } else if (kind === 'finish') {
      [523, 659, 784, 1047].forEach((note, index) => setTimeout(() => tone(note, .23), index * 130));
    }
  }

  function confetti() {
    const layer = document.createElement('div');
    layer.className = 'confetti-layer';
    for (let index = 0; index < 90; index++) {
      const piece = document.createElement('i');
      piece.className = 'confetti-piece';
      piece.style.left = Math.random() * 100 + '%';
      piece.style.animationDelay = Math.random() + 's';
      piece.style.setProperty('--hue', Math.random() * 360);
      layer.appendChild(piece);
    }
    document.body.appendChild(layer);
    setTimeout(() => layer.remove(), 4200);
  }

  function leaderboard(items) {
    if (!items?.length) return '<p class="muted">Todavía no hay participantes.</p>';
    return '<div class="leaderboard-list">' + items.map(item =>
      '<div class="leaderboard-item"><b>' + item.position + '</b><span>' + esc(item.avatar) +
      '</span><strong>' + esc(item.name) + '</strong><em>' +
      Number(item.score || 0).toLocaleString('es-PE') + '</em></div>'
    ).join('') + '</div>';
  }

  function side() {
    const participants = state.participants || [];
    const excluded = participants.filter(item => item.disqualified).length;
    const activeCount = Number(state.active_participant_count ?? (participants.length - excluded));
    const monitored = host
      ? participants.filter(item => Number(item.fullscreen_exit_count || 0) > 0)
      : [];
    const monitoring = monitored.length
      ? '<div class="room-violation-list"><strong>Control de pantalla</strong>' +
        monitored.map(item => '<div><span>' + esc(item.avatar) + ' ' + esc(item.name) + '</span><b>' +
          Number(item.fullscreen_exit_count || 0) + ' / ' + fullscreenExitLimit + '</b></div>').join('') +
        '</div>'
      : '';

    return '<aside class="game-panel game-side"><h3>🏆 Clasificación</h3>' +
      leaderboard(state.leaderboard || []) +
      '<p class="ranking-rule-note">La rapidez suma puntos. En empate: más respuestas correctas y luego menor tiempo acumulado.</p>' +
      '<hr><h3>👥 Participantes</h3><p class="muted">' +
      activeCount + ' activos</p>' +
      (excluded ? '<p class="notice notice-warning">' + excluded + ' intento(s) anulado(s) por salidas de pantalla completa.</p>' : '') +
      monitoring + '</aside>';
  }

  function postForm(url, label, cssClass = 'btn btn-primary', disabled = false) {
    return '<form data-action="' + url + '"><button class="' + cssClass + '"' +
      (disabled ? ' disabled aria-disabled="true"' : '') + '>' + label + '</button></form>';
  }

  function updateSidePanel() {
    const current = stage.querySelector('.game-side');
    if (!current) return;
    const holder = document.createElement('div');
    holder.innerHTML = side();
    const replacement = holder.firstElementChild;
    if (replacement) current.replaceWith(replacement);
  }

  function renderLobby() {
    if (isExam && host) {
      renderExamHost();
      return;
    }

    stage.innerHTML = '<div class="lobby-grid"><section class="game-panel">' +
      '<div class="room-hero"><span>✦ SALA ABIERTA</span><h2>¡Que comience la diversión!</h2>' +
      '<p>Comparte el código o envía el enlace directo para que ingresen desde cualquier dispositivo.</p><div class="big-code">' + esc(state.code) +
      '</div><div class="room-share-actions"><button class="btn btn-light" type="button" data-copy-room-link>🔗 Copiar enlace de invitación</button></div></div><h3>Participantes conectados</h3><div class="participant-grid">' +
      (state.participants || []).map(participant =>
        '<div class="participant-chip"><span>' + esc(participant.avatar) + '</span>' + esc(participant.name) + '</div>'
      ).join('') + '</div>' +
      (host
        ? '<div class="form-actions" style="margin-top:22px">' +
          postForm(cfg.startUrl, '🚀 Iniciar partida', 'btn btn-primary', !(state.participants || []).some(item => !item.disqualified)) +
          postForm(cfg.finishUrl, 'Finalizar', 'btn btn-danger-ghost') + '</div>' +
          (!(state.participants || []).some(item => !item.disqualified)
            ? '<p class="notice notice-info">Necesitas al menos un participante conectado para iniciar.</p>'
            : '')
        : '<p class="notice notice-info">Esperando que el anfitrión inicie la partida...</p>') +
      '</section>' + side() + '</div>';
  }

  async function submitAnswer(optionIds) {
    if (answerSubmitted || host || disqualified || (requireFullscreen && !document.fullscreenElement)) return;
    answerSubmitted = true;

    // Bloqueo visual inmediato: el alumno sabe que el clic fue recibido.
    const selectedIds = new Set(optionIds.map(Number));
    stage.querySelectorAll('[data-option]').forEach(button => {
      button.disabled = true;
      button.classList.toggle('selected', selectedIds.has(Number(button.dataset.option)));
      button.setAttribute('aria-pressed', String(selectedIds.has(Number(button.dataset.option))));
    });
    const feedback = stage.querySelector('#answer-feedback');
    if (feedback) feedback.textContent = 'Registrando tu respuesta...';
    const confirmButton = stage.querySelector('[data-submit-multiple]');
    if (confirmButton) {
      confirmButton.disabled = true;
      confirmButton.textContent = 'Enviando respuesta...';
    }

    try {
      const result = await post(cfg.answerUrl, {
        question_id: state?.question?.id,
        option_ids: optionIds
      });
      if (state?.mode === 'exam') {
        feedbackCorrect = null;
        feedbackText = '✓ Respuesta registrada. La calificación se mostrará al finalizar el examen.';
      } else {
        feedbackCorrect = Boolean(result.is_correct);
        feedbackText = result.is_correct
          ? (result.already_saved ? '✓ Respuesta recuperada: ' : '✅ ¡Correcto! ') +
            '+' + Number(result.points_awarded).toLocaleString('es-PE') + ' puntos'
          : (result.already_saved ? '✓ Respuesta recuperada: incorrecta, 0 puntos' : '❌ No es correcto. 0 puntos');
        if (!result.already_saved) sfx(result.is_correct ? 'correct' : 'wrong');
      }
    } catch (error) {
      answerSubmitted = false;
      feedbackCorrect = false;
      feedbackText = error.message || 'No se pudo guardar la respuesta. Inténtalo nuevamente.';
      selectedMultiple.clear();
      renderQuestion();
    }
    await refresh();
  }

  function renderExamHost() {
    const attempts = state.exam_attempts || [];
    const opens = state.exam_opens_at ? formatLimaDateTime(state.exam_opens_at) : 'Sin configurar';
    const closes = state.exam_closes_at ? formatLimaDateTime(state.exam_closes_at) : 'Sin configurar';
    const available = Boolean(state.exam_available);
    const finished = state.status === 'finished';
    const canEditQuiz = cfg.canEditQuiz === '1';
    const table = attempts.length
      ? '<div class="exam-results-table-wrap"><table class="exam-results-table"><thead><tr><th>Alumno</th><th>Intento</th><th>Avance</th><th>Correctas</th><th>Nota del intento</th><th>Mejor nota</th><th>Estado</th></tr></thead><tbody>' +
        attempts.map(item => '<tr><td><strong>' + esc(item.name) + '</strong><br><small>' + esc(item.email || '') + '</small></td>' +
          '<td>#' + Number(item.attempt_number || 1) + ' / ' + Number(item.attempt_limit || 1) + '<br><small>' + Number(item.attempts_used || 1) + ' usados</small></td>' +
          '<td>' + Number(item.progress || 0) + ' / ' + Number(state.total_questions || 0) + '</td>' +
          '<td>' + Number(item.correct_count || 0) + '</td>' +
          '<td>' + Number(item.grade || 0).toFixed(2) + ' / ' + Number(state.grade_max || 20).toFixed(2) + '</td>' +
          '<td><strong>' + Number(item.best_grade || item.grade || 0).toFixed(2) + ' / ' + Number(state.grade_max || 20).toFixed(2) + '</strong></td>' +
          '<td>' + (item.disqualified ? 'Anulado' : (item.submitted ? 'Entregado' : (finished ? 'Cerrado por horario' : 'En curso'))) + '</td></tr>'
        ).join('') + '</tbody></table></div>'
      : '<p class="muted">Todavía no hay alumnos inscritos. Los estudiantes podrán comenzar cuando se abra el horario.</p>';

    const invitationSummary = state.invitation_only
      ? '<div class="room-summary-line"><span>Acceso por invitación</span><strong>' + (state.allowed_emails || []).length + ' correos autorizados</strong></div>' +
        '<details class="room-invitation-list" style="margin:12px 0"><summary>Ver correos autorizados</summary><ul>' +
        (state.allowed_emails || []).map(email => '<li>' + esc(email) + '</li>').join('') +
        '</ul></details>'
      : '<div class="room-summary-line"><span>Acceso por invitación</span><strong>Sin restricción por correo</strong></div>' +
        '<p class="muted">Cualquier usuario con cuenta podrá ingresar con el enlace dentro del horario.</p>';

    const scheduleEditor =
      (finished ? '<p class="notice notice-warning">El examen figura como cerrado. Guarda un nuevo horario futuro para reabrirlo sin borrar intentos ni respuestas entregadas.</p>' : '') +
      '<form data-exam-schedule-form class="room-exam-schedule-editor" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin:18px 0">' +
      '<label>Disponible desde<input class="room-create-input" type="datetime-local" name="exam_opens_at" value="' + esc(state.exam_opens_at_input || '') + '" required></label>' +
      '<label>Disponible hasta<input class="room-create-input" type="datetime-local" name="exam_closes_at" value="' + esc(state.exam_closes_at_input || '') + '" required></label>' +
      '<label>Intentos permitidos<select class="room-create-input" name="exam_attempt_limit">' +
        [1, 2, 3, 4, 5].map(number => '<option value="' + number + '"' + (number === Number(state.exam_attempt_limit || 1) ? ' selected' : '') + '>' + number + (number === 1 ? ' intento' : ' intentos') + '</option>').join('') +
      '</select></label>' +
      '<div style="grid-column:1/-1;display:flex;align-items:center;gap:12px;flex-wrap:wrap">' +
      '<button class="btn btn-primary" type="submit">' + (finished ? 'Reprogramar y reabrir examen' : 'Guardar horario') + '</button>' +
      '<span class="muted" data-schedule-feedback role="status">Zona horaria: Lima, Perú.</span></div></form>';

    const quizEditor = canEditQuiz
      ? '<a class="btn btn-secondary" href="' + esc(cfg.quizEditUrl) + '">Editar cuestionario y preguntas</a>'
      : '<p class="helper-text">El banco de preguntas queda protegido cuando ya se registró alguna respuesta, para conservar los intentos y las notas.</p>';

    stage.innerHTML = '<div class="game-grid"><section class="game-panel">' +
      '<span class="pill pill-purple">EXAMEN PROGRAMADO</span>' +
      '<h1 class="question-title">Panel de supervisión</h1>' +
      '<p class="muted">Cada alumno responde de manera independiente. Al guardar una respuesta, el sistema le muestra automáticamente la siguiente pregunta.</p>' +
      '<div class="workspace-metrics">' +
      '<div class="workspace-metric"><div><strong>' + Number(state.participant_count || 0) + '</strong><small>Inscritos</small></div></div>' +
      '<div class="workspace-metric"><div><strong>' + Number(state.submitted_participant_count || 0) + '</strong><small>Alumnos que entregaron</small></div></div>' +
      '<div class="workspace-metric"><div><strong>' + Number(state.total_questions || 0) + '</strong><small>Preguntas</small></div></div></div>' +
      '<div class="room-summary-line"><span>Disponible desde</span><strong>' + esc(opens) + '</strong></div>' +
      '<div class="room-summary-line"><span>Disponible hasta</span><strong>' + esc(closes) + '</strong></div>' +
      invitationSummary +
      '<p class="notice ' + (finished ? 'notice-warning' : (available ? 'notice-info' : 'notice-warning')) + '">' +
      (finished ? 'El examen está cerrado. Ya puedes revisar y exportar las calificaciones.' :
        (available ? 'El examen está abierto. Los alumnos pueden ingresar con su cuenta.' :
          (state.exam_opens_at && Date.now() < new Date(state.exam_opens_at).getTime()
            ? 'El examen todavía no está disponible. Se abrirá en la fecha y hora indicadas.'
            : 'El examen aún no tiene un horario asignado o todavía no está abierto. Configúralo aquí.'))) +
      '</p>' +
      '<h3>Programación del examen</h3>' + scheduleEditor +
      '<div class="room-share-actions"><button class="btn btn-outline" type="button" data-copy-room-link>Copiar enlace para alumnos</button>' +
      '<a class="btn btn-primary" href="' + esc(cfg.examResultsUrl) + '">Ver notas y resultados</a>' +
      quizEditor + '</div>' +
      (finished ? '' : '<div class="form-actions" style="margin-top:18px">' + postForm(cfg.finishUrl, 'Cerrar examen ahora', 'btn btn-danger-ghost') + '</div>') +
      '<hr><h2>Seguimiento de alumnos</h2>' + table +
      '</section><aside class="game-panel game-side"><h3>Acceso al examen</h3>' +
      '<div class="big-code">' + esc(state.code) + '</div>' +
      '<p class="muted">Comparte este código o el enlace. Cada alumno necesita iniciar sesión con su cuenta.</p>' +
      '<p class="muted">La nota es proporcional a las respuestas correctas y se calcula sobre ' + Number(state.grade_max || 20).toFixed(2) + ' puntos.</p></aside></div>';
  }

  function renderExamQuestion() {
    if (!state.exam_available) {
      const opens = state.exam_opens_at
        ? formatLimaDateTime(state.exam_opens_at)
        : 'pendiente de configuración';
      const closes = state.exam_closes_at
        ? formatLimaDateTime(state.exam_closes_at)
        : 'pendiente de configuración';
      const message = state.exam_opens_at
        ? 'Podrás comenzar cuando llegue la fecha y hora de apertura.'
        : 'El docente todavía debe asignar las fechas de disponibilidad.';
      stage.innerHTML = '<section class="game-panel final-screen" style="text-align:center">' +
        '<span class="pill pill-purple">EXAMEN PROGRAMADO</span>' +
        '<h1 class="question-title">El examen aún no está disponible</h1>' +
        '<p class="muted">' + esc(message) + '</p>' +
        '<div class="room-summary-line"><span>Disponible desde</span><strong>' + esc(opens) + '</strong></div>' +
        '<div class="room-summary-line"><span>Disponible hasta</span><strong>' + esc(closes) + '</strong></div>' +
        '<p class="notice notice-info">Esta pantalla se actualizará automáticamente cuando se abra el examen.</p></section>';
      return;
    }

    const question = state.question;

    const total = Number(state.total_questions || 0);
    const current = Number(state.current_index || 0) + 1;
    const isMultiple = question.type === 'multiple_choice';
    const progress = total > 0 ? Math.min(100, ((current - 1) / total) * 100) : 0;
    const closes = state.exam_closes_at
      ? formatLimaDateTime(state.exam_closes_at)
      : 'el cierre del examen';

    const choices = (question.options || []).map((option, index) => {
      const selected = selectedMultiple.has(Number(option.id));
      return '<button class="game-answer ' + (selected ? 'selected' : '') + '" data-option="' + option.id +
        '" aria-pressed="' + selected + '"><span class="answer-letter">' +
        String.fromCharCode(65 + index) + '</span>' + esc(option.text) + '</button>';
    }).join('');

    stage.innerHTML = '<div class="game-grid"><section class="game-panel exam-paper">' +
      '<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">' +
      '<span class="pill pill-purple">EXAMEN INDIVIDUAL</span>' +
      '<span class="muted">Pregunta ' + current + ' de ' + total + '</span></div>' +
      '<div class="performance-bar" style="margin:16px 0"><span class="performance-correct" style="width:' + progress + '%"></span></div>' +
      '<h2 class="question-title">' + esc(question.text) + '</h2>' +
      questionMedia(question) +
      (isMultiple ? '<p class="helper-text">Selecciona todas las alternativas que consideres correctas y pulsa Registrar respuesta.</p>' : '<p class="helper-text">Selecciona una alternativa. La siguiente pregunta aparecerá automáticamente.</p>') +
      '<div class="answer-grid">' + choices + '</div>' +
      (isMultiple ? '<button class="btn btn-primary btn-block" type="button" data-submit-multiple style="margin-top:16px">Registrar respuesta y continuar</button>' : '') +
      '<p id="answer-feedback" class="notice notice-info" style="margin-top:16px">' +
      (feedbackText || ('Al registrar tu respuesta, avanzarás automáticamente. El examen cierra el ' + esc(closes) + '.')) + '</p>' +
      '</section><aside class="game-panel game-side"><h3>Tu examen</h3>' +
      '<div class="room-summary-line"><span>Progreso</span><strong>' + current + ' / ' + total + '</strong></div>' +
      '<div class="room-summary-line"><span>Respuestas registradas</span><strong>' + Number(state.current_index || 0) + '</strong></div>' +
      '<div class="room-summary-line"><span>Cierre del examen</span><strong>' + esc(closes) + '</strong></div>' +
      '<p class="muted">No se mostrarán las respuestas correctas durante la evaluación. Tu calificación aparecerá cuando entregues el examen o termine el horario.</p></aside></div>';
  }

  function questionMedia(question) {
    let media = '';
    if (question.image_url) {
      media += '<figure class="question-media-image"><img src="' + esc(question.image_url) + '" alt="Imagen de la pregunta" loading="lazy"></figure>';
    }
    if (question.audio_url) {
      media += '<div class="question-media-audio"><span>🔊 Audio de la pregunta</span><audio controls preload="metadata" src="' + esc(question.audio_url) + '"></audio></div>';
    }
    if (question.youtube_video_id) {
      const start = Math.max(0, Number(question.youtube_start_seconds || 0));
      const end = Number(question.youtube_end_seconds || 0);
      const params = new URLSearchParams({rel: '0', start: String(start)});
      if (end > start) params.set('end', String(end));
      media += '<div class="question-media-video"><iframe src="https://www.youtube-nocookie.com/embed/' +
        esc(question.youtube_video_id) + '?' + params.toString() +
        '" title="Video de la pregunta" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>';
    }
    return media ? '<div class="question-media">' + media + '</div>' : '';
  }

  function renderQuestion() {
    if (isExam && !host) {
      renderExamQuestion();
      return;
    }

    const question = state.question;
    if (!question) return renderLobby();

    const answered = host || state.my_answer || answerSubmitted;
    const started = state.started_at ? new Date(state.started_at).getTime() : Date.now();
    const elapsed = Math.max(0, (Date.now() - started) / 1000);
    const limit = Number(question.time_limit || 20);
    const remaining = Math.max(0, Math.ceil(limit - elapsed));
    const expired = remaining <= 0;
    const locked = answered || expired;
    const isMultiple = question.type === 'multiple_choice';

    const choices = (question.options || []).map((option, index) => {
      const isSelected = selectedMultiple.has(Number(option.id));
      return '<button class="game-answer ' + (isSelected ? 'selected' : '') +
        '" data-option="' + option.id + '" aria-pressed="' + isSelected + '"' +
        (locked ? ' disabled' : '') + '><span class="answer-letter">' +
        String.fromCharCode(65 + index) + '</span>' + esc(option.text) + '</button>';
    }).join('');

    stage.innerHTML = '<div class="game-grid"><section class="game-panel">' +
      '<div style="display:flex;justify-content:space-between;align-items:center">' +
      '<span class="pill pill-purple">PREGUNTA ' + (state.current_index + 1) + ' / ' + state.total_questions + '</span>' +
      '<span class="muted">' + esc(question.category || 'General') + '</span></div>' +
      '<div class="timer-ring" style="--timer-progress:' + Math.min(100, remaining / limit * 100) + '%"><span>' +
      remaining + '</span></div><h2 class="question-title">' + esc(question.text) + '</h2>' +
      questionMedia(question) +
      (isMultiple ? '<p class="helper-text">Selecciona todas las alternativas correctas y confirma tu respuesta.</p>' : '') +
      '<div class="answer-grid">' + choices + '</div>' +
      (isMultiple && !locked
        ? '<button class="btn btn-primary btn-block" type="button" data-submit-multiple style="margin-top:14px">Confirmar respuestas</button>'
        : '') +
      '<p id="answer-feedback" class="muted" style="margin-top:15px">' +
      (state.my_answer || answerSubmitted
        ? (feedbackText || '✓ Respuesta registrada. ¡Buena suerte!')
        : (expired
          ? 'Se acabó el tiempo. Espera a que se revele la respuesta.'
          : (feedbackText || (host ? 'Vista del anfitrión. Controla el avance de la partida.' : 'Selecciona tu respuesta antes de que termine el tiempo.')))) +
      '</p>' +
      (host ? '<div class="form-actions" style="margin-top:18px">' + postForm(cfg.revealUrl, 'Revelar respuesta') + '</div>' : '') +
      '</section>' + side() + '</div>';

    const ring = stage.querySelector('.timer-ring span');
    clearInterval(timer);
    timer = setInterval(() => {
      if (!ring) return;
      const left = Math.max(0, Math.ceil(limit - (Date.now() - started) / 1000));
      ring.textContent = left;
      if (left <= 5 && left > 0 && seconds !== left) {
        seconds = left;
        sfx('tick');
      }
      if (left === 0) {
        clearInterval(timer);
        stage.querySelectorAll('[data-option], [data-submit-multiple]').forEach(button => {
          button.disabled = true;
        });

        if (!answerSubmitted && !state.my_answer) {
          const feedback = stage.querySelector('#answer-feedback');
          if (feedback) feedback.textContent = 'Se acabó el tiempo. Espera a que se revele la respuesta.';
        }
      }
    }, 200);
  }

  function renderReveal() {
    const question = state.question;
    if (!question) return renderLobby();

    const examStudent = state.mode === 'exam' && !host;
    const correct = new Set((question.correct_option_ids || []).map(Number));
    const options = question.options || [];
    const personalResult = state.my_answer_result;
    const personalFeedback = !host && !examStudent
      ? (personalResult
        ? '<p class="notice ' + (personalResult.is_correct ? 'notice-info' : 'notice-warning') + '">' +
          (personalResult.is_correct
            ? '✅ Tu respuesta fue correcta: +' + Number(personalResult.points_awarded || 0).toLocaleString('es-PE') + ' puntos.'
            : '❌ Tu respuesta fue incorrecta: 0 puntos.') +
          ' Tiempo: ' + (Number(personalResult.response_time_ms || 0) / 1000).toFixed(2) + ' s</p>'
        : '<p class="notice notice-warning">No se registró una respuesta válida para esta pregunta.</p>')
      : '';

    const optionMarkup = options.map((option, index) => {
      const isCorrect = correct.has(Number(option.id));
      const answerClass = examStudent ? '' : (isCorrect ? 'correct-answer' : 'wrong-answer');
      const marker = !examStudent && isCorrect ? ' ✓' : '';
      return '<div class="game-answer ' + answerClass + '">' +
        '<span class="answer-letter">' + String.fromCharCode(65 + index) + '</span>' +
        esc(option.text) + marker + '</div>';
    }).join('');

    const answerDetails = examStudent
      ? '<p class="notice notice-info">Respuesta registrada. El examen continúa; la revisión se mostrará al finalizar.</p>'
      : '<div class="reveal-banner">✓ ' +
        (question.answer_summary?.filter(answer => answer.correct).length || 0) +
        ' respuestas correctas</div>' + personalFeedback +
        (question.explanation ? '<p>' + esc(question.explanation) + '</p>' : '') +
        '<h3>Respuestas de los participantes</h3><div class="summary-list">' +
        (question.answer_summary || []).map(answer =>
          '<div class="summary-row"><strong>' + (answer.correct ? '✅' : '❌') + ' ' +
          esc(answer.name) + '</strong><span>' + Number(answer.points || 0).toLocaleString('es-PE') +
          ' pts · ' + (Number(answer.time_ms || 0) / 1000).toFixed(2) + ' s</span></div>'
        ).join('') + '</div>';

    stage.innerHTML = '<div class="game-grid"><section class="game-panel">' +
      '<span class="pill pill-green">' + (examStudent ? 'RESPUESTA REGISTRADA' : 'RESPUESTA REVELADA') + '</span>' +
      '<h2 class="question-title">' + esc(question.text) + '</h2>' +
      questionMedia(question) + '<div class="answer-grid">' + optionMarkup + '</div>' +
      answerDetails +
      (host
        ? '<div class="form-actions" style="margin-top:18px">' + postForm(cfg.nextUrl, 'Siguiente pregunta →') + '</div>'
        : '<p class="notice notice-info">El anfitrión está preparando la siguiente pregunta.</p>') +
      '</section>' + side() + '</div>';
  }

  function renderFinished() {
    const isExam = state.mode === 'exam';
    const expired = state.status === 'expired';
    const top = (state.leaderboard || []).slice(0, 3);
    const finalResults = Array.isArray(state.final_results) ? state.final_results : [];
    const podiumPlaces = [
      { participant: top[1], place: 'second', medal: '🥈', label: 'SEGUNDO LUGAR' },
      { participant: top[0], place: 'first', medal: '🥇', label: 'CAMPEÓN' },
      { participant: top[2], place: 'third', medal: '🥉', label: 'TERCER LUGAR' }
    ];

    const podium = isExam ? '' : podiumPlaces.map(item => item.participant
      ? '<div class="podium-place ' + item.place + (item.place === 'first' ? ' first' : '') + '">' +
        '<span class="podium-medal">' + item.medal + '</span>' +
        '<small class="podium-label">' + item.label + '</small>' +
        '<strong>' + esc(item.participant.name) + '</strong>' +
        '<small>' + Number(item.participant.score || 0).toLocaleString('es-PE') + ' puntos</small>' +
        '</div>'
      : '<div class="podium-empty"></div>'
    ).join('');

    const winner = top[0] || null;
    const winnerCelebration = !isExam && winner
      ? '<div class="winner-stage" aria-label="Celebración del ganador">' +
        '<div class="winner-character" aria-hidden="true">' +
        '<span class="winner-person">🕺</span><span class="winner-trophy">🏆</span>' +
        '</div><strong>¡' + esc(winner.name) + ' conquistó la copa!</strong>' +
        '<span>¡Excelente trabajo!</span></div>'
      : '';

    const personal = state.my_final_result;
    const personalResult = personal
      ? '<section class="personal-final-result">' +
        '<div><span class="eyebrow">TU RESULTADO</span><strong class="personal-score">' +
        (isExam ? Number(personal.grade || 0).toFixed(2) + ' <small>/ ' + Number(state.grade_max || 20).toFixed(2) + '</small>' : Number(personal.score || 0).toLocaleString('es-PE') + ' <small>puntos</small>') + '</strong></div>' +
        '<div class="personal-position"><strong>' + (isExam ? '#' + Number(personal.attempt_number || 1) : '#' + Number(personal.position || 0)) +
        '</strong><span>' + (isExam ? 'intento realizado' : 'posición final') + '</span></div>' +
        '<div class="personal-accuracy"><strong>' + Number(personal.accuracy_percent || 0) +
        '%</strong><span>de aciertos</span></div>' +
        (isExam ? '<div class="personal-position"><strong>' + Number(personal.best_grade ?? personal.grade ?? 0).toFixed(2) + ' / ' + Number(state.grade_max || 20).toFixed(2) + '</strong><span>mejor nota</span></div>' : '') +
        '</section>'
      : '';

    const retryForm = isExam && personal?.can_retry
      ? '<p class="notice notice-info">Has utilizado ' + Number(personal.attempts_used || 1) + ' de ' + Number(personal.attempt_limit || 1) +
        ' intentos. Puedes volver a rendir; el sistema conservará tu mejor nota.</p>' +
        '<form method="POST" action="' + esc(cfg.joinUrl) + '" style="margin:18px 0">' +
        '<input type="hidden" name="_token" value="' + esc(csrf) + '">' +
        '<input type="hidden" name="code" value="' + esc(state.code) + '">' +
        '<input type="hidden" name="display_name" value="' + esc(personal.name || '') + '">' +
        '<input type="hidden" name="avatar" value="🎓">' +
        '<button class="btn btn-primary btn-lg" type="submit">Rendir siguiente intento</button></form>'
      : (isExam && personal
        ? '<p class="muted">Intentos utilizados: ' + Number(personal.attempts_used || 1) + ' / ' + Number(personal.attempt_limit || 1) +
          '. La calificación final conserva tu mejor nota.</p>'
        : '');

    const resultRows = finalResults.map(item => {
      const correct = Number(item.correct_count || 0);
      const incorrect = Number(item.incorrect_count || 0);
      const unanswered = Number(item.unanswered_count || 0);
      const correctWidth = Math.max(0, Math.min(100, Number(item.correct_percent || 0)));
      const incorrectWidth = Math.max(0, Math.min(100, Number(item.incorrect_percent || 0)));
      const unansweredWidth = Math.max(0, Math.min(100, Number(item.unanswered_percent || 0)));
      const isMe = state.my_participant_id && Number(state.my_participant_id) === Number(item.id);

      return '<article class="final-result-row' + (isMe ? ' is-me' : '') + '">' +
        '<div class="final-result-heading">' +
        '<span class="final-position">#' + Number(item.position || 0) + '</span>' +
        '<span class="final-player">' + esc(item.avatar || '🎮') + ' <strong>' + esc(item.name) + '</strong>' +
        (isMe ? '<em>TÚ</em>' : '') + '</span>' +
        '<strong class="final-player-score">' + (isExam ? Number(item.grade || 0).toFixed(2) + ' / ' + Number(state.grade_max || 20).toFixed(2) : Number(item.score || 0).toLocaleString('es-PE') + ' pts') + '</strong>' +
        '</div>' +
        '<div class="performance-bar" role="img" aria-label="' +
        correct + ' correctas, ' + incorrect + ' incorrectas y ' + unanswered + ' sin responder">' +
        '<span class="performance-correct" style="width:' + correctWidth + '%"></span>' +
        '<span class="performance-incorrect" style="width:' + incorrectWidth + '%"></span>' +
        '<span class="performance-unanswered" style="width:' + unansweredWidth + '%"></span>' +
        '</div>' +
        '<div class="performance-legend">' +
        '<span><i class="stat-dot correct"></i><b>' + correct + '</b> correctas</span>' +
        '<span><i class="stat-dot incorrect"></i><b>' + incorrect + '</b> incorrectas</span>' +
        '<span><i class="stat-dot unanswered"></i><b>' + unanswered + '</b> sin responder</span>' +
        '</div></article>';
    }).join('');

    stage.innerHTML = '<section class="game-panel final-screen" style="text-align:center">' +
      '<span class="eyebrow">' + (isExam ? 'EXAMEN FINALIZADO' : (expired ? 'SALA EXPIRADA' : 'PARTIDA FINALIZADA')) + '</span>' +
      '<h1 class="final-title">' + (isExam ? 'Resultados del examen' : (expired ? 'La sala expiró por inactividad' : '¡Tenemos ganadores!')) + '</h1>' +
      '<p class="muted">' + (isExam ? 'Calificación automática sobre ' + Number(state.grade_max || 20).toFixed(2) + ' puntos.' : (expired ? 'La sala se cerró automáticamente. Los puntajes y respuestas registrados se conservaron.' : 'Así quedó la clasificación de esta partida.')) + '</p>' +
      winnerCelebration +
      (podium ? '<div class="podium">' + podium + '</div>' : '') +
      personalResult +
      retryForm +
      '<section class="final-performance">' +
      '<div class="final-section-heading"><div><span class="eyebrow">RESUMEN DE LA PARTIDA</span>' +
      '<h2>Rendimiento de los participantes</h2></div>' +
      '<span class="final-question-count">' + Number(state.total_questions || 0) + ' preguntas</span></div>' +
      (resultRows || '<p class="muted">No hay resultados registrados.</p>') +
      '<div class="performance-legend-key">' +
      '<span><i class="stat-dot correct"></i>Aciertos</span>' +
      '<span><i class="stat-dot incorrect"></i>Errores</span>' +
      '<span><i class="stat-dot unanswered"></i>Sin responder</span>' +
      '</div></section>' +
      '<a class="btn btn-outline" href="/">Volver al inicio</a></section>';

    if (!finishedCelebrated) {
      finishedCelebrated = true;
      if (!isExam) {
        sfx('finish');
        confetti();
      }
    }
  }

    function schedulePoll() {
    if (disqualified) return;

    clearTimeout(poller);
    // Jitter prevents a classroom full of students from polling the server in lockstep.
    const delay = 1500 + Math.floor(Math.random() * 700);
    poller = setTimeout(async () => {
      await refresh();
      schedulePoll();
    }, delay);
  }

  async function refresh() {
    if (busy) return;
    busy = true;
    try {
      const response = await fetch(cfg.stateUrl, { headers: { 'Accept': 'application/json' } });
      const next = await response.json().catch(() => ({}));

      if (!response.ok) {
        if (response.status === 403 && next.disqualified) {
          fullscreenExitCount = Number(next.exit_count || fullscreenExitCount);
          fullscreenExitLimit = Number(next.exit_limit || fullscreenExitLimit);
          renderDisqualified(next.message, next);
          return;
        }
        throw new Error(next.message || 'No se pudo sincronizar la sala.');
      }

      if (next.disqualified) {
        renderDisqualified(next.message);
        return;
      }

      document.getElementById('room-sync-warning')?.remove();

      fullscreenExitCount = Number(next.my_fullscreen_exit_count ?? fullscreenExitCount);
      fullscreenExitLimit = Number(next.fullscreen_exit_limit || fullscreenExitLimit);

      const nextKey = next.status + ':' + next.phase + ':' + next.current_index + ':' + Boolean(next.exam_available);
      const screenKey = nextKey + ':' + Boolean(next.my_answer);
      const rosterKey = JSON.stringify({
        participants: next.participants || [],
        leaderboard: next.leaderboard || [],
        examAttempts: next.exam_attempts || [],
        examAvailable: next.exam_available,
        examOpensAt: next.exam_opens_at,
        examClosesAt: next.exam_closes_at,
      });
      const previousPhaseKey = lastStateKey.split(':').slice(0, 4).join(':');
      const screenChanged = screenKey !== lastStateKey;
      const rosterChanged = rosterKey !== lastRosterKey;

      if (nextKey !== previousPhaseKey) {
        clearInterval(timer);
        seconds = null;
        selectedMultiple.clear();
        answerSubmitted = Boolean(next.my_answer);
        feedbackText = '';
        feedbackCorrect = null;
        if (!isExam && next.status === 'running' && next.phase === 'question') sfx('start');
        if (!isExam && next.phase === 'reveal') sfx('reveal');
        if (!isExam && next.status === 'finished') sfx('finish');
      } else if (next.my_answer) {
        answerSubmitted = true;
      }

      state = next;

      if (next.my_answer && next.my_answer_result) {
        answerSubmitted = true;
        feedbackCorrect = Boolean(next.my_answer_result.is_correct);
        feedbackText = feedbackCorrect
          ? '✅ ¡Correcto! +' + Number(next.my_answer_result.points_awarded || 0).toLocaleString('es-PE') + ' puntos'
          : '❌ Respuesta incorrecta. 0 puntos';
      }

      const mustShowFullscreenGate = !host && requireFullscreen &&
        next.require_fullscreen && next.status !== 'finished' && !document.fullscreenElement;

      if (mustShowFullscreenGate) {
        if (!fullscreenGateVisible || screenChanged) renderFullscreenGate();
        fullscreenGateVisible = true;
        lastStateKey = screenKey;
        lastRosterKey = rosterKey;
        return;
      }

      const leftFullscreenGate = fullscreenGateVisible;
      fullscreenGateVisible = false;

      if (screenChanged || leftFullscreenGate || (next.status === 'lobby' && rosterChanged)) {
        if (next.mode === 'exam' && host) renderExamHost();
        else if (next.status === 'finished' || next.phase === 'finished' || next.participant_completed) renderFinished();
        else if (next.mode === 'exam' && !host) renderQuestion();
        else if (next.status === 'lobby') renderLobby();
        else if (next.phase === 'reveal') renderReveal();
        else renderQuestion();
      } else if (rosterChanged) {
        if (next.mode === 'exam' && host) renderExamHost();
        else if (next.mode === 'exam' && !host) renderQuestion();
        else updateSidePanel();
      }

      lastStateKey = screenKey;
      lastRosterKey = rosterKey;
    } catch (error) {
      // Mantén la pregunta interactiva ante un 429 o un corte breve de red.
      lastStateKey = '';
      lastRosterKey = '';

      if (!state) {
        stage.innerHTML = '<div class="notice notice-info">' + esc(error.message) +
          ' <button class="btn btn-outline btn-sm" onclick="location.reload()">Reintentar</button></div>';
      } else if (!document.getElementById('room-sync-warning')) {
        stage.insertAdjacentHTML('afterbegin',
          '<p id="room-sync-warning" class="notice notice-warning" role="status">' +
          'Conexión inestable. Conservamos tu pregunta; estamos intentando sincronizarla.</p>');
      }
    } finally {
      busy = false;
    }
  }
  stage.addEventListener('submit', async event => {
    const form = event.target.closest('form[data-exam-schedule-form]');
    if (!form) return;

    event.preventDefault();
    const button = form.querySelector('button[type="submit"]');
    const feedback = form.querySelector('[data-schedule-feedback]');
    button.disabled = true;
    feedback.textContent = 'Guardando horario...';

    try {
      await post(cfg.examScheduleUrl, {
        exam_opens_at: form.elements.exam_opens_at.value,
        exam_closes_at: form.elements.exam_closes_at.value,
        exam_attempt_limit: Number(form.elements.exam_attempt_limit.value)
      });
      feedback.textContent = 'Horario actualizado correctamente.';
      await refresh();
    } catch (error) {
      feedback.textContent = error.message || 'No se pudo guardar el horario.';
      button.disabled = false;
    }
  });

  stage.addEventListener('click', async event => {
    if (event.target.closest('[data-enter-fullscreen]')) {
      await enterFullscreen();
      return;
    }

    if (event.target.closest('[data-retry-fullscreen]')) {
      exitReported = false;
      await recordFullscreenExit();
      return;
    }

    const copyButton = event.target.closest('[data-copy-room-link]');
    if (copyButton) {
      await copyRoomLink(copyButton);
      return;
    }

    const answer = event.target.closest('[data-option]');
    if (answer) {
      if (!state || state.phase !== 'question' || host || state.my_answer || answerSubmitted) return;
      const optionId = Number(answer.dataset.option);
      if (state.question?.type === 'multiple_choice') {
        if (selectedMultiple.has(optionId)) selectedMultiple.delete(optionId);
        else selectedMultiple.add(optionId);
        answer.classList.toggle('selected', selectedMultiple.has(optionId));
        answer.setAttribute('aria-pressed', String(selectedMultiple.has(optionId)));
      } else {
        await submitAnswer([optionId]);
      }
      return;
    }

    if (event.target.closest('[data-submit-multiple]')) {
      if (selectedMultiple.size === 0) {
        alert('Selecciona al menos una alternativa.');
        return;
      }
      await submitAnswer([...selectedMultiple]);
      return;
    }

    const form = event.target.closest('form[data-action]');
    if (form) {
      event.preventDefault();
      const button = form.querySelector('button');
      button.disabled = true;
      try {
        await post(form.dataset.action);
        await refresh();
      } catch (error) {
        alert(error.message);
        button.disabled = false;
      }
    }
  });

  document.getElementById('copy-room-link')?.addEventListener('click', event => copyRoomLink(event.currentTarget));

  document.addEventListener('fullscreenchange', () => {
    if (document.fullscreenElement) {
      hasEnteredFullscreen = true;
      exitReported = false;
      if (state) refresh();
    } else if (hasEnteredFullscreen) {
      recordFullscreenExit();
    }
  });

  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'hidden' && hasEnteredFullscreen) {
      recordFullscreenExit();
    } else if (document.visibilityState === 'visible' && document.fullscreenElement) {
      exitReported = false;
    }
  });

  window.addEventListener('blur', () => {
    if (hasEnteredFullscreen && document.fullscreenElement) recordFullscreenExit();
  });

  window.addEventListener('focus', () => {
    if (document.fullscreenElement) exitReported = false;
  });

  window.addEventListener('pagehide', () => {
    if (!requireFullscreen || host || !hasEnteredFullscreen || !isLiveGame() || exitReported || exitInFlight) return;

    exitReported = true;
    const payload = new URLSearchParams({ _token: csrf });
    const sent = navigator.sendBeacon
      ? navigator.sendBeacon(cfg.fullscreenExitUrl, payload)
      : false;

    if (!sent) {
      fetch(cfg.fullscreenExitUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': csrf },
        body: payload.toString(),
        keepalive: true
      }).catch(() => {});
    }
  });

  installKeyboardLock();

  document.getElementById('sound-toggle')?.addEventListener('click', event => {
    sound = !sound;
    event.currentTarget.textContent = sound ? '🔊 Sonido' : '🔇 Silenciado';
    if (sound) sfx('start');
  });

  if (!host && requireFullscreen && document.fullscreenElement) hasEnteredFullscreen = true;

  refresh();
  schedulePoll();
  window.addEventListener('beforeunload', () => {
    clearTimeout(poller);
    clearInterval(timer);
  });
})();
