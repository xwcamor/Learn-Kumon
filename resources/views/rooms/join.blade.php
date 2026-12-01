@extends('layouts.app')

@section('title', 'Unirse a ' . $room->title . ' | Learn Fun')

@section('content')
    <div class="room-join-layout">
        <div class="room-join-card">
            <div class="room-join-brand">
                <span class="room-join-brand-mark">✦</span>
                <span>PLAYLAB <small>PARTIDA EN VIVO</small></span>
            </div>

            <span class="eyebrow">HAS RECIBIDO UNA INVITACIÓN</span>
            <h1>{{ $room->title }}</h1>
            <p class="room-join-subtitle">{{ $room->quiz->title }}</p>

            <div class="room-join-status">
                <span>{{ $room->visibility === 'public' ? '🌎' : '🔒' }}</span>
                <strong>{{ $room->visibility === 'public' ? 'Sala pública' : 'Sala privada' }}</strong>
                <small>{{ $room->participants()->count() }} / {{ $room->max_players }} participantes</small>
            </div>

            <div class="room-join-code-wrap">
                <small>CÓDIGO DE LA SALA</small>
                <div class="join-code-large">{{ $room->code }}</div>
            </div>

            <form method="POST" action="{{ route('rooms.join') }}" class="room-join-form">
                @csrf
                <input type="hidden" name="code" value="{{ $room->code }}">

                <label for="display-name">¿Cómo te llamas?</label>
                <input id="display-name" name="display_name" maxlength="40"
                    value="{{ old('display_name', auth()->user()->name ?? '') }}"
                    placeholder="Escribe tu nombre" autocomplete="name" required>
                @error('display_name') <span class="field-error">{{ $message }}</span> @enderror

                <label for="player-avatar">Elige tu avatar</label>
                <select id="player-avatar" name="avatar">
                    @foreach (['🎮', '🚀', '🦊', '🐼', '🐸', '🐯', '🦄', '🐙', '🤖', '🐱', '👾'] as $avatar)
                        <option value="{{ $avatar }}" @selected(old('avatar', '🎮') === $avatar)>{{ $avatar }} {{ $avatar === '🎮' ? 'Jugador' : '' }}</option>
                    @endforeach
                </select>

                @if ($room->visibility === 'private' && $room->password_hash)
                    <label for="room-password">Contraseña de invitación</label>
                    <input id="room-password" type="password" name="password" autocomplete="off" required placeholder="Ingresa la contraseña">
                    @error('password') <span class="field-error">{{ $message }}</span> @enderror
                @endif

                @error('code') <span class="field-error">{{ $message }}</span> @enderror
                <button class="btn btn-primary btn-block btn-lg" type="submit">Entrar a la sala <span>→</span></button>
            </form>

            <p class="room-join-footnote">Al ingresar, tu nombre y avatar serán visibles para el anfitrión y los demás participantes.</p>
        </div>

        <aside class="room-join-aside">
            <div class="room-join-aside-art">🏆</div>
            <h2>¿Listo para jugar?</h2>
            <p>Espera a que el anfitrión inicie la partida. Responde desde tu pantalla y suma puntos para llegar al podio.</p>
            <div class="room-join-step"><span>1</span> Ingresa tu nombre</div>
            <div class="room-join-step"><span>2</span> Espera el inicio</div>
            <div class="room-join-step"><span>3</span> Responde y gana puntos</div>
        </aside>
    </div>
@endsection
