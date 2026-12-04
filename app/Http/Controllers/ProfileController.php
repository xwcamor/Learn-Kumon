<?php

namespace App\Http\Controllers;

use App\Support\AuditTrail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController
{
    private const TIMEZONES = [
        'America/Lima' => 'Lima, Perú (UTC-05:00)',
        'America/Bogota' => 'Bogotá, Colombia (UTC-05:00)',
        'America/Guayaquil' => 'Quito/Guayaquil (UTC-05:00)',
        'America/Santiago' => 'Santiago, Chile',
        'America/Argentina/Buenos_Aires' => 'Buenos Aires, Argentina',
        'America/Mexico_City' => 'Ciudad de México',
        'America/New_York' => 'Nueva York',
        'America/Los_Angeles' => 'Los Ángeles',
        'Europe/Madrid' => 'Madrid, España',
        'Europe/London' => 'Londres, Reino Unido',
        'UTC' => 'UTC',
    ];

    public function edit(): View
    {
        $user = auth()->user();
        $storedTimezone = $user->timezone ?: 'America/Lima';
        $timezone = array_key_exists($storedTimezone, self::TIMEZONES) ? $storedTimezone : 'America/Lima';

        return view('profile.edit', [
            'user' => $user,
            'timezones' => self::TIMEZONES,
            'timezone' => $timezone,
            'currentTime' => now($timezone),
            'officialTimezone' => 'America/Lima',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'timezone' => ['required', 'timezone'],
            'current_password' => ['required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', 'min:10'],
        ]);

        $updates = [
            'name' => trim($data['name']),
            'timezone' => $data['timezone'],
            'updated_at' => now(),
        ];

        if (filled($data['password'] ?? null)) {
            $updates['password'] = Hash::make($data['password']);
        }

        DB::table('users')->where('id', $request->user()->id)->update($updates);
        $request->user()->refresh();

        AuditTrail::record(
            'profile.updated',
            'user',
            (int) $request->user()->id,
            $request->user()->email,
            'El usuario actualizó su perfil y preferencias.',
            null,
            ['timezone' => $data['timezone'], 'password_changed' => filled($data['password'] ?? null)]
        );

        return back()->with('success', 'Tu perfil se actualizó correctamente.');
    }
}
