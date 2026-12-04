@extends('layouts.app')

@section('title', 'Exámenes y calificaciones | Learn Kumon')

@section('content')
<div class="workspace-page">
    <nav class="workspace-breadcrumb" aria-label="Ruta de navegación">
        <a href="{{ route('dashboard') }}">Panel</a><span>/</span><strong>Exámenes y calificaciones</strong>
    </nav>

    <header class="workspace-heading">
        <div class="workspace-heading-copy">
            <span class="eyebrow">SEGUIMIENTO ACADÉMICO</span>
            <h1>Exámenes y calificaciones</h1>
            <p>Consulta los horarios, el avance de los alumnos y las notas de cada evaluación.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('rooms.create') }}">＋ Programar examen</a>
    </header>

    <section class="workspace-panel">
        <div class="workspace-panel-heading">
            <div>
                <span class="workspace-section-kicker">EVALUACIONES CREADAS</span>
                <h2>Historial de exámenes</h2>
                <p>El seguimiento muestra el avance de cada intento. Las notas son provisionales mientras el horario siga abierto.</p>
            </div>
        </div>

        <div class="exam-results-table-wrap">
            <table class="exam-results-table">
                <thead>
                    <tr>
                        <th>Examen</th>
                        <th>Cuestionario</th>
                        <th>Disponible desde</th>
                        <th>Disponible hasta</th>
                        <th>Alumnos</th>
                        <th>Nota máxima</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rooms as $room)
                        <tr>
                            <td>
                                <strong>{{ $room->title }}</strong>
                                <small style="display:block">Código {{ $room->code }}</small>
                            </td>
                            <td>{{ $room->quiz?->title ?? 'Cuestionario eliminado' }}</td>
                            <td>{{ $room->exam_opens_at?->copy()->timezone('America/Lima')->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>{{ $room->exam_closes_at?->copy()->timezone('America/Lima')->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>{{ $room->participants_count }}</td>
                            <td>{{ number_format((float) $room->grade_max, 2) }}</td>
                            <td>
                                <span class="status-pill {{ $room->exam_status_label === 'Cerrado' ? 'status-published' : ($room->exam_status_label === 'Disponible' ? 'status-published' : 'status-draft') }}">
                                    {{ $room->exam_status_label }}
                                </span>
                            </td>
                            <td>
                                <div class="workspace-heading-actions">
                                    <a class="btn btn-secondary btn-sm" href="{{ route('rooms.show', $room->code) }}">Abrir</a>
                                    <a class="btn btn-primary btn-sm" href="{{ route('exams.results', $room->code) }}">Ver notas</a>
                                    <details class="archive-details">
                                        <summary class="btn btn-danger-ghost btn-sm">Archivar</summary>
                                        <form method="POST" action="{{ route('archive.room', $room->code) }}" class="archive-form">
                                            @csrf
                                            <label>Motivo del archivo
                                                <textarea name="reason" rows="2" minlength="5" maxlength="1000" placeholder="Indica por qué se archiva este examen..." required></textarea>
                                            </label>
                                            <button class="btn btn-danger-ghost btn-sm" type="submit">Confirmar archivo</button>
                                        </form>
                                    </details>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8">Todavía no has programado exámenes.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($rooms->hasPages())
            <div class="workspace-pagination">{{ $rooms->links('vendor.pagination.learn-kumon') }}</div>
        @endif
    </section>
</div>
@endsection
