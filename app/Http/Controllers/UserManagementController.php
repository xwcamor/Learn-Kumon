<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class UserManagementController
{
    private function authorizeAdministrator(): void
    {
        abort_unless((Auth::user()->role ?? '') === 'admin', 403);
    }

    public function index(): View
    {
        $this->authorizeAdministrator();

        $users = User::query()
            ->select(['id', 'name', 'email', 'role', 'student_id', 'created_at'])
            ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'teacher' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->paginate(30);

        return view('users.index', compact('users'));
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAdministrator();

        abort_if($user->id === Auth::id(), 403, 'No puedes cambiar el perfil de tu propia cuenta desde esta pantalla.');
        abort_if(($user->role ?? '') === 'admin', 403, 'El perfil administrador está protegido.');

        $data = $request->validate([
            'role' => ['required', 'in:teacher,student'],
        ]);

        $user->forceFill(['role' => $data['role']])->save();

        return back()->with('success', 'Perfil actualizado para ' . $user->name . '.');
    }
}
