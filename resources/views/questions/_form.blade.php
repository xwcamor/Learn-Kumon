@php
$rawSavedOptions = old('options', isset($question) ? $question->options->pluck('option_text')->all() : ['', '', '', '']);
$rawSavedOptions = is_array($rawSavedOptions) ? $rawSavedOptions : [];
$savedOptions = array_map(static function ($option): string {
    if (is_array($option)) {
        $option = $option['text'] ?? '';
    }

    return is_scalar($option) ? (string) $option : '';
}, $rawSavedOptions);
$savedOptions = array_slice(array_pad(array_values($savedOptions), 2, ''), 0, 6);

$rawSavedCorrect = old('correct', isset($question)
    ? $question->options->filter(fn ($option) => $option->is_correct)->keys()->map(fn ($value) => (string) $value)->all()
    : []);
$rawSavedCorrect = is_array($rawSavedCorrect) ? $rawSavedCorrect : [];
$savedCorrect = array_values(array_unique(array_map('strval', $rawSavedCorrect)));
@endphp
<label>Categoría<input name="category" maxlength="100" value="{{ old('category',$question->category ?? 'General') }}"></label>
<label>Enunciado<textarea name="question_text" rows="3" required maxlength="2000">{{ old('question_text',$question->question_text ?? '') }}</textarea></label>
<div class="two-col-fields"><label>Tipo de pregunta<select name="question_type" id="question-type"><option value="single_choice" @selected(old('question_type',$question->question_type ?? 'single_choice')==='single_choice')>Una respuesta correcta</option><option value="multiple_choice" @selected(old('question_type',$question->question_type ?? '')==='multiple_choice')>Varias respuestas correctas</option><option value="true_false" @selected(old('question_type',$question->question_type ?? '')==='true_false')>Verdadero / Falso</option></select></label><label>Tiempo individual<select name="time_limit_seconds"><option value="">Usar tiempo del cuestionario</option>@foreach([5,10,15,20,30,60,120] as $s)<option value="{{ $s }}" @selected((string)old('time_limit_seconds',$question->time_limit_seconds ?? '')===(string)$s)>{{ $s }} segundos</option>@endforeach</select></label></div>
<div class="options-editor-head"><div><h3>Alternativas</h3><p class="muted" id="correct-help">Marca la respuesta correcta.</p></div><span class="pill pill-purple" id="option-counter">0 / 6</span></div>
<div id="options-editor" class="options-editor" data-correct='@json($savedCorrect)'>
@foreach($savedOptions as $index=>$text)<div class="option-edit-row" data-option-row><span class="option-color option-color-{{ $index%4 }}">{{ chr(65+$index) }}</span><input type="text" name="options[{{ $index }}][text]" value="{{ $text }}" maxlength="500" placeholder="Alternativa {{ $index+1 }}" data-option-text required><label class="correct-toggle"><input class="correct-radio" type="radio" name="correct_single" value="{{ $index }}"><input class="correct-check" type="checkbox" name="correct[]" value="{{ $index }}"><span class="correct-mark">✓</span></label><button type="button" class="remove-option" data-remove-option aria-label="Eliminar">×</button></div>@endforeach
</div><button class="btn btn-outline btn-sm" type="button" id="add-option">＋ Agregar alternativa</button><p class="helper-text">Entre 2 y 6 alternativas. Revisa que la longitud de la respuesta no dé pistas.</p>
<section class="question-media-editor">
    <div class="workspace-section-kicker">MULTIMEDIA</div>
    <h3>Contenido visual y audiovisual</h3>
    <p class="helper-text">Agrega una imagen, un audio o un fragmento de YouTube para enriquecer esta pregunta.</p>

    <label>Imagen de la pregunta <span>JPG, PNG o WebP · Máximo 5 MB</span>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
    </label>
    @if(isset($question) && $question->image_path)
        <div class="question-media-current">
            <img src="{{ asset($question->image_path) }}" alt="Imagen actual de la pregunta">
            <label><input type="checkbox" name="remove_image" value="1"> Quitar imagen actual</label>
        </div>
    @endif

    <label>Audio de la pregunta <span>MP3, WAV, OGG, M4A o AAC · Máximo 10 MB</span>
        <input type="file" name="audio" accept="audio/mpeg,audio/wav,audio/ogg,audio/mp4,audio/aac">
    </label>
    @if(isset($question) && $question->audio_path)
        <div class="question-media-current">
            <audio controls preload="metadata" src="{{ asset($question->audio_path) }}"></audio>
            <label><input type="checkbox" name="remove_audio" value="1"> Quitar audio actual</label>
        </div>
    @endif

    <label>Enlace de YouTube <span>Opcional</span>
        <input type="url" name="youtube_url" maxlength="500" value="{{ old('youtube_url', isset($question) && $question->youtube_video_id ? 'https://www.youtube.com/watch?v='.$question->youtube_video_id : '') }}" placeholder="https://www.youtube.com/watch?v=...">
    </label>
    <div class="two-col-fields">
        <label>Iniciar en (segundos)
            <input type="number" name="youtube_start_seconds" min="0" max="86400" value="{{ old('youtube_start_seconds', $question->youtube_start_seconds ?? 0) }}">
        </label>
        <label>Terminar en (segundos)
            <input type="number" name="youtube_end_seconds" min="1" max="86400" value="{{ old('youtube_end_seconds', $question->youtube_end_seconds ?? '') }}" placeholder="Hasta el final">
        </label>
    </div>
    @error('image')<span class="field-error">{{ $message }}</span>@enderror
    @error('audio')<span class="field-error">{{ $message }}</span>@enderror
    @error('youtube_url')<span class="field-error">{{ $message }}</span>@enderror
    @error('youtube_end_seconds')<span class="field-error">{{ $message }}</span>@enderror
</section>
<label>Explicación después de responder<textarea name="explanation" rows="2" maxlength="2000">{{ old('explanation',$question->explanation ?? '') }}</textarea></label>
<div class="form-actions"><a class="btn btn-ghost" href="{{ route('quizzes.edit',$quiz ?? $question->quiz) }}">Cancelar</a><button class="btn btn-primary">Guardar pregunta ✓</button></div>
<script>
(()=>{const editor=document.getElementById('options-editor');if(!editor)return;const type=document.getElementById('question-type'),add=document.getElementById('add-option'),counter=document.getElementById('option-counter'),help=document.getElementById('correct-help');const initial=JSON.parse(editor.dataset.correct||'[]');const rows=()=>Array.from(editor.querySelectorAll('[data-option-row]'));const colors=['option-color-0','option-color-1','option-color-2','option-color-3'];function sync(){const kind=type.value;rows().forEach((row,i)=>{row.querySelector('.option-color').textContent=String.fromCharCode(65+i);row.querySelector('.option-color').className='option-color '+colors[i%4];const input=row.querySelector('[data-option-text]');input.name='options['+i+'][text]';const radio=row.querySelector('.correct-radio'),check=row.querySelector('.correct-check');radio.value=i;check.value=i;radio.style.display=kind==='multiple_choice'?'none':'inline-block';check.style.display=kind==='multiple_choice'?'inline-block':'none';row.querySelector('[data-remove-option]').disabled=rows().length<=2||kind==='true_false';});add.disabled=rows().length>=6||kind==='true_false';counter.textContent=rows().length+' / 6';help.textContent=kind==='multiple_choice'?'Marca todas las correctas.':'Marca una única respuesta correcta.';const warn=document.getElementById('length-bias-warning');if(warn)warn.hidden=true;}function addRow(text=''){let i=rows().length;const row=document.createElement('div');row.className='option-edit-row';row.setAttribute('data-option-row','');row.innerHTML='<span class="option-color '+colors[i%4]+'">'+String.fromCharCode(65+i)+'</span><input type="text" name="options['+i+'][text]" maxlength="500" placeholder="Alternativa '+(i+1)+'" data-option-text required><label class="correct-toggle"><input class="correct-radio" type="radio" name="correct_single" value="'+i+'"><input class="correct-check" type="checkbox" name="correct[]" value="'+i+'"><span class="correct-mark">✓</span></label><button class="remove-option" type="button" data-remove-option>×</button>';row.querySelector('input[data-option-text]').value=text;editor.appendChild(row);sync();}add.addEventListener('click',()=>addRow());editor.addEventListener('click',e=>{if(e.target.closest('[data-remove-option]')&&rows().length>2){e.target.closest('[data-option-row]').remove();sync();}});type.addEventListener('change',()=>{if(type.value==='true_false'){while(rows().length<2)addRow();while(rows().length>2)rows().at(-1).remove();rows()[0].querySelector('[data-option-text]').value='Verdadero';rows()[1].querySelector('[data-option-text]').value='Falso';}sync();});const form=editor.closest('form');form.addEventListener('submit',e=>{const current=rows();const kind=type.value;const hasEmptyOption=current.some(r=>!r.querySelector('[data-option-text]').value.trim());const selected=kind==='multiple_choice'?editor.querySelectorAll('.correct-check:checked').length:editor.querySelectorAll('.correct-radio:checked').length;const validCount=current.length>=2&&current.length<=6&&(kind!=='true_false'||current.length===2);const validCorrect=kind==='multiple_choice'?selected>=2:selected===1;if(hasEmptyOption||!validCount){e.preventDefault();alert(kind==='true_false'?'Verdadero/Falso debe tener exactamente dos alternativas.':'Completa entre dos y seis alternativas.');return;}if(!validCorrect){e.preventDefault();alert(kind==='multiple_choice'?'Selecciona al menos dos respuestas correctas.':'Marca exactamente una respuesta correcta.');return;}if(kind==='single_choice'){const choice=editor.querySelector('.correct-radio:checked');if(choice){const hidden=document.createElement('input');hidden.type='hidden';hidden.name='correct[]';hidden.value=choice.value;form.appendChild(hidden);}}});initial.forEach(v=>{const selector=type.value==='multiple_choice'?'.correct-check[value="'+v+'"]':'.correct-radio[value="'+v+'"]';const input=editor.querySelector(selector);if(input)input.checked=true;});if(type.value==='true_false'&&rows().length===2){rows()[0].querySelector('[data-option-text]').value='Verdadero';rows()[1].querySelector('[data-option-text]').value='Falso';}sync();})();
</script>
