<?php

namespace App\Http\Controllers;

use App\Models\GameRoom;
use App\Support\AuditTrail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExamResultController
{
    private function room(string $code): GameRoom
    {
        $room = GameRoom::with('quiz')->whereNull('archived_at')->where('code', Str::upper($code))->firstOrFail();
        abort_unless($room->mode === 'exam', 404);
        $role = Auth::user()->role ?? '';
        abort_unless(
            in_array($role, ['admin', 'teacher'], true)
                && (Auth::id() === $room->host_id || $role === 'admin'),
            403
        );
        return $room;
    }

    private function closeIfExpired(GameRoom $room): GameRoom
    {
        if (
            $room->mode === 'exam'
            && $room->status !== 'finished'
            && $room->exam_closes_at
            && now('UTC')->greaterThanOrEqualTo($room->exam_closes_at)
        ) {
            $room->update([
                'status' => 'finished',
                'question_phase' => 'finished',
                'question_closed_at' => now('UTC'),
            ]);
            $room->refresh();
        }

        return $room;
    }

    private function rows(GameRoom $room): array
    {
        $room->load(['participants.user', 'participants.answers']);
        $total = max(1, count($room->question_order ?? []));
        $bestByStudent = [];

        foreach ($room->participants as $participant) {
            $correct = $participant->answers->where('is_correct', true)->count();
            $incorrect = $participant->answers->where('is_correct', false)->count();
            $unanswered = max(0, $total - $participant->answers->count());
            $percentage = round(($correct / $total) * 100, 2);
            $grade = $participant->is_disqualified
                ? 0.0
                : round(($correct / $total) * (float) $room->grade_max, 2);
            $key = $participant->user_id
                ? 'user:' . $participant->user_id
                : 'participant:' . $participant->id;
            $attemptCount = ($bestByStudent[$key]['attempts_count'] ?? 0) + 1;

            $candidate = [
                'participant_id' => $participant->id,
                'user_id' => $participant->user_id,
                'name' => $participant->user?->name ?? $participant->display_name,
                'email' => $participant->user?->email,
                'correct' => $correct,
                'incorrect' => $incorrect,
                'unanswered' => $unanswered,
                'percentage' => $percentage,
                'grade' => $grade,
                'grade_max' => (float) $room->grade_max,
                'disqualified' => (bool) $participant->is_disqualified,
                'submitted' => (bool) $participant->exam_submitted_at,
                'submitted_at' => $participant->exam_submitted_at,
                'attempt_number' => (int) ($participant->attempt_number ?? 1),
                'attempts_count' => $attemptCount,
                'attempt_limit' => (int) ($room->exam_attempt_limit ?? 1),
                'status' => $participant->is_disqualified
                    ? 'Anulado'
                    : ($participant->exam_submitted_at
                        ? 'Entregado'
                        : ($room->status === 'finished' ? 'Cerrado sin entregar' : 'En curso')),
            ];

            $currentBest = $bestByStudent[$key] ?? null;
            $isBetter = ! $currentBest
                || ($currentBest['disqualified'] && ! $candidate['disqualified'])
                || (
                    $candidate['disqualified'] === $currentBest['disqualified']
                    && $candidate['grade'] > $currentBest['grade']
                )
                || (
                    $candidate['disqualified'] === $currentBest['disqualified']
                    && $candidate['grade'] === $currentBest['grade']
                    && $candidate['correct'] > $currentBest['correct']
                )
                || (
                    $candidate['disqualified'] === $currentBest['disqualified']
                    && $candidate['grade'] === $currentBest['grade']
                    && $candidate['correct'] === $currentBest['correct']
                    && $candidate['submitted']
                    && ! $currentBest['submitted']
                );

            if ($isBetter) {
                $bestByStudent[$key] = $candidate;
            } else {
                $bestByStudent[$key]['attempts_count'] = $attemptCount;
            }
        }

        $results = array_values($bestByStudent);
        usort($results, static function (array $left, array $right): int {
            if ($left['disqualified'] !== $right['disqualified']) {
                return $left['disqualified'] <=> $right['disqualified'];
            }

            return ($right['grade'] <=> $left['grade'])
                ?: ($right['correct'] <=> $left['correct'])
                ?: ($right['attempt_number'] <=> $left['attempt_number']);
        });

        return $results;
    }

    public function index(): View
    {
        $user = Auth::user();
        abort_unless(in_array($user->role ?? '', ['admin', 'teacher'], true), 403);

        // Close expired windows even if nobody has the exam page open at that moment.
        GameRoom::query()
            ->whereNull('archived_at')
            ->where('mode', 'exam')
            ->when(($user->role ?? '') !== 'admin', fn ($builder) => $builder->where('host_id', $user->id))
            ->where('status', '!=', 'finished')
            ->whereNotNull('exam_closes_at')
            ->where('exam_closes_at', '<=', now('UTC'))
            ->update([
                'status' => 'finished',
                'question_phase' => 'finished',
                'question_closed_at' => now('UTC'),
            ]);

        $query = GameRoom::query()
            ->select([
                'id', 'quiz_id', 'host_id', 'title', 'code', 'status',
                'grade_max', 'exam_opens_at', 'exam_closes_at', 'mode', 'created_at',
            ])
            ->whereNull('archived_at')
            ->with('quiz:id,title')
            ->withCount('participants')
            ->where('mode', 'exam')
            ->when(($user->role ?? '') !== 'admin', fn ($builder) => $builder->where('host_id', $user->id));

        $rooms = $query->latest('created_at')->paginate(15)->withQueryString();
        $rooms->getCollection()->transform(function (GameRoom $room): GameRoom {
            if ($room->status === 'finished') {
                $room->setAttribute('exam_status_label', 'Cerrado');
            } elseif ($room->exam_opens_at && now('UTC')->lt($room->exam_opens_at)) {
                $room->setAttribute('exam_status_label', 'Programado');
            } elseif ($room->exam_closes_at && now('UTC')->lt($room->exam_closes_at)) {
                $room->setAttribute('exam_status_label', 'Disponible');
            } else {
                $room->setAttribute('exam_status_label', 'Sin horario');
            }

            return $room;
        });

        return view('exams.index', compact('rooms'));
    }

    public function results(string $code): View
    {
        $room = $this->closeIfExpired($this->room($code));
        $results = $this->rows($room);
        $isFinished = $room->status === 'finished';

        return view('exams.results', compact('room', 'results', 'isFinished'));
    }

    public function updateSchedule(Request $request, string $code): \Illuminate\Http\JsonResponse
    {
        $room = $this->room($code);

        $data = $request->validate([
            'exam_opens_at' => ['required', 'date'],
            'exam_closes_at' => ['required', 'date', 'after:exam_opens_at'],
            'exam_attempt_limit' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        // The form submits Lima local time; persist the corresponding UTC instants.
        $opensAt = Carbon::parse($data['exam_opens_at'], 'America/Lima')->utc();
        $closesAt = Carbon::parse($data['exam_closes_at'], 'America/Lima')->utc();

        if ($closesAt->lessThanOrEqualTo($opensAt)) {
            abort(422, 'La fecha y hora de cierre debe ser posterior a la apertura.');
        }

        $room->forceFill([
            'exam_opens_at' => $opensAt,
            'exam_closes_at' => $closesAt,
            'exam_attempt_limit' => (int) $data['exam_attempt_limit'],
        ])->save();

        AuditTrail::record(
            'exam.schedule.updated',
            'exam',
            (int) $room->id,
            $room->title . ' (' . $room->code . ')',
            'Se actualizaron las fechas de disponibilidad y el número de intentos.',
            null,
            [
                'opens_at_utc' => $opensAt->toIso8601String(),
                'closes_at_utc' => $closesAt->toIso8601String(),
                'attempt_limit' => (int) $data['exam_attempt_limit'],
            ]
        );

        // Reprogramar con una fecha de cierre futura permite recuperar una sala
        // que se cerró anticipadamente por el desfase de zona horaria.
        if ($closesAt->greaterThan(now('UTC')) && $room->status === 'finished') {
            $room->forceFill([
                'status' => 'running',
                'question_phase' => 'question',
                'question_closed_at' => null,
            ])->save();
        }

        // Una sala antigua puede tener alumnos inscritos y seguir en lobby.
        // Al asignarle el horario, se activa el flujo individual de examen sin perder intentos.
        if ($room->status === 'lobby' && $room->participants()->exists()) {
            $room->forceFill([
                'status' => 'running',
                'question_phase' => 'question',
                'started_at' => $room->started_at ?? now(),
                'question_closed_at' => null,
            ])->save();
        }

        return response()->json([
            'message' => 'La programación del examen fue actualizada.',
            'exam_opens_at' => $room->exam_opens_at?->toIso8601String(),
            'exam_closes_at' => $room->exam_closes_at?->toIso8601String(),
        ]);
    }

    public function export(string $code): StreamedResponse
    {
        $room = $this->closeIfExpired($this->room($code));
        $results = $this->rows($room);
        $filename = 'notas-' . Str::slug($room->title) . '-' . $room->code . '.csv';
        AuditTrail::record(
            'exam.results.exported',
            'exam',
            (int) $room->id,
            $room->title . ' (' . $room->code . ')',
            'El docente exportó las calificaciones del examen.',
            null,
            ['result_count' => count($results)]
        );

        return response()->streamDownload(function () use ($results): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Participante', 'Correo', 'Correctas', 'Incorrectas', 'Sin responder', 'Porcentaje', 'Mejor nota', 'Nota máxima', 'Intento elegido', 'Intentos usados', 'Intentos permitidos', 'Estado'], ';');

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
                    $result['attempt_number'],
                    $result['attempts_count'],
                    $result['attempt_limit'],
                    $result['status'],
                ], ';');
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function emailGrades(string $code): RedirectResponse
    {
        $room = $this->closeIfExpired($this->room($code));
        abort_unless($room->status === 'finished', 409, 'Finaliza el examen antes de enviar las notas.');

        $sent = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($this->rows($room) as $result) {
            if (! $result['email']) {
                $skipped++;
                continue;
            }

            $status = $result['disqualified']
                ? 'INTENTO ANULADO'
                : ($result['submitted'] ? 'EXAMEN ENTREGADO' : 'EXAMEN CERRADO SIN ENTREGA');
            $gradeText = $result['disqualified']
                ? 'Tu intento fue anulado y no se asignó una nota.'
                : 'Nota: ' . number_format($result['grade'], 2) . ' / ' . number_format($result['grade_max'], 2)
                    . "\nPorcentaje: " . number_format($result['percentage'], 2) . '%'
                    . "\nEstado: " . $result['status'];

            try {
                Mail::raw(
                    "Hola {$result['name']},\n\nTus resultados del examen \"{$room->title}\" son:\n\n"
                    . "{$status}\n{$gradeText}\n"
                    . "Respuestas correctas: {$result['correct']}\n"
                    . "Respuestas incorrectas: {$result['incorrect']}\n"
                    . "Sin responder: {$result['unanswered']}\n\n"
                    . 'Learn Kumon',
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

        AuditTrail::record(
            'exam.grades.emailed',
            'exam',
            (int) $room->id,
            $room->title . ' (' . $room->code . ')',
            'Se procesó el envío de calificaciones por correo.',
            null,
            ['sent' => $sent, 'skipped' => $skipped, 'failed' => $failed]
        );

        return back()->with('success', "Notas enviadas: {$sent}. Sin correo registrado: {$skipped}. Fallidas: {$failed}.");
    }
}
