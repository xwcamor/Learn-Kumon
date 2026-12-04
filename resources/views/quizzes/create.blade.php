@extends('layouts.app')

@section('title', 'Nuevo cuestionario | Learn Kumon')

@section('content')
<div class="workspace-page">
    <nav class="workspace-breadcrumb" aria-label="Ruta de navegación">
        <a href="{{ route('dashboard') }}">Panel</a><span>/</span>
        <a href="{{ route('quizzes.index') }}">Cuestionarios</a><span>/</span><strong>Nuevo</strong>
    </nav>

    <header class="workspace-heading">
        <div class="workspace-heading-copy">
            <span class="eyebrow">NUEVO CONTENIDO</span>
            <h1>Crear cuestionario</h1>
            <p>Primero define el tema y las reglas. Después podrás agregar preguntas manualmente o con ayuda de IA.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('quizzes.index') }}">Volver a biblioteca</a>
    </header>

    <form enctype="multipart/form-data" class="workspace-panel form-wide workspace-form quiz-create-form" method="POST" action="{{ route('quizzes.store') }}">
        @csrf
        <div class="workspace-panel-heading">
            <div>
                <span class="workspace-section-kicker">01 · INFORMACIÓN GENERAL</span>
                <h2>Datos del cuestionario</h2>
                <p>Estos datos se mostrarán en tu biblioteca y al preparar una sala.</p>
            </div>
            <span class="workspace-panel-icon">▤</span>
        </div>

        <div class="workspace-field">
            <label for="quiz-title">Nombre del cuestionario</label>
            <input id="quiz-title" name="title" maxlength="160" value="{{ old('title') }}" required placeholder="Ej. Fundamentos de redes">
            @error('title')<span class="field-error">{{ $message }}</span>@enderror
        </div>
        <div class="workspace-field">
            <label for="quiz-description">Descripción <span>Opcional</span></label>
            <textarea id="quiz-description" name="description" rows="3" maxlength="2000" placeholder="Temas, competencias o alcance de la evaluación...">{{ old('description') }}</textarea>
            @error('description')<span class="field-error">{{ $message }}</span>@enderror
        </div>
        <div class="workspace-field quiz-background-field">
            <label for="quiz-background">Fondo del cuestionario <span>Opcional · JPG, PNG o WebP · Máximo 5 MB</span></label>
            <input id="quiz-background" type="file" name="background" accept="image/jpeg,image/png,image/webp">
            @error('background')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="workspace-field quiz-create-time">
            <label for="time-limit">Tiempo predeterminado por pregunta</label>
            <select id="time-limit" name="time_limit_seconds">
                @foreach ([5, 10, 15, 20, 30, 60, 120] as $seconds)
                    <option value="{{ $seconds }}" @selected(old('time_limit_seconds', 20) == $seconds)>{{ $seconds }} segundos</option>
                @endforeach
            </select>
        </div>

        <div class="workspace-check-list">
            <label class="workspace-check-row">
                <input type="checkbox" name="randomize_questions" value="1" @checked(old('randomize_questions', true))>
                <span><strong>Mezclar preguntas</strong><small>Cada sala recibe un orden aleatorio.</small></span>
            </label>
            <label class="workspace-check-row">
                <input type="checkbox" name="randomize_answers" value="1" @checked(old('randomize_answers', true))>
                <span><strong>Mezclar alternativas</strong><small>Reduce pistas por la posición de las respuestas.</small></span>
            </label>
        </div>
        <div class="workspace-form-submit">
            <a class="btn btn-secondary" href="{{ route('quizzes.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit">Crear y agregar preguntas <span>→</span></button>
        </div>
    </form>
</div>
@endsection