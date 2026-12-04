@extends('layouts.app')

@section('title', 'Mis salas | Learn Kumon')

@section('content')
<div class="workspace-page">
    <nav class="workspace-breadcrumb" aria-label="Ruta de navegación">
        <a href="{{ route('dashboard') }}">Panel</a><span>/</span><strong>Mis salas</strong>
    </nav>
    <header class="workspace-heading">
        <div class="workspace-heading-copy">
            <span class="eyebrow">GESTIÓN DE ACTIVIDADES</span>
            <h1>Mis salas</h1>
            <p>Administra partidas y evaluaciones creadas. Para conservar las notas, las salas se archivan en lugar de borrarse definitivamente.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('rooms.create') }}">＋ Crear sala</a>
    </header>
    <section class="workspace-panel">
        <div class="workspace-panel-heading">
            <div>
                <span class="workspace-section-kicker">HISTORIAL OPERATIVO</span>
                <h2>Salas activas y finalizadas</h2>
                <p>Las evaluaciones también se administran desde Exámenes y calificaciones.</p>
            </div>
            <span class="audit-count">{{ $rooms->total() }} salas</span>
        </div>
        <div class="exam-results-table-wrap">
            <table class="exam-results-table">
                <thead><tr><th>Sala</th><th>Tipo</th><th>Cuestionario</th><th>Participantes</th><th>Estado</th><th>Creada</th><th>Acciones</th></tr></thead>
                <tbody>
                @forelse ($rooms as $room)
                    <tr>
                        <td><strong>{{ $room->title }}</strong><small style="display:block">Código {{ $room->code }}</small></td>
                        <td>{{ $room->mode === 'exam' ? 'Examen' : 'Partida' }}</td>
                        <td>{{ $room->quiz?->title ?? 'Cuestionario no disponible' }}</td>
                        <td>{{ $room->participants_count }}</td>
                        <td><span class="status-pill {{ $room->status === 'finished' ? 'status-published' : 'status-draft' }}">{{ $room->status === 'finished' ? 'Finalizada' : ($room->status === 'expired' ? 'Expirada' : ($room->status === 'running' ? 'En curso' : 'En espera')) }}</span></td>
                        <td>{{ $room->created_at?->copy()->timezone($timezone)->format('d/m/Y H:i') }}</td>
                        <td>
                            <div class="table-actions">
                                <a class="btn btn-secondary btn-sm" href="{{ route('rooms.show', $room->code) }}">Abrir</a>
                                @if ($room->mode === 'exam')
                                    <a class="btn btn-secondary btn-sm" href="{{ route('exams.results', $room->code) }}">Notas</a>
                                @endif
                                <details class="archive-details">
                                    <summary class="btn btn-danger-ghost btn-sm">Archivar</summary>
                                    <form method="POST" action="{{ route('archive.room', $room->code) }}" class="archive-form">
                                        @csrf
                                        <label>Motivo del archivo
                                            <textarea name="reason" rows="2" minlength="5" maxlength="1000" placeholder="Indica por qué se archiva esta sala..." required></textarea>
                                        </label>
                                        <button class="btn btn-danger-ghost btn-sm" type="submit">Confirmar archivo</button>
                                    </form>
                                </details>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Todavía no has creado salas.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $rooms->links('vendor.pagination.learn-kumon') }}
    </section>
</div>
@endsection
