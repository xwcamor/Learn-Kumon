@extends('layouts.app')

@section('title', $room->title . ' | Learn Kumon')

@section('content')
    <div id="game-app"
        class="game-shell"
        data-room-code="{{ $room->code }}"
        data-mode="{{ $room->mode }}"
        data-background-url="{{ $room->quiz->background_path ? asset($room->quiz->background_path) : '' }}"
        data-exam-results-url="{{ route('exams.results', $room->code) }}"
        data-exam-schedule-url="{{ route('exams.schedule', $room->code) }}"
        data-join-url="{{ route('rooms.join') }}"
        data-quiz-edit-url="{{ route('quizzes.edit', $room->quiz_id) }}"
        data-can-edit-quiz="{{ $canEditQuiz ? '1' : '0' }}"
        data-is-host="{{ $isHost ? '1' : '0' }}"
        data-lock-keyboard="{{ $room->lock_keyboard ? '1' : '0' }}"
        data-require-fullscreen="{{ $room->require_fullscreen ? '1' : '0' }}"
        data-fullscreen-exit-limit="{{ $room->fullscreen_exit_limit }}"
        data-state-url="{{ route('rooms.state', $room->code) }}"
        data-answer-url="{{ route('rooms.answer', $room->code) }}"
        data-start-url="{{ route('rooms.start', $room->code) }}"
        data-reveal-url="{{ route('rooms.reveal', $room->code) }}"
        data-next-url="{{ route('rooms.next', $room->code) }}"
        data-finish-url="{{ route('rooms.finish', $room->code) }}"
        data-fullscreen-exit-url="{{ route('rooms.fullscreen-exit', $room->code) }}">

        <div class="game-topbar">
            <div class="game-title-block">
                <a class="back-link" href="{{ $isHost ? route('dashboard') : route('home') }}">← Salir</a>
                <h1>{{ $room->title }}</h1>
                <span class="game-room-privacy">
                    {{ $room->visibility === 'public' ? '🌎 Sala pública' : '🔒 Sala privada' }}
                </span>
            </div>

            <div class="game-top-actions">
                @if ($room->mode !== 'exam')
                    <span class="room-code-chip">CÓDIGO <strong>{{ $room->code }}</strong></span>
                @endif
                @if ($isHost)
                    <button id="copy-room-link" class="btn btn-outline btn-sm" type="button">🔗 Copiar enlace</button>
                @endif
                <button id="sound-toggle" class="btn btn-outline btn-sm" type="button">🔊 Sonido</button>
            </div>
        </div>

        <div id="game-stage">
            <div class="loading-game">
                <div class="loading-spinner"></div>
                <strong>Conectando con la sala...</strong>
                <small>Preparando la partida</small>
            </div>
        </div>
    </div>
@endsection
