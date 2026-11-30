<details class="ai-question-builder" @if ($errors->has('questions_json')) open @endif>
    <summary class="ai-question-builder-summary">
        <span class="ai-builder-mark">✦</span>
        <span class="ai-builder-summary-copy">
            <strong>Crear preguntas con IA</strong>
            <small>Genera un prompt, pega el JSON y agrega todas las preguntas de una vez.</small>
        </span>
        <span class="ai-builder-expand">Abrir asistente ↓</span>
    </summary>

    <div class="ai-question-builder-body">
        <div class="ai-builder-steps">
            <span class="ai-builder-step active"><b>1</b> Preparar prompt</span>
            <span class="ai-builder-step"><b>2</b> Generar en tu IA</span>
            <span class="ai-builder-step"><b>3</b> Importar preguntas</span>
        </div>

        <div class="ai-builder-config">
            <div class="ai-field ai-field-wide">
                <label for="ai-topic">Tema principal</label>
                <input id="ai-topic" type="text" maxlength="160" value="{{ $quiz->title }}" placeholder="Ej. Redes y conectividad">
            </div>
            <div class="ai-field ai-field-wide">
                <label for="ai-scope">Subtemas o indicaciones <span>Opcional</span></label>
                <textarea id="ai-scope" rows="2" maxlength="1000" placeholder="Ej. Direccionamiento IPv4, DNS, DHCP, comandos de diagnóstico...">{{ $quiz->description }}</textarea>
            </div>
            <div class="ai-field">
                <label for="ai-count">Cantidad</label>
                <select id="ai-count">
                    <option value="5">5 preguntas</option>
                    <option value="10" selected>10 preguntas</option>
                    <option value="15">15 preguntas</option>
                    <option value="20">20 preguntas</option>
                    <option value="30">30 preguntas</option>
                    <option value="40">40 preguntas</option>
                </select>
            </div>
            <div class="ai-field">
                <label for="ai-difficulty">Dificultad</label>
                <select id="ai-difficulty">
                    <option value="mixta" selected>Variada</option>
                    <option value="básica">Básica</option>
                    <option value="intermedia">Intermedia</option>
                    <option value="avanzada">Avanzada</option>
                </select>
            </div>
            <div class="ai-field">
                <label for="ai-type">Tipo de pregunta</label>
                <select id="ai-type">
                    <option value="single_choice" selected>Una respuesta correcta</option>
                    <option value="multiple_choice">Varias respuestas correctas</option>
                    <option value="mixed">Combinadas</option>
                </select>
            </div>
            <div class="ai-field">
                <label for="ai-options">Alternativas por pregunta</label>
                <select id="ai-options">
                    <option value="4" selected>4 alternativas</option>
                    <option value="6">6 alternativas</option>
                </select>
            </div>
        </div>

        <div class="ai-prompt-panel">
            <div class="ai-panel-heading">
                <div>
                    <strong>Prompt listo para copiar</strong>
                    <small>Pégalo en ChatGPT, Gemini, Claude u otra IA.</small>
                </div>
                <button class="btn btn-primary btn-sm" id="ai-copy-prompt" type="button">⧉ Copiar prompt</button>
            </div>
            <textarea id="ai-prompt-output" rows="10" readonly spellcheck="false"></textarea>
            <div class="ai-copy-status" id="ai-copy-status" role="status" aria-live="polite"></div>
        </div>

        <form method="POST" action="{{ route('questions.import-ai', $quiz) }}" class="ai-import-form">
            @csrf
            <div class="ai-panel-heading">
                <div>
                    <strong>Pega aquí la respuesta de la IA</strong>
                    <small>Debe ser el JSON completo, sin explicaciones ni bloques Markdown.</small>
                </div>
                <span class="ai-json-badge">{ } JSON</span>
            </div>
            <textarea
                name="questions_json"
                id="ai-questions-json"
                rows="9"
                maxlength="400000"
                spellcheck="false"
                placeholder='{"questions":[{"category":"Redes","question":"¿Qué función cumple DNS?","type":"single_choice","explanation":"DNS traduce nombres de dominio a direcciones IP.","options":[{"text":"Traduce nombres de dominio a IP","correct":true},{"text":"Asigna direcciones IP automáticamente","correct":false},{"text":"Cifra los archivos","correct":false},{"text":"Mide la velocidad de red","correct":false}]}]}'
                required>{{ old('questions_json') }}</textarea>
            @error('questions_json')
                <span class="field-error ai-json-error">{{ $message }}</span>
            @enderror
            <div class="ai-import-footer">
                <p>Las preguntas se guardan como borrador de contenido. Podrás revisarlas, corregirlas o eliminarlas antes de iniciar una partida.</p>
                <button class="btn btn-primary" type="submit">Importar preguntas <span>→</span></button>
            </div>
        </form>
    </div>
</details>

<script>
(() => {
    const promptOutput = document.getElementById('ai-prompt-output');
    const copyButton = document.getElementById('ai-copy-prompt');
    if (!promptOutput || !copyButton) return;

    const quizTitle = @json($quiz->title);
    const quizDescription = @json($quiz->description ?? '');
    const fields = {
        topic: document.getElementById('ai-topic'),
        scope: document.getElementById('ai-scope'),
        count: document.getElementById('ai-count'),
        difficulty: document.getElementById('ai-difficulty'),
        type: document.getElementById('ai-type'),
        options: document.getElementById('ai-options')
    };
    const status = document.getElementById('ai-copy-status');

    function buildPrompt() {
        const typeInstruction = fields.type.value === 'single_choice'
            ? 'Todas deben ser de tipo single_choice y tener exactamente una alternativa correcta.'
            : fields.type.value === 'multiple_choice'
                ? 'Todas deben ser de tipo multiple_choice y tener al menos dos alternativas correctas.'
                : 'Combina preguntas single_choice (una correcta) y multiple_choice (al menos dos correctas).';

        const topic = fields.topic.value.trim() || quizTitle;
        const scope = fields.scope.value.trim() || quizDescription || 'Desarrolla los conceptos esenciales del tema.';
        const options = Number(fields.options.value);
        const count = Number(fields.count.value);

        return [
            'Actúa como especialista en diseño de evaluaciones técnicas y docente experto.',
            '',
            'Crea exactamente ' + count + ' preguntas originales para un cuestionario de evaluación.',
            'TEMA: ' + topic,
            'ALCANCE / SUBTEMAS: ' + scope,
            'DIFICULTAD: ' + fields.difficulty.value + '.',
            'ALTERNATIVAS: exactamente ' + options + ' por pregunta.',
            typeInstruction,
            '',
            'REGLAS DE CALIDAD:',
            '- Evalúa comprensión y aplicación, no solo memorización. Incluye situaciones prácticas cuando corresponda.',
            '- Cada enunciado debe ser claro, autónomo y tener una sola interpretación.',
            '- Las alternativas incorrectas deben ser plausibles, técnicamente coherentes y del mismo nivel de detalle que la correcta.',
            '- No hagas que la respuesta correcta sea sistemáticamente la más larga, más específica o la única redactada de forma distinta.',
            '- Distribuye la posición de la respuesta correcta sin patrones previsibles.',
            '- No repitas preguntas, conceptos ni alternativas.',
            '- Evita datos inventados. Si un dato depende de una versión o contexto, indícalo en el enunciado.',
            '- Escribe una explicación breve que justifique la respuesta correcta.',
            '- Usa español claro y vocabulario apropiado para estudiantes técnicos.',
            '',
            'FORMATO DE RESPUESTA OBLIGATORIO:',
            'Devuelve únicamente un objeto JSON válido. No agregues introducción, comentarios, Markdown ni bloques con triple acento.',
            'Usa exactamente esta estructura:',
            JSON.stringify({
                questions: [{
                    category: 'Categoría o subtema',
                    question: 'Enunciado completo de la pregunta',
                    type: fields.type.value === 'mixed' ? 'single_choice' : fields.type.value,
                    explanation: 'Explicación breve de por qué la respuesta es correcta.',
                    options: Array.from({ length: options }, (_, index) => ({
                        text: 'Texto de alternativa ' + (index + 1),
                        correct: fields.type.value === 'multiple_choice' ? index < 2 : index === 1
                    }))
                }]
            }, null, 2),
            '',
            'IMPORTANTE: "correct" debe ser el booleano true o false, no texto. Cada pregunta debe incluir sus ' + options + ' alternativas. No añadas campos distintos a los indicados. Incluye exactamente ' + count + ' preguntas dentro de "questions".'
        ].join('\n');
    }

    copyButton.addEventListener('click', async () => {
        promptOutput.value = buildPrompt();
        try {
            await navigator.clipboard.writeText(promptOutput.value);
            status.textContent = 'Prompt copiado. Pégalo en tu herramienta de IA.';
            status.classList.add('is-success');
        } catch (error) {
            promptOutput.focus();
            promptOutput.select();
            const copied = document.execCommand('copy');
            status.textContent = copied
                ? 'Prompt copiado. Pégalo en tu herramienta de IA.'
                : 'Selecciona el texto y cópialo manualmente.';
            status.classList.toggle('is-success', copied);
        }
    });

    Object.values(fields).forEach(field => field.addEventListener('change', () => {
        promptOutput.value = buildPrompt();
        status.textContent = 'Prompt actualizado. Pulsa «Copiar prompt» para copiarlo.';
        status.classList.remove('is-success');
    }));
    [fields.topic, fields.scope].forEach(field => field.addEventListener('input', () => {
        promptOutput.value = buildPrompt();
        status.textContent = 'Prompt actualizado. Pulsa «Copiar prompt» para copiarlo.';
        status.classList.remove('is-success');
    }));

    promptOutput.value = buildPrompt();
})();
</script>
