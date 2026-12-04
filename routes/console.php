<?php

use App\Support\RoomLifecycle;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('rooms:expire-abandoned', function (): void {
    $lifecycle = app(RoomLifecycle::class);
    $expired = $lifecycle->expireAbandonedRooms();
    $closedExams = $lifecycle->closeOverdueExams();

    $this->info($expired . ' sala(s) expirada(s); ' . $closedExams . ' examen(es) cerrado(s).');
})->purpose('Cerrar partidas abandonadas y exámenes cuyo horario ya venció, conservando sus resultados.');

Schedule::command('rooms:expire-abandoned')
    ->everyFiveMinutes()
    ->withoutOverlapping();
