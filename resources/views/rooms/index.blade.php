@extends('layouts.app')

@section('title', 'Salas públicas | Learn Kumon')

@section('content')
<div class="workspace-page">
    <nav class="workspace-breadcrumb" aria-label="Ruta de navegación">
        <a href="{{ route('dashboard') }}">Panel</a><span>/</span><strong>Salas públicas</strong>
    </nav>
    <header class="workspace-heading">
        <div class="workspace-heading-copy">
            <span class="eyebrow">JUEGA CON TU GRUPO</span>
            <h1>Salas públicas</h1>
            <p>Encuentra una partida abierta y únete con un solo clic.</p>
        </div>
        <div class="workspace-heading-actions">
            @auth<a class="btn btn-primary" href="{{ route('rooms.create') }}">＋ Crear mi sala</a>
            @else<a class="btn btn-secondary" href="{{ route('login') }}">Ingresar para crear una sala</a>@endauth
        </div>
    </header>

    <div class="public-rooms-note">
        <span>🌎</span>
        <div><strong>Partidas abiertas</strong><small>Las salas privadas no aparecen aquí. Para entrar a una privada necesitas el enlace o el código de invitación.</small></div>
    </div>

    <div class="room-grid">
        @forelse ($rooms as $room)
            <article class="public-room-card room-discovery-card">
                <div class="room-discovery-top">
                    <span class="pill pill-green"><i></i> ESPERANDO JUGADORES</span>
                    <span class="room-discovery-code">{{ $room->code }}</span>
                </div>
                <div class="room-discovery-icon">🎮</div>
                <h3>{{ $room->title }}</h3>
                <p class="room-discovery-quiz">{{ $room->quiz->title }}</p>
                <div class="room-discovery-meta">
                    <span>👥 {{ $room->participants_count }} / {{ $room->max_players }}</span>
                    <span>🎙️ {{ $room->host->name }}</span>
                </div>
                <a class="btn btn-primary btn-block" href="{{ route('rooms.show', $room->code) }}">Ver sala y unirme →</a>
            </article>
        @empty
            <div class="empty-state public-rooms-empty">
                <span>🌎</span>
                <h3>Por ahora no hay salas abiertas</h3>
                <p>Cuando un anfitrión cree una sala pública, aparecerá aquí.</p>
                @auth<a class="btn btn-primary" href="{{ route('rooms.create') }}">Crear la primera sala</a>@endauth
            </div>
        @endforelse
    </div>
    @if ($rooms->hasPages())
        {{ $rooms->links('vendor.pagination.learn-kumon') }}
    @endif
</div>
@endsection