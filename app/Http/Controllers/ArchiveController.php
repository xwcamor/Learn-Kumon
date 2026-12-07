<?php

namespace App\Http\Controllers;

use App\Models\GameRoom;
use App\Models\Quiz;
use App\Support\AuditTrail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArchiveController
{
    private function canManageQuiz(Quiz $quiz): bool
    {
        $user = auth()->user();
        return $quiz->user_id === $user->id || ($user->role ?? '') === 'admin';
    }

    private function canManageRoom(GameRoom $room): bool
    {
        $user = auth()->user();
        return $room->host_id === $user->id || ($user->role ?? '') === 'admin';
    }

    public function index(): View
    {
        $user = auth()->user();
        $isAdmin = ($user->role ?? '') === 'admin';

        $quizzes = Quiz::query()
            ->select(['id', 'user_id', 'title', 'archived_at'])
            ->withCount('questions')
            ->whereNotNull('archived_at')
            ->when(! $isAdmin, fn ($query) => $query->where('user_id', $user->id))
            ->latest('archived_at')
            ->paginate(10, ['*'], 'quiz_page')
            ->withQueryString();

        $rooms = GameRoom::query()
            ->select(['id', 'quiz_id', 'host_id', 'title', 'code', 'mode', 'archived_at'])
            ->with('quiz:id,title')
            ->withCount('participants')
            ->whereNotNull('archived_at')
            ->when(! $isAdmin, fn ($query) => $query->where('host_id', $user->id))
            ->latest('archived_at')
            ->paginate(10, ['*'], 'room_page')
            ->withQueryString();

        $timezone = $user->timezone ?: 'America/Lima';
        return view('archive.index', compact('quizzes', 'rooms', 'timezone'));
    }

    public function archiveQuiz(Request $request, Quiz $quiz): RedirectResponse
    {
        abort_unless($this->canManageQuiz($quiz), 403);
        abort_if($quiz->is_template || $quiz->is_shared, 403, 'Las plantillas base y los bancos compartidos están protegidos.');
        abort_if($quiz->archived_at, 409, 'El cuestionario ya está archivado.');

        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);

        $activeRooms = $quiz->rooms()
            ->whereNull('archived_at')
            ->whereIn('status', ['lobby', 'running'])
            ->count();

        if ($activeRooms > 0) {
            return back()->withErrors([
                'archive' => 'No puedes archivar este cuestionario porque tiene ' . $activeRooms . ' sala(s) activa(s). Cierra o archiva primero esas salas.',
            ]);
        }

        $quiz->forceFill(['archived_at' => now('UTC')])->save();

        AuditTrail::record(
            'quiz.archived',
            'quiz',
            (int) $quiz->id,
            $quiz->title,
            'Cuestionario archivado; su contenido y sus resultados relacionados se conservaron.',
            $data['reason']
        );

        return back()->with('success', 'Cuestionario archivado. Puedes restaurarlo desde Papelera.');
    }

    public function archiveRoom(Request $request, string $code): RedirectResponse
    {
        $room = GameRoom::where('code', strtoupper($code))->whereNull('archived_at')->firstOrFail();
        abort_unless($this->canManageRoom($room), 403);

        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);

        $previousStatus = $room->status;
        if (! in_array($room->status, ['finished', 'expired'], true)) {
            $room->forceFill([
                'status' => 'finished',
                'question_phase' => 'finished',
                'question_closed_at' => now('UTC'),
            ])->save();
        }

        $room->forceFill(['archived_at' => now('UTC')])->save();

        AuditTrail::record(
            $room->mode === 'exam' ? 'exam.archived' : 'room.archived',
            $room->mode === 'exam' ? 'exam' : 'room',
            (int) $room->id,
            $room->title . ' (' . $room->code . ')',
            'Sala archivada y retirada de las listas activas. Participantes, respuestas e intentos se conservaron.',
            $data['reason'],
            ['code' => $room->code, 'mode' => $room->mode, 'previous_status' => $previousStatus]
        );

        return back()->with('success', 'La sala fue archivada. Sus respuestas e intentos se conservaron.');
    }

    public function restoreQuiz(Quiz $quiz): RedirectResponse
    {
        abort_unless($this->canManageQuiz($quiz), 403);
        abort_if(! $quiz->archived_at, 409, 'El cuestionario no está archivado.');

        $quiz->forceFill(['archived_at' => null])->save();
        AuditTrail::record('quiz.restored', 'quiz', (int) $quiz->id, $quiz->title, 'Cuestionario restaurado desde Papelera.');

        return back()->with('success', 'Cuestionario restaurado.');
    }

    public function restoreRoom(string $code): RedirectResponse
    {
        $room = GameRoom::where('code', strtoupper($code))->whereNotNull('archived_at')->firstOrFail();
        abort_unless($this->canManageRoom($room), 403);

        $room->forceFill(['archived_at' => null])->save();
        AuditTrail::record(
            $room->mode === 'exam' ? 'exam.restored' : 'room.restored',
            $room->mode === 'exam' ? 'exam' : 'room',
            (int) $room->id,
            $room->title . ' (' . $room->code . ')',
            'Sala restaurada desde Papelera.',
            null,
            ['code' => $room->code, 'mode' => $room->mode]
        );

        return back()->with('success', 'Sala restaurada. Sus resultados se conservaron; las salas que estaban activas se mantienen cerradas para evitar reabrir un examen por accidente.');
    }
}
