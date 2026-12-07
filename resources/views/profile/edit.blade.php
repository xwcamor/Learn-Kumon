@extends('layouts.app')

@section('title', 'Mi perfil | Learn Kumon')

@section('content')
<div class="workspace-page">
    <nav class="workspace-breadcrumb" aria-label="Ruta de navegación">
        <a href="{{ route('dashboard') }}">Panel</a><span>/</span><strong>Mi perfil</strong>
    </nav>

    <header class="workspace-heading">
        <div class="workspace-heading-copy">
            <span class="eyebrow">CUENTA Y PREFERENCIAS</span>
            <h1>Mi perfil</h1>
            <p>Administra tus datos y cómo se muestran las fechas en Learn Kumon.</p>
        </div>
    </header>

    <div class="workspace-two-column profile-layout">
        <section class="workspace-panel">
            <div class="workspace-panel-heading">
                <div>
                    <span class="workspace-section-kicker">DATOS PERSONALES</span>
                    <h2>Información de la cuenta</h2>
                </div>
                <span class="workspace-panel-icon">◎</span>
            </div>
            <form method="POST" action="{{ route('profile.update') }}" class="workspace-form">
                @csrf
                @method('PUT')
                <input type="hidden" name="timezone" value="{{ $timezone }}">
                <div class="workspace-field">
                    <label for="name">Nombre para mostrar</label>
                    <input id="name" class="room-create-input" name="name" value="{{ old('name', $user->name) }}" maxlength="120" required>
                </div>
                <div class="workspace-field">
                    <label>Correo de acceso</label>
                    <input class="room-create-input" value="{{ $user->email }}" readonly disabled>
                    <small>El correo identifica tu cuenta y también se utiliza para las invitaciones a exámenes. Para cambiarlo se necesita un proceso de verificación.</small>
                </div>
                <div class="workspace-field">
                    <label>Perfil</label>
                    <div class="profile-role-value">
                        @if ($user->role === 'admin')
                            <span class="pill pill-purple">ADMINISTRADOR</span>
                        @elseif ($user->role === 'teacher')
                            <span class="pill" style="background:#dbeafe;color:#1d4ed8">PROFESOR</span>
                        @else
                            <span class="pill" style="background:#dcfce7;color:#166534">ESTUDIANTE</span>
                        @endif
                        <small>El perfil lo asigna el administrador.</small>
                    </div>
                </div>
                <div class="workspace-form-divider"></div>
                <div>
                    <span class="workspace-section-kicker">SEGURIDAD</span>
                    <h3>Cambiar contraseña</h3>
                    <p class="muted">Déjala en blanco si no deseas cambiarla.</p>
                </div>
                <div class="workspace-field">
                    <label for="current_password">Contraseña actual</label>
                    <input id="current_password" class="room-create-input" type="password" name="current_password" autocomplete="current-password">
                    @error('current_password') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="two-col-fields">
                    <label>Nueva contraseña
                        <input class="room-create-input" type="password" name="password" minlength="10" autocomplete="new-password">
                    </label>
                    <label>Confirmar contraseña
                        <input class="room-create-input" type="password" name="password_confirmation" minlength="10" autocomplete="new-password">
                    </label>
                </div>
                @error('password') <span class="field-error">{{ $message }}</span> @enderror
                <div class="workspace-form-submit">
                    <button class="btn btn-primary" type="submit">Guardar perfil</button>
                </div>
            </form>
        </section>

        <aside class="workspace-panel profile-timezone-panel">
            <div class="workspace-panel-heading">
                <div>
                    <span class="workspace-section-kicker">PREFERENCIAS REGIONALES</span>
                    <h2>Zona horaria</h2>
                    <p>Define cómo se muestran las fechas generales y los registros de actividad para tu cuenta.</p>
                </div>
                <span class="workspace-panel-icon">◷</span>
            </div>
            <form method="POST" action="{{ route('profile.update') }}" class="workspace-form">
                @csrf
                @method('PUT')
                <input type="hidden" name="name" value="{{ $user->name }}">
                <label class="workspace-field">
                    <span>Mi zona horaria</span>
                    <select class="room-create-input" name="timezone" required>
                        @foreach ($timezones as $id => $label)
                            <option value="{{ $id }}" @selected(old('timezone', $timezone) === $id)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                @error('timezone') <span class="field-error">{{ $message }}</span> @enderror
                <div class="timezone-preview">
                    <small>HORA ACTUAL EN TU ZONA</small>
                    <strong>{{ $currentTime->format('d/m/Y H:i') }}</strong>
                    <span>{{ $timezone }}</span>
                </div>
                <div class="notice notice-info">
                    <strong>Los exámenes mantienen la hora oficial de Lima.</strong>
                    <p>La fecha de apertura y cierre de una evaluación siempre se programa en America/Lima (UTC−05:00), independientemente de la preferencia personal de cada usuario. Así todos rinden dentro del mismo plazo para todos los participantes.</p>
                </div>
                <div class="workspace-form-submit">
                    <button class="btn btn-secondary" type="submit">Guardar zona horaria</button>
                </div>
            </form>
        </aside>
    </div>
</div>
@endsection
