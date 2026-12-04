@extends('layouts.app')

@section('title', 'Crear cuenta | Learn Kumon')

@section('content')
<div class="auth-wrap">
    <form class="form-card auth-card lk-register-card" method="POST" action="{{ route('register') }}">
        @csrf

        <span class="eyebrow">BIENVENIDO A LEARN KUMON</span>
        <h1>Crea tu cuenta</h1>
        <p class="muted">Primero dinos cómo utilizarás la plataforma. Así mostraremos las herramientas adecuadas para ti.</p>

        <fieldset class="lk-role-fieldset">
            <legend>¿Cómo quieres usar Learn Kumon?</legend>
            <div class="lk-role-picker">
                <label class="lk-role-option">
                    <input type="radio" name="role" value="student" required @checked(old('role') === 'student')>
                    <span class="lk-role-card">
                        <span class="lk-role-icon lk-role-student">🎓</span>
                        <strong>Soy estudiante</strong>
                        <small>Quiero practicar y aprender.</small>
                        <span class="lk-role-description">Crea tus propios cuestionarios, practica, participa en partidas y rinde los exámenes a los que te inviten.</span>
                        <span class="lk-role-select">Elegir estudiante</span>
                    </span>
                </label>

                <label class="lk-role-option">
                    <input type="radio" name="role" value="teacher" required @checked(old('role') === 'teacher')>
                    <span class="lk-role-card">
                        <span class="lk-role-icon lk-role-teacher">🧑‍🏫</span>
                        <strong>Soy docente</strong>
                        <small>Quiero crear y organizar actividades.</small>
                        <span class="lk-role-description">Crea cuestionarios, organiza salas en vivo, programa exámenes y consulta las calificaciones de tus alumnos.</span>
                        <span class="lk-role-select">Elegir docente</span>
                    </span>
                </label>
            </div>
            @error('role')
                <span class="lk-role-error">{{ $message }}</span>
            @enderror
            <p class="lk-role-note"><strong>Sin trámites:</strong> la cuenta queda habilitada con el perfil que elijas. No necesitas enviar una solicitud ni esperar aprobación.</p>
        </fieldset>

        <div class="lk-register-fields">
            <label>Nombre completo
                <input name="name" maxlength="120" value="{{ old('name') }}" required autocomplete="name" placeholder="Tu nombre y apellidos">
            </label>
            <label>Correo electrónico
                <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="nombre@correo.com">
            </label>
            <label>Contraseña
                <input type="password" name="password" required minlength="10" autocomplete="new-password" placeholder="Mínimo 10 caracteres">
            </label>
            <label>Confirmar contraseña
                <input type="password" name="password_confirmation" required minlength="10" autocomplete="new-password" placeholder="Repite tu contraseña">
            </label>
        </div>

        <button class="btn btn-primary btn-block btn-lg" type="submit">Crear mi cuenta →</button>
        <p class="muted center">¿Ya tienes cuenta? <a class="text-link" href="{{ route('login') }}">Ingresar</a></p>
        <p class="lk-admin-note">La cuenta de administrador no se crea desde este formulario.</p>
    </form>
</div>
@endsection
