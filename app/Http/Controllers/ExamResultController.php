<?php

namespace App\Http\Controllers;

use App\Models\GameRoom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExamResultController
{
    private function room(string $code): GameRoom
    {
        $room = GameRoom::with('quiz')->where('code', Str::upper($code))->firstOrFail();
        abort_unless($room->mode === 'exam', 404);
        abort_unless(Auth::id() === $room->host_id || (Auth::user()->role ?? '') === 'admin', 403);
        return $room;
    }

    private function rows(GameRoom $room): array
    {
        $room->load(['participants.user', 'participants.answers']);
        $total = max(1, count($room->question_order ?? []));

        return $room->participants->map(function ($participant) use ($room, $total): array {
            $correct = $participant->answers->where('is_correct', true)->count();
            $incorrect = $participant->answers->where('is_correct', false)->count();
            $unanswered = max(0, $total - $participant->answers->count());
            $percentage = round(($correct / $total) * 100, 2);
            $grade = round(($correct / $total) * (float) $room->grade_max, 2);

            return [
                'participant_id' => $participant->id,
                'name' => $participant->user?->name ?? $participant->display_name,
                'email' => $participant->user?->email,
                'correct' => $correct,
                'incorrect' => $incorrect,
                'unanswered' => $unanswered,
                'percentage' => $percentage,
                'grade' => $grade,
                'grade_max' => (float) $room->grade_max,
                'disqualified' => (bool) $participant->is_disqualified,
                'submitted_at' => $participant->answers->max('answered_at'),
            ];
        })->sortBy(fn ($result) => $result['disqualified'] ? -1 : $result['grade'], SORT_REGULAR, true)->values()->all();
    }

    public function results(string $code): View
    {
        $room = $this->room($code);
        abort_unless($room->status === 'finished', 409, 'Los resultados estarán disponibles cuando termine el examen.');

        $results = $this->rows($room);
        return view('exams.results', compact('room', 'results'));
    }

    public function export(string $code): StreamedResponse
    {
        $room = $this->room($code);
        abort_unless($room->status === 'finished', 409, 'Finaliza el examen antes de exportar las notas.');

        $results = $this->rows($room);
        $filename = 'notas-' . Str::slug($room->title) . '-' . $room->code . '.csv';

        return response()->streamDownload(function () use ($results): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Participante', 'Correo', 'Correctas', 'Incorrectas', 'Sin responder', 'Porcentaje', 'Nota', 'Nota máxima', 'Estado'], ';');

            foreach ($results as $result) {
                fputcsv($output, [
                    $result['name'],
                    $result['email'] ?? '',
                    $result['correct'],
                    $result['incorrect'],
                    $result['unanswered'],
                    $result['percentage'] . '%',
                    $result['disqualified'] ? 'ANULADO' : $result['grade'],
                    $result['grade_max'],
                    $result['disqualified'] ? 'ANULADO' : 'FINALIZADO',
                ], ';');
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function emailGrades(string $code): RedirectResponse
    {
        $room = $this->room($code);
        abort_unless($room->status === 'finished', 409, 'Finaliza el examen antes de enviar las notas.');

        $sent = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($this->rows($room) as $result) {
            if (! $result['email']) {
                $skipped++;
                continue;
            }

            $status = $result['disqualified'] ? 'INTENTO ANULADO' : 'EXAMEN FINALIZADO';
            $gradeText = $result['disqualified']
                ? 'Tu intento fue anulado y no se asignó una nota.'
                : 'Nota: ' . number_format($result['grade'], 2) . ' / ' . number_format($result['grade_max'], 2)
                    . "\nPorcentaje: " . number_format($result['percentage'], 2) . '%';

            try {
                Mail::raw(
                    "Hola {$result['name']},\n\nTus resultados del examen \"{$room->title}\" son:\n\n"
                    . "{$status}\n{$gradeText}\n"
                    . "Respuestas correctas: {$result['correct']}\n"
                    . "Respuestas incorrectas: {$result['incorrect']}\n"
                    . "Sin responder: {$result['unanswered']}\n\n"
                    . 'Learn Fun',
                    function ($message) use ($result, $room): void {
                        $message->to($result['email'])
                            ->subject('Tu nota del examen: ' . $room->title);
                    }
                );
                $sent++;
            } catch (\Throwable $exception) {
                report($exception);
                $failed++;
            }
        }

        return back()->with('success', "Notas enviadas: {$sent}. Sin correo registrado: {$skipped}. Fallidas: {$failed}.");
    }
}
