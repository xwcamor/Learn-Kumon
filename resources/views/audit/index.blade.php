@extends('layouts.app')

@section('title', 'Auditoría | Learn Kumon')

@section('content')
<div class="workspace-page">
    <nav class="workspace-breadcrumb" aria-label="Ruta de navegación">
        <a href="{{ route('dashboard') }}">Panel</a><span>/</span><strong>Auditoría</strong>
    </nav>
    <header class="workspace-heading">
        <div class="workspace-heading-copy">
            <span class="eyebrow">TRAZABILIDAD</span>
            <h1>Registro de actividad</h1>
            <p>Historial de cambios administrativos. Las fechas se muestran en tu zona horaria: {{ $timezone }}.</p>
        </div>
        <span class="pill">REGISTRO DE SOLO LECTURA</span>
    </header>

    <section class="workspace-panel">
        <div class="workspace-panel-heading">
            <div>
                <span class="workspace-section-kicker">EVENTOS REGISTRADOS</span>
                <h2>Actividad reciente</h2>
                <p>Se registran creaciones, cambios de programación, cambios de perfil, archivos y restauraciones.</p>
            </div>
            <strong class="audit-count">{{ $logs->total() }} eventos</strong>
        </div>
        <div class="audit-list">
            @forelse ($logs as $log)
                <article class="audit-item">
                    <div class="audit-marker">{{ $log->action === 'quiz.archived' || $log->action === 'exam.archived' || $log->action === 'room.archived' ? '−' : '✓' }}</div>
                    <div class="audit-main">
                        <div class="audit-heading">
                            <strong>{{ $log->subject_name ?: $log->subject_type }}</strong>
                            <span class="audit-action">{{ str_replace(['.', '_'], [' / ', ' '], $log->action) }}</span>
                        </div>
                        <p>{{ $log->description ?: 'Actividad registrada.' }}</p>
                        @if ($log->reason)
                            <p class="audit-reason"><strong>Motivo:</strong> {{ $log->reason }}</p>
                        @endif
                        <small>{{ $log->actor_name ?: 'Cuenta eliminada' }} · {{ $log->actor_email ?: '—' }}</small>
                    </div>
                    <time class="audit-time" datetime="{{ $log->created_at }}">{{ \Illuminate\Support\Carbon::parse($log->created_at, 'UTC')->timezone($timezone)->format('d/m/Y H:i:s') }}</time>
                </article>
            @empty
                <div class="empty-state">
                    <span>◎</span>
                    <h3>Aún no hay actividad registrada</h3>
                    <p>Los cambios administrativos aparecerán aquí.</p>
                </div>
            @endforelse
        </div>
        {{ $logs->links('vendor.pagination.learn-kumon') }}
    </section>
</div>
@endsection
