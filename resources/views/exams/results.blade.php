@extends('layouts.app')

@section('title', 'Resultados del examen | Learn Kumon')

@section('content')
<div class="workspace-page">
    <nav class="workspace-breadcrumb" aria-label="Ruta de navegación">
        <a href="{{ route('dashboard') }}">Panel</a><span>/</span>
        <strong>Resultados del examen</strong>
    </nav>

    <header class="workspace-heading">
        <div class="workspace-heading-copy">
            <span class="eyebrow">{{ $isFinished ? 'EXAMEN CERRADO' : 'SEGUIMIENTO EN CURSO' }}</span>
            <h1>{{ $room->title }}</h1>
            <p>{{ $room->quiz->title }} · Código {{ $room->code }}</p>
            <p>Disponible: {{ $room->exam_opens_at?->copy()->timezone('America/Lima')->format('d/m/Y H:i') }} a {{ $room->exam_closes_at?->copy()->timezone('America/Lima')->format('d/m/Y H:i') }} · Zona horaria Lima</p>
        </div>
        <div class="workspace-heading-actions">
            <a class="btn btn-secondary" href="{{ route('exams.export', $room->code) }}">↓ Exportar Excel (CSV)</a>
            @if ($isFinished)
                <form method="POST" action="{{ route('exams.email-grades', $room->code) }}" onsubmit="return confirm('¿Enviar la nota por correo a todos los participantes del examen?')">
                    @csrf
                    <button class="btn btn-primary" type="submit">✉ Enviar notas por correo</button>
                </form>
            @else
                <span class="status-pill status-draft">Notas provisionales</span>
            @endif
        </div>
    </header>

    <div class="workspace-metrics">
        <div class="workspace-metric"><span class="workspace-metric-icon">👥</span><div><strong>{{ count($results) }}</strong><small>Participantes</small></div></div>
        <div class="workspace-metric"><span class="workspace-metric-icon">📝</span><div><strong>{{ count($room->question_order ?? []) }}</strong><small>Preguntas</small></div></div>
        <div class="workspace-metric"><span class="workspace-metric-icon">🎯</span><div><strong>{{ number_format((float) $room->grade_max, 2) }}</strong><small>Nota máxima</small></div></div>
    </div>

    <section class="workspace-panel exam-results-panel">
        <div class="workspace-panel-heading">
            <div><span class="workspace-section-kicker">REGISTRO DE CALIFICACIONES</span><h2>Notas de los participantes</h2><p>La nota mostrada es la más alta de los intentos permitidos para cada alumno. {{ $isFinished ? 'El examen está cerrado.' : 'Los valores se actualizan al recargar mientras el examen siga abierto.' }}</p></div>
        </div>
        <div class="exam-results-table-wrap">
            <table class="exam-results-table">
                <thead><tr><th>#</th><th>Participante</th><th>Correo</th><th>Correctas</th><th>Incorrectas</th><th>Sin responder</th><th>Porcentaje</th><th>Mejor nota</th><th>Intento elegido</th><th>Intentos usados</th><th>Entrega</th></tr></thead>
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
                        <td>{{ $result['attempt_number'] }}</td>
                        <td>{{ $result['attempts_count'] }} / {{ $result['attempt_limit'] }}</td>
                        <td><span class="status-pill {{ $result['disqualified'] ? 'status-draft' : ($result['submitted'] ? 'status-published' : 'status-draft') }}">{{ $result['status'] }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="11">No hay participantes registrados en este examen.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <p class="help-note">El acta conserva una fila por alumno y toma su intento con mayor nota. El número de intento elegido y el total de intentos usados quedan registrados. Los alumnos sin entrega antes del cierre se califican con las respuestas registradas; las restantes cuentan como sin responder.</p>
    </section>
</div>
@if (! $isFinished)
    <script>
        window.setTimeout(() => window.location.reload(), 10000);
    </script>
@endif
@endsection
