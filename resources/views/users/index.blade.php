@extends('layouts.app')

@section('title', 'Usuarios y perfiles | Learn Kumon')

@section('content')
<div class="workspace-page">
    <nav class="workspace-breadcrumb" aria-label="Ruta de navegación">
        <a href="{{ route('dashboard') }}">Panel</a><span>/</span><strong>Usuarios</strong>
    </nav>

    <header class="workspace-heading">
        <div class="workspace-heading-copy">
            <span class="eyebrow">ADMINISTRACIÓN</span>
            <h1>Usuarios y perfiles</h1>
            <p>Asigna quién puede preparar evaluaciones y quién utiliza la plataforma como estudiante.</p>
        </div>
    </header>

    <section class="workspace-panel">
        <div class="workspace-panel-heading">
            <div>
                <span class="workspace-section-kicker">CUENTAS REGISTRADAS</span>
                <h2>Perfiles de acceso</h2>
                <p>Al registrarse, cada persona elige si utilizará Learn Kumon como docente o estudiante; la cuenta queda habilitada sin solicitud ni aprobación. Desde aquí puedes corregir el perfil cuando sea necesario. El administrador es un perfil interno.</p>
            </div>
        </div>

        <div class="exam-results-table-wrap">
            <table class="exam-results-table">
                <thead>
                    <tr><th>Usuario</th><th>Correo</th><th>ID de estudiante</th><th>Perfil actual</th><th>Cambiar perfil</th></tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td><strong>{{ $user->name }}</strong></td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->student_id ?: '—' }}</td>
                            <td>
                                @if ($user->role === 'admin')
                                    <span class="pill pill-purple">ADMINISTRADOR</span>
                                @elseif ($user->role === 'teacher')
                                    <span class="pill" style="background:#dbeafe;color:#1d4ed8">PROFESOR</span>
                                @else
                                    <span class="pill" style="background:#dcfce7;color:#166534">ESTUDIANTE</span>
                                @endif
                            </td>
                            <td>
                                @if ($user->role === 'admin' || $user->id === auth()->id())
                                    <span class="muted">Protegido</span>
                                @else
                                    <form method="POST" action="{{ route('users.role', $user) }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                                        @csrf
                                        @method('PATCH')
                                        <select name="role" class="room-create-input" aria-label="Perfil para {{ $user->name }}" style="min-width:140px">
                                            <option value="student" @selected($user->role === 'student')>Estudiante</option>
                                            <option value="teacher" @selected($user->role === 'teacher')>Profesor</option>
                                        </select>
                                        <button class="btn btn-secondary btn-sm" type="submit">Guardar</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No hay usuarios registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            {{ $users->links('vendor.pagination.learn-kumon') }}
        @endif
    </section>
</div>
@endsection
