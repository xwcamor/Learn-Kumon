@extends('layouts.app')

@section('title', 'Cuestionarios | Learn Kumon')

@section('content')
<div class="workspace-page">
    <nav class="workspace-breadcrumb" aria-label="Ruta de navegación">
        <a href="{{ route('dashboard') }}">Panel</a><span>/</span><strong>Cuestionarios</strong>
    </nav>

    <header class="workspace-heading">
        <div class="workspace-heading-copy">
            <span class="eyebrow">TU BIBLIOTECA</span>
            <h1>Cuestionarios</h1>
            <p>Crea tus propios bancos, aprovecha recursos compartidos y comienza con una plantilla diferenciada.</p>
        </div>
        <div class="workspace-heading-actions">
            <a class="btn btn-primary" href="{{ route('quizzes.create') }}">＋ Nuevo cuestionario</a>
        </div>
    </header>

    <section class="workspace-panel" style="margin-bottom:24px">
        <div class="workspace-panel-heading">
            <div>
                <span class="workspace-section-kicker">PLANTILLAS BASE</span>
                <h2>Comienza con una estructura</h2>
                <p>Son dos plantillas reales, distintas de los bancos de demostración compartidos por la cuenta docente.</p>
            </div>
        </div>

        <div class="quiz-list">
            @foreach ($templates as $template)
                @php($isExamTemplate = $template->purpose === 'exam')
                <article class="quiz-card" style="border-left:5px solid {{ $isExamTemplate ? '#7c3aed' : '#0d9488' }};background:{{ $isExamTemplate ? '#faf7ff' : '#f0fdfa' }}">
                    <div class="quiz-card-icon" style="background:{{ $isExamTemplate ? '#ede9fe' : '#ccfbf1' }};color:{{ $isExamTemplate ? '#6d28d9' : '#0f766e' }}">
                        {{ $isExamTemplate ? '📝' : '🎯' }}
                    </div>
                    <div class="quiz-card-main">
                        <div class="quiz-card-title">
                            <h3>{{ $isExamTemplate ? 'Plantilla de examen' : 'Plantilla de quiz' }}</h3>
                            @if ($isExamTemplate)
                                <span class="pill pill-purple">EXAMEN</span>
                            @else
                                <span class="pill" style="background:#ccfbf1;color:#0f766e">QUIZ</span>
                            @endif
                            <span class="status-pill status-draft">Plantilla base</span>
                        </div>
                        <p>{{ $template->description }}</p>
                        <div class="quiz-meta">
                            <span>Estructura inicial vacía</span>
                            <span>Propiedad de la plantilla: cuenta docente de demostración</span>
                        </div>
                    </div>
                    <div class="quiz-card-actions">
                        <form method="POST" action="{{ route('quizzes.duplicate', $template) }}">
                            @csrf
                            <button class="btn btn-primary btn-sm" type="submit">
                                {{ $isExamTemplate ? 'Preparar examen' : 'Usar plantilla' }}
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    @if ($isManager)
        <section class="workspace-panel" style="margin-bottom:24px">
            <div class="workspace-panel-heading">
                <div>
                    <span class="workspace-section-kicker">RECURSOS COMPARTIDOS</span>
                    <h2>Bancos compartidos</h2>
                    <p>Estos cuestionarios son bancos compartidos de demostración. No son plantillas; puedes consultarlos y crear una copia propia para modificarlos.</p>
                </div>
                <span class="pill" style="background:#dbeafe;color:#1d4ed8">BANCO COMPARTIDO</span>
            </div>
            <div class="quiz-list">
                @foreach ($sharedQuizzes as $quiz)
                    <article class="quiz-card">
                        <div class="quiz-card-icon">▤</div>
                        <div class="quiz-card-main">
                            <div class="quiz-card-title">
                                <h3>{{ $quiz->title }}</h3>
                                @if ($quiz->purpose === 'exam')
                                    <span class="pill pill-purple">EXAMEN</span>
                                @else
                                    <span class="pill" style="background:#dbeafe;color:#1d4ed8">QUIZ</span>
                                @endif
                                <span class="status-pill status-published">Publicado</span>
                            </div>
                            <p>{{ $quiz->description ?: 'Banco de demostración compartido.' }}</p>
                            <div class="quiz-meta">
                                <span>{{ $quiz->questions_count }} preguntas</span>
                                <span>{{ $quiz->time_limit_seconds }} s por pregunta</span>
                                <span>Creado por {{ $quiz->user?->name ?? 'cuenta docente de demostración' }}</span>
                            </div>
                        </div>
                        <div class="quiz-card-actions">
                            <form method="POST" action="{{ route('quizzes.duplicate', $quiz) }}">
                                @csrf
                                <button class="btn btn-secondary btn-sm" type="submit">Crear mi copia</button>
                            </form>
                            @if ($quiz->purpose === 'exam')
                                <a class="btn btn-primary btn-sm" href="{{ route('rooms.create', ['quiz_id' => $quiz->id, 'mode' => 'exam']) }}">Programar examen</a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            @if ($sharedQuizzes->hasPages())
                {{ $sharedQuizzes->links('vendor.pagination.learn-kumon') }}
            @endif
        </section>
    @endif

    <section class="workspace-panel">
        <div class="workspace-panel-heading">
            <div>
                <span class="workspace-section-kicker">MI BIBLIOTECA</span>
                <h2>Mis cuestionarios</h2>
                <p>Contenido que has creado o duplicado y que puedes editar.</p>
            </div>
        </div>
        <div class="quiz-list">
            @forelse ($quizzes as $quiz)
                <article class="quiz-card">
                    <div class="quiz-card-icon">▤</div>
                    <div class="quiz-card-main">
                        <div class="quiz-card-title">
                            <h3>{{ $quiz->title }}</h3>
                            @if ($quiz->purpose === 'exam')
                                <span class="pill pill-purple">BANCO PARA EXAMEN</span>
                            @else
                                <span class="pill" style="background:#dbeafe;color:#1d4ed8">QUIZ</span>
                            @endif
                            @if ($quiz->is_published)
                                <span class="status-pill status-published">Publicado</span>
                            @else
                                <span class="status-pill status-draft">Borrador</span>
                            @endif
                        </div>
                        <p>{{ $quiz->description ?: 'Sin descripción' }}</p>
                        <div class="quiz-meta">
                            <span>{{ $quiz->questions_count }} preguntas</span>
                            <span>{{ $quiz->time_limit_seconds }} s por pregunta</span>
                            @if ($quiz->is_published)
                                <span>Editable después de publicar</span>
                            @endif
                        </div>
                    </div>
                    <div class="quiz-card-actions">
                        <a class="btn btn-secondary btn-sm" href="{{ route('quizzes.edit', $quiz) }}">
                            {{ $quiz->is_published ? 'Editar' : 'Editar borrador' }}
                        </a>
                        <details class="archive-details">
                            <summary class="btn btn-danger-ghost btn-sm">Archivar</summary>
                            <form method="POST" action="{{ route('archive.quiz', $quiz) }}" class="archive-form">
                                @csrf
                                <label>Motivo del archivo
                                    <textarea name="reason" rows="2" minlength="5" maxlength="1000" placeholder="Indica por qué archivas este cuestionario..." required></textarea>
                                </label>
                                <button class="btn btn-danger-ghost btn-sm" type="submit">Confirmar archivo</button>
                            </form>
                        </details>
                        @if ($isManager && $quiz->is_published && $quiz->questions_count > 0)
                            @if ($quiz->purpose === 'exam')
                                <a class="btn btn-primary btn-sm" href="{{ route('rooms.create', ['quiz_id' => $quiz->id, 'mode' => 'exam']) }}">Programar examen</a>
                            @else
                                <a class="btn btn-primary btn-sm" href="{{ route('rooms.create', ['quiz_id' => $quiz->id]) }}">Crear sala</a>
                            @endif
                        @endif
                    </div>
                </article>
            @empty
                <div class="empty-state">
                    <span>▤</span>
                    <h3>Aún no tienes cuestionarios propios</h3>
                    <p>Duplica una plantilla o crea un nuevo cuestionario para comenzar.</p>
                    <a class="btn btn-primary" href="{{ route('quizzes.create') }}">Crear cuestionario</a>
                </div>
            @endforelse
        </div>
        @if ($quizzes->hasPages())
            {{ $quizzes->links('vendor.pagination.learn-kumon') }}
        @endif
    </section>
</div>
@endsection
