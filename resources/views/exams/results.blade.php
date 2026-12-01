@extends('layouts.app')

@section('title', 'Resultados del examen | Learn Fun')

@section('content')
<div class="workspace-page">
    <nav class="workspace-breadcrumb" aria-label="Ruta de navegación">
        <a href="{{ route('dashboard') }}">Panel</a><span>/</span>
        <strong>Resultados del examen</strong>
    </nav>

    <header class="workspace-heading">
        <div class="workspace-heading-copy">
            <span class="eyebrow">EVALUACIÓN FINALIZADA</span>
            <h1>{{ $room->title }}</h1>
            <p>{{ $room->quiz->title }} · Código {{ $room->code }}</p>
        </div>
        <div class="workspace-heading-actions">
            <a class="btn btn-secondary" href="{{ route('exams.export', $room->code) }}">↓ Exportar Excel (CSV)</a>
            <form method="POST" action="{{ route('exams.email-grades', $room->code) }}" onsubmit="return confirm('¿Enviar la nota por correo a todos los participantes del examen?')">
                @csrf
                <button class="btn btn-primary" type="submit">✉ Enviar notas por correo</button>
            </form>
        </div>
    </header>

    <div class="workspace-metrics">
        <div class="workspace-metric"><span class="workspace-metric-icon">👥</span><div><strong>{{ count($results) }}</strong><small>Participantes</small></div></div>
        <div class="workspace-metric"><span class="workspace-metric-icon">📝</span><div><strong>{{ count($room->question_order ?? []) }}</strong><small>Preguntas</small></div></div>
        <div class="workspace-metric"><span class="workspace-metric-icon">🎯</span><div><strong>{{ number_format((float) $room->grade_max, 2) }}</strong><small>Nota máxima</small></div></div>
    </div>

    <section class="workspace-panel exam-results-panel">
        <div class="workspace-panel-heading">
            <div><span class="workspace-section-kicker">REGISTRO DE CALIFICACIONES</span><h2>Notas de los participantes</h2><p>La nota se calcula proporcionalmente a las respuestas correctas.</p></div>
        </div>
        <div class="exam-results-table-wrap">
            <table class="exam-results-table">
                <thead><tr><th>#</th><th>Participante</th><th>Correo</th><th>Correctas</th><th>Incorrectas</th><th>Sin responder</th><th>Porcentaje</th><th>Nota</th><th>Estado</th></tr></thead>
                <tbody>
                @forelse($results as $result)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><strong>{{ $result['name'] }}</strong></td>
                        <td>{{ $result['email'] ?: 'Sin correo' }}</td>
                        <td class="exam-good">{{ $result['correct'] }}</td>
                        <td class="exam-bad">{{ $result['incorrect'] }}</td>
                        <td>{{ $result['unanswered'] }}</td>
                        <td>{{ number_format($result['percentage'], 2) }}%</td>
                        <td><strong class="exam-grade">{{ $result['disqualified'] ? 'ANULADO' : number_format($result['grade'], 2) . ' / ' . number_format($result['grade_max'], 2) }}</strong></td>
                        <td><span class="status-pill {{ $result['disqualified'] ? 'status-draft' : 'status-published' }}">{{ $result['disqualified'] ? 'Anulado' : 'Finalizado' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="9">No hay participantes registrados en este examen.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <p class="help-note">El archivo CSV se descarga con codificación compatible con Excel. Los correos se envían a la dirección asociada a la cuenta con la que cada alumno ingresó.</p>
    </section>
</div>
@endsection
