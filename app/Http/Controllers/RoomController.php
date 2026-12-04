<?php

namespace App\Http\Controllers;

use App\Models\GameAnswer;
use App\Models\GameParticipant;
use App\Models\GameRoom;
use App\Models\Question;
use App\Models\Quiz;
use App\Support\AuditTrail;
use App\Support\RoomLifecycle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RoomController
{
    public function index(): View
    {
        app(RoomLifecycle::class)->expireAbandonedRooms();
        app(RoomLifecycle::class)->closeOverdueExams();
        $rooms = GameRoom::query()
            ->select(['id', 'quiz_id', 'host_id', 'title', 'code', 'max_players', 'created_at'])
            ->with(['quiz:id,title', 'host:id,name'])
            ->withCount('participants')
            ->whereNull('archived_at')
            ->where('mode', 'game')
            ->where('visibility', 'public')
            ->where('status', 'lobby')
            ->latest('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('rooms.index', compact('rooms'));
    }

    public function manage(): View
    {
        app(RoomLifecycle::class)->expireAbandonedRooms();
        app(RoomLifecycle::class)->closeOverdueExams();
        $user = Auth::user();
        abort_unless(in_array($user->role ?? '', ['admin', 'teacher'], true), 403);

        $rooms = GameRoom::query()
            ->select(['id', 'quiz_id', 'host_id', 'title', 'code', 'mode', 'status', 'created_at'])
            ->with('quiz:id,title')
            ->withCount('participants')
            ->whereNull('archived_at')
            ->when(($user->role ?? '') !== 'admin', fn ($query) => $query->where('host_id', $user->id))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        $timezone = $user->timezone ?: 'America/Lima';
        return view('rooms.manage', compact('rooms', 'timezone'));
    }

    public function create(): View
    {
        $user = Auth::user();
        abort_unless(in_array($user->role ?? '', ['admin', 'teacher'], true), 403);

        $quizzes = Quiz::query()
            ->where('is_published', true)
            ->whereNull('archived_at')
            ->where('is_template', false)
            ->where(fn ($query) => $query->where('user_id', $user->id)->orWhere('is_shared', true))
            ->withCount('questions')
            ->having('questions_count', '>', 0)
            ->orderBy('purpose')
            ->orderBy('title')
            ->get();

        $quizzes->each(function ($quiz) use ($user) {
            $quiz->setAttribute(
                'can_edit',
                $quiz->user_id === $user->id || ($user->role ?? '') === 'admin'
            );
        });

        return view('rooms.create',compact('quizzes'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(in_array(Auth::user()->role ?? '', ['admin', 'teacher'], true), 403);

        $data=$request->validate([
            'quiz_id'=>['required','integer','exists:quizzes,id'],'title'=>['required','string','max:120'],
            'visibility'=>['required','in:public,private'],'password'=>['nullable','string','min:4','max:64'],
            'max_players'=>['required','integer','min:2','max:200'],
            'lock_keyboard'=>['sometimes','boolean'],
            'require_fullscreen'=>['sometimes','boolean'],
            'fullscreen_exit_limit'=>['required','integer','in:1,2,3,5'],
            'mode'=>['required','in:game,exam'],
            'grade_max'=>['required','numeric','min:1','max:1000'],
            'exam_attempt_limit'=>['required_if:mode,exam','nullable','integer','min:1','max:5'],
            'exam_opens_at'=>['required_if:mode,exam','nullable','date'],
            'exam_closes_at'=>['required_if:mode,exam','nullable','date','after:exam_opens_at'],
            'allowed_emails'=>['nullable','string','max:20000'],
        ]);
        $quiz=Quiz::with('questions.options')->findOrFail($data['quiz_id']);
        $isOfficialExam = $quiz->purpose === 'exam'
            || $quiz->title === 'EXAMEN INTEGRAL — 4 CURSOS (20 PREGUNTAS, NOTA 0 A 20)';
        if ($isOfficialExam) {
            $data['mode'] = 'exam';
            $data['grade_max'] = 20;
        }

        abort_unless($quiz->is_published && ! $quiz->is_template, 403);
        abort_unless(
            $quiz->user_id === Auth::id()
                || ($quiz->is_shared && in_array(Auth::user()->role ?? '', ['admin', 'teacher'], true))
                || (Auth::user()->role ?? '') === 'admin',
            403
        );
        abort_if($quiz->questions->isEmpty(), 422, 'Agrega preguntas antes de crear una sala.');

        if ($data['mode'] === 'exam' && (empty($data['exam_opens_at']) || empty($data['exam_closes_at']))) {
            throw ValidationException::withMessages([
                'exam_opens_at' => 'Define la fecha y hora de apertura del examen.',
                'exam_closes_at' => 'Define la fecha y hora de cierre del examen.',
            ]);
        }

        // datetime-local is always interpreted as Lima wall-clock time, then stored as UTC.
        $examOpensAt = $data['mode'] === 'exam'
            ? Carbon::parse($data['exam_opens_at'], 'America/Lima')->utc()
            : null;
        $examClosesAt = $data['mode'] === 'exam'
            ? Carbon::parse($data['exam_closes_at'], 'America/Lima')->utc()
            : null;

        if ($examOpensAt && $examClosesAt && $examClosesAt->lessThanOrEqualTo($examOpensAt)) {
            throw ValidationException::withMessages([
                'exam_closes_at' => 'La hora de cierre debe ser posterior a la hora de apertura.',
            ]);
        }

        $allowedEmails = [];
        if ($data['mode'] === 'exam') {
            $rawEmails = trim((string) ($data['allowed_emails'] ?? ''));
            if ($rawEmails !== '') {
                $emailTokens = preg_split('/[\\s,;]+/', $rawEmails, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                foreach ($emailTokens as $email) {
                    $normalizedEmail = mb_strtolower(trim($email));
                    if (! filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($normalizedEmail) > 190) {
                        throw ValidationException::withMessages([
                            'allowed_emails' => 'Revisa el correo inválido: ' . $email,
                        ]);
                    }
                    $allowedEmails[$normalizedEmail] = $normalizedEmail;
                }

                if (count($allowedEmails) > 200) {
                    throw ValidationException::withMessages([
                        'allowed_emails' => 'Puedes autorizar como máximo 200 correos por examen.',
                    ]);
                }
            }
        }

        // Cada examen debe ser un cuestionario propio del docente, nunca una plantilla compartida.
        // Se conserva intacta la plantilla original y se copia su contenido al usuario que programa.
        if ($data['mode'] === 'exam' && ($quiz->is_template || $quiz->is_shared)) {
            $sourceQuiz = $quiz;
            $quiz = DB::transaction(function () use ($sourceQuiz): Quiz {
                $copy = Quiz::create([
                    'user_id' => Auth::id(),
                    'title' => str($sourceQuiz->title)->limit(140)->append(' · Examen ' . now('America/Lima')->format('d-m-Y H-i'))->toString(),
                    'description' => trim(($sourceQuiz->description ?? '') . "\n\nCopia individual creada para una evaluación programada."),
                    'time_limit_seconds' => $sourceQuiz->time_limit_seconds,
                    'randomize_questions' => $sourceQuiz->randomize_questions,
                    'randomize_answers' => $sourceQuiz->randomize_answers,
                    'is_published' => true,
                    'is_template' => false,
                    'purpose' => 'exam',
                    'is_shared' => false,
                    'background_path' => $this->duplicateMediaPath($sourceQuiz->background_path, 'media/backgrounds'),
                ]);

                foreach ($sourceQuiz->questions as $question) {
                    $questionCopy = $copy->questions()->create([
                        'category' => $question->category,
                        'question_text' => $question->question_text,
                        'question_type' => $question->question_type,
                        'explanation' => $question->explanation,
                        'time_limit_seconds' => $question->time_limit_seconds,
                        'points' => $question->points,
                        'position' => $question->position,
                        'image_path' => $this->duplicateMediaPath($question->image_path, 'media/questions'),
                        'audio_path' => $this->duplicateMediaPath($question->audio_path, 'media/questions'),
                        'youtube_video_id' => $question->youtube_video_id,
                        'youtube_start_seconds' => $question->youtube_start_seconds,
                        'youtube_end_seconds' => $question->youtube_end_seconds,
                    ]);

                    foreach ($question->options as $option) {
                        $questionCopy->options()->create([
                            'option_text' => $option->option_text,
                            'is_correct' => $option->is_correct,
                            'position' => $option->position,
                        ]);
                    }
                }

                return $copy->load('questions.options');
            });
        }
        $questionIds=$quiz->questions->pluck('id')->all();
        if($quiz->randomize_questions) shuffle($questionIds);
        $optionOrders=[];
        foreach($quiz->questions as $question){
            $ids=$question->options->pluck('id')->all();
            if($quiz->randomize_answers) shuffle($ids);
            $optionOrders[(string)$question->id]=$ids;
        }
        do{$code=Str::upper(Str::random(6));}while(GameRoom::where('code',$code)->exists());
        $room = DB::transaction(function () use ($quiz, $data, $request, $isOfficialExam, $examOpensAt, $examClosesAt, $questionIds, $optionOrders, $code, $allowedEmails): GameRoom {
            $room = GameRoom::create([
                'quiz_id'=>$quiz->id,'host_id'=>Auth::id(),'title'=>$data['title'],'code'=>$code,
                'visibility'=>$data['visibility'],'password_hash'=>$data['visibility']==='private' && filled($data['password'] ?? null)?Hash::make($data['password']):null,
                'max_players'=>$data['max_players'],
                'lock_keyboard'=>$request->boolean('lock_keyboard'),
                'require_fullscreen'=>$request->boolean('require_fullscreen'),
                'fullscreen_exit_limit'=>$request->boolean('require_fullscreen') ? (int)$data['fullscreen_exit_limit'] : 3,
                'mode'=>$data['mode'],
                'grade_max'=>$data['mode']==='exam' ? ($isOfficialExam ? 20 : $data['grade_max']) : 20,
                'exam_attempt_limit'=>$data['mode']==='exam' ? (int) ($data['exam_attempt_limit'] ?? 1) : 1,
                'exam_opens_at'=>$examOpensAt,
                'exam_closes_at'=>$examClosesAt,
                'status'=>'lobby','question_phase'=>'question',
                'current_question_index'=>0,'question_order'=>$questionIds,'option_orders'=>$optionOrders,
            ]);

            if ($data['mode'] === 'exam' && $allowedEmails !== []) {
                $room->examInvitations()->createMany(
                    array_map(
                        fn (string $email): array => [
                            'invited_by' => Auth::id(),
                            'email' => $email,
                        ],
                        array_values($allowedEmails)
                    )
                );
            }

            return $room;
        });
        AuditTrail::record(
            $room->mode === 'exam' ? 'exam.created' : 'room.created',
            $room->mode === 'exam' ? 'exam' : 'room',
            (int) $room->id,
            $room->title . ' (' . $room->code . ')',
            $room->mode === 'exam'
                ? 'Examen creado con horario, intentos e invitaciones configuradas.'
                : 'Sala de juego creada.',
            null,
            [
                'code' => $room->code,
                'quiz_id' => $quiz->id,
                'mode' => $room->mode,
                'exam_attempt_limit' => $room->exam_attempt_limit,
                'allowed_email_count' => count($allowedEmails),
            ]
        );

        return redirect()->route('rooms.show',$room->code)->with('success','Sala creada. Comparte el código con tus participantes.');
    }

    public function show(string $code): View|RedirectResponse
    {
        $room=$this->findRoom($code);
        if ($room->mode === 'exam') {
            $room = $this->syncExamWindow($room);
            if (! Auth::check()) {
                return redirect()->guest(route('login'));
            }
        }
        $isHost=$this->isHost($room);
        $participant=$this->participantFor($room);
        $invitationOnly = $room->mode === 'exam'
            && $room->examInvitations()->exists();
        $emailAllowed = ! $invitationOnly
            || $isHost
            || (Auth::check() && $this->examEmailAllowed($room, (string) Auth::user()->email));
        $canEditQuiz = $isHost
            && ($room->quiz?->user_id === Auth::id() || (Auth::user()->role ?? '') === 'admin')
            && ! $room->answers()->exists();
        if(!$isHost && !$participant) {
            $nowUtc = now('UTC');
            $examAvailable = $room->mode !== 'exam' || (
                $room->status !== 'finished'
                && $room->exam_opens_at
                && $room->exam_closes_at
                && $nowUtc->greaterThanOrEqualTo($room->exam_opens_at)
                && $nowUtc->lessThan($room->exam_closes_at)
            );
            return view('rooms.join', compact('room', 'examAvailable', 'invitationOnly', 'emailAllowed'));
        }
        return view('rooms.show',compact('room','isHost','participant','canEditQuiz'));
    }

    public function join(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'size:6'],
            'display_name' => ['required', 'string', 'max:40'],
            'password' => ['nullable', 'string', 'max:64'],
            'avatar' => ['nullable', 'string', 'max:12'],
        ]);

        $room = $this->findRoom($data['code']);
        if ($room->mode === 'exam') {
            $room = $this->syncExamWindow($room);
        }

        // Serialize joins for this room: simultaneous requests cannot exceed max_players,
        // and a double-click from the same browser cannot create duplicate participants.
        $result = DB::transaction(function () use ($request, $data, $room): array {
            $lockedRoom = GameRoom::whereKey($room->id)->lockForUpdate()->firstOrFail();

            // A deterministic token derived from the session covers simultaneous first joins.
            $token = $request->session()->get('playlab_participants.' . $lockedRoom->code)
                ?: hash_hmac(
                    'sha256',
                    $request->session()->getId() . '|' . $lockedRoom->code,
                    (string) config('app.key')
                );
            $tokenHash = hash('sha256', $token);
            $attemptNumber = 1;
            $attemptCount = 0;

            if ($lockedRoom->mode === 'exam') {
                if (! Auth::check()) {
                    return ['error' => 'auth', 'message' => 'Debes ingresar con tu cuenta para rendir este examen.'];
                }

                if (! $this->examEmailAllowed($lockedRoom, (string) Auth::user()->email)) {
                    return [
                        'error' => 'email',
                        'message' => 'Este examen está restringido a los correos invitados. Inicia sesión con el correo que el docente autorizó.',
                    ];
                }

                $studentAttempts = $lockedRoom->participants()
                    ->where('user_id', Auth::id())
                    ->orderByDesc('attempt_number')
                    ->orderByDesc('id');

                $attemptCount = (clone $studentAttempts)->count();
                $latestAttempt = (clone $studentAttempts)->first();
                $attemptLimit = max(1, (int) ($lockedRoom->exam_attempt_limit ?? 1));

                // An unfinished attempt is always resumed, never duplicated.
                if ($latestAttempt && ! $latestAttempt->exam_submitted_at && ! $latestAttempt->is_disqualified) {
                    $latestAttempt->forceFill([
                        'session_token' => $tokenHash,
                        'display_name' => Auth::user()->name,
                        'last_seen_at' => now('UTC'),
                    ])->save();

                    return ['token' => $token];
                }

                // A completed attempt can be reviewed after the deadline. A new attempt
                // is created only while the exam window remains open and quota is available.
                if ($latestAttempt && (
                    $lockedRoom->status === 'finished'
                    || ! $lockedRoom->exam_opens_at
                    || ! $lockedRoom->exam_closes_at
                    || now('UTC')->greaterThanOrEqualTo($lockedRoom->exam_closes_at)
                    || $attemptCount >= $attemptLimit
                )) {
                    $latestAttempt->forceFill([
                        'session_token' => $tokenHash,
                        'display_name' => Auth::user()->name,
                        'last_seen_at' => now('UTC'),
                    ])->save();

                    return ['token' => $token];
                }

                if ($latestAttempt) {
                    // Start a fresh attempt with a fresh token; the previous attempt stays intact.
                    $token = Str::random(64);
                    $tokenHash = hash('sha256', $token);
                    $attemptNumber = $attemptCount + 1;
                }
            }

            if ($lockedRoom->mode === 'exam') {
                if (! $lockedRoom->exam_opens_at || ! $lockedRoom->exam_closes_at) {
                    return ['error' => 'code', 'message' => 'Este examen todavía no tiene un horario de disponibilidad configurado.'];
                }
                if (now('UTC')->lt($lockedRoom->exam_opens_at)) {
                    return ['error' => 'code', 'message' => 'El examen estará disponible desde el ' . $lockedRoom->exam_opens_at->copy()->timezone('America/Lima')->format('d/m/Y H:i') . ' (hora de Lima).'];
                }
                if ($lockedRoom->status === 'finished' || now('UTC')->greaterThanOrEqualTo($lockedRoom->exam_closes_at)) {
                    return ['error' => 'code', 'message' => 'El plazo para ingresar a este examen ya terminó.'];
                }
            } elseif ($lockedRoom->status !== 'lobby') {
                return ['error' => 'code', 'message' => 'Esta partida ya comenzó o terminó.'];
            }

            if (
                ! ($lockedRoom->mode === 'exam' && $attemptCount > 0)
                && $lockedRoom->visibility === 'private'
                && $lockedRoom->password_hash
                && ! Hash::check($data['password'] ?? '', $lockedRoom->password_hash)
            ) {
                return ['error' => 'password', 'message' => 'La contraseña no es correcta.'];
            }

            $existingParticipant = $lockedRoom->participants()
                ->where('session_token', $tokenHash)
                ->first();

            if ($existingParticipant) {
                $existingParticipant->forceFill(['last_seen_at' => now()])->save();

                return ['token' => $token];
            }

            $occupiedPlaces = $lockedRoom->mode === 'exam'
                ? $lockedRoom->participants()->whereNotNull('user_id')->distinct('user_id')->count('user_id')
                : $lockedRoom->participants()->count();

            if ($occupiedPlaces >= $lockedRoom->max_players) {
                return ['error' => 'code', 'message' => 'La sala alcanzó su límite de participantes.'];
            }

            $lockedRoom->participants()->create([
                'user_id' => Auth::id(),
                'display_name' => $lockedRoom->mode === 'exam' ? Auth::user()->name : $data['display_name'],
                'avatar' => $data['avatar'] ?? '🎮',
                'session_token' => $tokenHash,
                'score' => 0,
                'joined_at' => now(),
                'last_seen_at' => now(),
                'exam_started_at' => $lockedRoom->mode === 'exam' ? now() : null,
                'exam_current_index' => 0,
                'exam_submitted_at' => null,
                'attempt_number' => $lockedRoom->mode === 'exam' ? $attemptNumber : 1,
            ]);

            if ($lockedRoom->mode === 'exam' && $lockedRoom->status === 'lobby') {
                $lockedRoom->update([
                    'status' => 'running',
                    'question_phase' => 'question',
                    'started_at' => now(),
                    'question_closed_at' => null,
                ]);
            }

            return ['token' => $token];
        });

        if (isset($result['error'])) {
            return back()->withErrors([$result['error'] => $result['message']])->withInput();
        }

        $request->session()->put('playlab_participants.' . $room->code, $result['token']);

        return redirect()->route('rooms.show', $room->code);
    }

    public function state(Request $request,string $code): JsonResponse
    {
        $room=$this->findRoom($code, false);
        $isHost=$this->isHost($room);
        $participant=$this->participantFor($room);
        abort_unless($isHost || $participant,403);

        if ($participant?->is_disqualified) {
            $attemptsUsed = $room->mode === 'exam' && $participant->user_id
                ? $room->participants()->where('user_id', $participant->user_id)->count()
                : 0;
            $nowUtc = now('UTC');
            $attemptLimit = max(1, (int) ($room->exam_attempt_limit ?? 1));
            $canRetry = $room->mode === 'exam'
                && $room->status !== 'finished'
                && $room->exam_opens_at
                && $room->exam_closes_at
                && $nowUtc->greaterThanOrEqualTo($room->exam_opens_at)
                && $nowUtc->lessThan($room->exam_closes_at)
                && $attemptsUsed < $attemptLimit;

            return response()->json([
                'disqualified'=>true,
                'message'=>'Tu intento fue anulado por superar el límite de salidas de pantalla completa.',
                'exit_count'=>$participant->fullscreen_exit_count,
                'exit_limit'=>$room->fullscreen_exit_limit,
                'code'=>$room->code,
                'display_name'=>$participant->display_name,
                'can_retry'=>(bool) $canRetry,
                'attempts_used'=>$attemptsUsed,
                'attempt_limit'=>$attemptLimit,
            ],403);
        }

        if ($room->mode === 'exam') {
            $room = $this->syncExamWindow($room);

            return $this->examState($room, $isHost, $participant);
        }

        // El cierre del temporizador y el registro de respuestas usan el mismo bloqueo
        // para que no se pierda una respuesta válida por una carrera entre peticiones.
        if ($room->status === 'running' && $room->question_phase === 'question' && $room->question_started_at) {
            $activeQuestion = $this->currentQuestion($room);
            $limit = (int) ($activeQuestion?->time_limit_seconds ?: $room->quiz->time_limit_seconds ?: 20);

            if ($activeQuestion && now()->greaterThanOrEqualTo($room->question_started_at->copy()->addSeconds($limit))) {
                DB::transaction(function () use ($room): void {
                    $lockedRoom = GameRoom::whereKey($room->id)->lockForUpdate()->firstOrFail();

                    if ($lockedRoom->status !== 'running' || $lockedRoom->question_phase !== 'question' || ! $lockedRoom->question_started_at) {
                        return;
                    }

                    $lockedQuestion = $this->currentQuestion($lockedRoom);
                    if (! $lockedQuestion) {
                        return;
                    }

                    $lockedLimit = (int) ($lockedQuestion->time_limit_seconds ?: $lockedRoom->quiz()->value('time_limit_seconds') ?: 20);
                    if (now()->greaterThanOrEqualTo($lockedRoom->question_started_at->copy()->addSeconds($lockedLimit))) {
                        $lockedRoom->update(['question_phase' => 'reveal', 'question_closed_at' => now()]);
                    }
                });

                $room->refresh();
                $room->load('quiz');
            }
        }

        // La actividad del anfitrión mantiene viva la sala; se limita a una escritura cada 20 segundos.
        if (
            $isHost
            && $room->mode === 'game'
            && in_array($room->status, ['lobby', 'running'], true)
            && (! $room->updated_at || $room->updated_at->lte(now('UTC')->subSeconds(20)))
        ) {
            $room->touch();
        }

        // Evita una escritura por cada sondeo (1,5 s) y reduce la contención en MySQL.
        if ($participant && (! $participant->last_seen_at || $participant->last_seen_at->lte(now()->subSeconds(20)))) {
            $participant->forceFill(['last_seen_at' => now()])->save();
        }
        $room->load(['participants' => fn ($query) => $query
            ->withCount([
                'answers as correct_answers_count' => fn ($answers) => $answers->where('is_correct', true),
            ])
            ->withSum([
                'answers as correct_response_time_ms' => fn ($answers) => $answers->where('is_correct', true),
            ], 'response_time_ms')
            ->orderByDesc('score')
            ->orderByDesc('correct_answers_count')
            ->orderByRaw('COALESCE(correct_response_time_ms, 0) ASC')
            ->orderBy('id')]);
        $visibleParticipants = $room->mode === 'exam' && ! $isHost
            ? $room->participants->where('id', $participant?->id)
            : $room->participants;

        $data=[
            'code'=>$room->code,'title'=>$room->title,'status'=>$room->status,'phase'=>$room->question_phase,
            'mode'=>$room->mode,'grade_max'=>(float)$room->grade_max,
            'current_index'=>$room->current_question_index,'total_questions'=>count($room->question_order ?? []),
            'participants'=>$visibleParticipants->map(fn($p)=>['id'=>$p->id,'name'=>$p->display_name,'avatar'=>$p->avatar,'score'=>$p->score,'disqualified'=>(bool)$p->is_disqualified,'fullscreen_exit_count'=>(int)$p->fullscreen_exit_count]),
            'participant_count'=>$room->participants->count(),
            'active_participant_count'=>$room->participants->where('is_disqualified', false)->count(),
            'is_host'=>$isHost,'my_participant_id'=>$participant?->id,
            'lock_keyboard'=>(bool)$room->lock_keyboard,
            'require_fullscreen'=>(bool)$room->require_fullscreen,
            'fullscreen_exit_limit'=>(int)$room->fullscreen_exit_limit,
            'my_fullscreen_exit_count'=>(int)($participant?->fullscreen_exit_count ?? 0),
            'started_at'=>$room->question_started_at?->toIso8601String(),
            'closed_at'=>$room->question_closed_at?->toIso8601String(),
        ];
        if($room->status==='running' && $room->question_phase==='question'){
            $question=$this->currentQuestion($room);
            if($question){
                $order=$room->option_orders[(string)$question->id] ?? $question->options->pluck('id')->all();
                $options=$question->options->keyBy('id');
                $myAnswer = $participant
                    ? GameAnswer::where('game_room_id', $room->id)
                        ->where('game_participant_id', $participant->id)
                        ->where('question_id', $question->id)
                        ->first()
                    : null;

                $data['my_answer'] = (bool) $myAnswer;
                $data['my_answer_result'] = $room->mode === 'exam' && ! $isHost
                    ? null
                    : ($myAnswer ? [
                        'is_correct' => (bool) $myAnswer->is_correct,
                        'points_awarded' => (int) $myAnswer->points_awarded,
                        'response_time_ms' => (int) $myAnswer->response_time_ms,
                    ] : null);

                $data['question']=[
                    'id'=>$question->id,
                    'text'=>$question->question_text,'category'=>$question->category,'type'=>$question->question_type,
                    'image_url'=>$question->image_path ? asset($question->image_path) : null,
                    'audio_url'=>$question->audio_path ? asset($question->audio_path) : null,
                    'youtube_video_id'=>$question->youtube_video_id,
                    'youtube_start_seconds'=>(int)($question->youtube_start_seconds ?? 0),
                    'youtube_end_seconds'=>$question->youtube_end_seconds ? (int)$question->youtube_end_seconds : null,
                    'time_limit'=>$question->time_limit_seconds ?: $room->quiz->time_limit_seconds,
                    'options'=>collect($order)->map(fn($id)=>['id'=>$id,'text'=>$options[$id]->option_text ?? ''])->values(),
                ];
            }
        } elseif($room->question_phase==='reveal'){
            $question=$this->currentQuestion($room);
            if($question){
                $order=$room->option_orders[(string)$question->id] ?? $question->options->pluck('id')->all();
                $options=$question->options->keyBy('id');

                $myAnswer = $participant
                    ? GameAnswer::where('game_room_id', $room->id)
                        ->where('game_participant_id', $participant->id)
                        ->where('question_id', $question->id)
                        ->first()
                    : null;

                $data['my_answer'] = (bool) $myAnswer;
                $data['my_answer_result'] = $room->mode === 'exam' && ! $isHost
                    ? null
                    : ($myAnswer ? [
                        'is_correct' => (bool) $myAnswer->is_correct,
                        'points_awarded' => (int) $myAnswer->points_awarded,
                        'response_time_ms' => (int) $myAnswer->response_time_ms,
                    ] : null);

                $data['question'] = [
                    'id' => $question->id,
                    'text' => $question->question_text,
                    'category' => $question->category,
                    'type' => $question->question_type,
                    'image_url' => $question->image_path ? asset($question->image_path) : null,
                    'audio_url' => $question->audio_path ? asset($question->audio_path) : null,
                    'youtube_video_id' => $question->youtube_video_id,
                    'youtube_start_seconds' => (int) ($question->youtube_start_seconds ?? 0),
                    'youtube_end_seconds' => $question->youtube_end_seconds ? (int) $question->youtube_end_seconds : null,
                    'options' => collect($order)->map(fn ($id) => [
                        'id' => $id,
                        'text' => $options[$id]->option_text ?? '',
                    ])->values(),
                ];

                if ($room->mode !== 'exam' || $isHost) {
                    $data['question']['explanation'] = $question->explanation;
                    $data['question']['correct_option_ids'] = $question->options
                        ->where('is_correct', true)->pluck('id')->values();
                    $data['question']['answer_summary'] = $this->answerSummary($room, $question);
                }
            }
        }
        $data['leaderboard'] = $room->mode === 'exam' && ! $isHost
            ? []
            : $room->participants->where('is_disqualified', false)->take(10)->values()->map(fn ($p, $i) => [
                'position' => $i + 1, 'name' => $p->display_name, 'avatar' => $p->avatar, 'score' => $p->score,
            ]);

        if ($room->status === 'finished' || $room->question_phase === 'finished') {
            $totalQuestions = count($room->question_order ?? []);

            $answerStats = $room->answers()
                ->select('game_participant_id')
                ->selectRaw('SUM(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END) AS correct_count')
                ->selectRaw('SUM(CASE WHEN is_correct = 0 THEN 1 ELSE 0 END) AS incorrect_count')
                ->selectRaw('COUNT(*) AS answered_count')
                ->groupBy('game_participant_id')
                ->get()
                ->keyBy('game_participant_id');

            $finalResults = $room->participants
                ->where('is_disqualified', false)
                ->map(function ($player) use ($answerStats, $totalQuestions, $room): array {
                    $stats = $answerStats->get($player->id);
                    $correct = (int) ($stats?->correct_count ?? 0);
                    $incorrect = (int) ($stats?->incorrect_count ?? 0);
                    $answered = (int) ($stats?->answered_count ?? 0);
                    $unanswered = max(0, $totalQuestions - $answered);
                    $denominator = max(1, $totalQuestions);

                    return [
                        'id' => $player->id,
                        'name' => $player->display_name,
                        'avatar' => $player->avatar,
                        'score' => (int) $player->score,
                        'correct_count' => $correct,
                        'incorrect_count' => $incorrect,
                        'unanswered_count' => $unanswered,
                        'accuracy_percent' => round(($correct / $denominator) * 100, 1),
                        'correct_percent' => round(($correct / $denominator) * 100, 1),
                        'incorrect_percent' => round(($incorrect / $denominator) * 100, 1),
                        'unanswered_percent' => round(($unanswered / $denominator) * 100, 1),
                        'correct_time_ms' => (int) ($player->correct_response_time_ms ?? 0),
                        'grade_percent' => round(($correct / $denominator) * 100, 2),
                        'grade' => round(($correct / $denominator) * (float) $room->grade_max, 2),
                    ];
                })
                ->sort(function ($a, $b) use ($room) {
                    if ($room->mode === 'exam') {
                        return ($b['grade'] <=> $a['grade'])
                            ?: ($b['correct_count'] <=> $a['correct_count'])
                            ?: ($a['id'] <=> $b['id']);
                    }

                    return ($b['score'] <=> $a['score'])
                        ?: ($b['correct_count'] <=> $a['correct_count'])
                        ?: ($a['correct_time_ms'] <=> $b['correct_time_ms'])
                        ?: ($a['id'] <=> $b['id']);
                })
                ->values()
                ->map(function ($result, $index) {
                    $result['position'] = $index + 1;

                    return $result;
                });

            $data['final_results'] = $room->mode === 'exam' && ! $isHost
                ? $finalResults->where('id', $participant?->id)->values()
                : $finalResults;
            $data['my_final_result'] = $participant
                ? $finalResults->firstWhere('id', $participant->id)
                : null;
        }

        return response()->json($data);
    }

    public function recordFullscreenExit(Request $request,string $code): JsonResponse
    {
        $room=$this->findRoom($code);
        abort_unless($room->require_fullscreen && $room->status==='running',409,'El control de pantalla completa no esta activo.');
        $participant=$this->participantFor($room);
        abort_unless($participant,403);
        abort_if($participant->is_disqualified,403,'Tu intento ya fue anulado.');

        $result=DB::transaction(function() use ($participant,$room) {
            $locked=GameParticipant::whereKey($participant->id)->lockForUpdate()->firstOrFail();

            if ($locked->is_disqualified) {
                return [
                    'count'=>(int)$locked->fullscreen_exit_count,
                    'limit'=>(int)$room->fullscreen_exit_limit,
                    'disqualified'=>true,
                ];
            }

            $count=(int)$locked->fullscreen_exit_count+1;
            $limit=max(1,(int)$room->fullscreen_exit_limit);
            $disqualified=$count >= $limit;

            $locked->forceFill([
                'fullscreen_exit_count'=>$count,
                'is_disqualified'=>$disqualified,
                'disqualified_at'=>$disqualified ? now() : null,
            ])->save();

            return ['count'=>$count,'limit'=>$limit,'disqualified'=>$disqualified];
        });

        return response()->json($result + [
            'message'=>$result['disqualified']
                ? 'Tu intento fue anulado por superar el limite de salidas.'
                : 'Se registro una salida de pantalla completa.',
        ]);
    }

    public function answer(Request $request,string $code): JsonResponse
    {
        $room = $this->findRoom($code);
        $participant = $this->participantFor($room);
        abort_unless($participant, 403);
        abort_if($participant->is_disqualified, 403, 'Tu intento fue anulado por superar el limite de salidas de pantalla completa.');

        $data = $request->validate([
            'question_id' => $room->mode === 'exam'
                ? ['required', 'integer', 'exists:questions,id']
                : ['sometimes', 'nullable', 'integer', 'exists:questions,id'],
            'option_ids' => ['required', 'array', 'min:1', 'max:6'],
            'option_ids.*' => ['required', 'integer', 'distinct', 'exists:question_options,id'],
        ]);

        $selected = collect($data['option_ids'])
            ->map(fn ($value) => (int) $value)
            ->sort()
            ->values();
        $requestedQuestionId = isset($data['question_id']) ? (int) $data['question_id'] : null;

        if ($room->mode === 'exam') {
            return $this->answerExam($room, $participant, (int) $requestedQuestionId, $selected);
        }

        $result = DB::transaction(function () use ($room, $participant, $requestedQuestionId, $selected) {
            // Shared room lock allows different students to answer concurrently, while
            // host transitions (reveal/next/finish) take an exclusive lock.
            $lockedRoom = GameRoom::whereKey($room->id)->sharedLock()->firstOrFail();
            $lockedParticipant = GameParticipant::whereKey($participant->id)->lockForUpdate()->firstOrFail();

            abort_if($lockedParticipant->is_disqualified, 403, 'Tu intento fue anulado por superar el limite de salidas de pantalla completa.');

            $activeQuestionId = (int) ($lockedRoom->question_order[$lockedRoom->current_question_index] ?? 0);
            $questionId = $requestedQuestionId ?: $activeQuestionId;
            abort_unless($questionId > 0, 409, 'No hay una pregunta activa para registrar la respuesta.');

            // Idempotency is checked before the phase/deadline checks: a retry after a
            // successful save must still recover its original points after the reveal.
            $existing = GameAnswer::where('game_room_id', $lockedRoom->id)
                ->where('game_participant_id', $lockedParticipant->id)
                ->where('question_id', $questionId)
                ->first();

            if ($existing) {
                return [
                    'saved' => true,
                    'already_saved' => true,
                    'question_id' => $questionId,
                    'is_correct' => (bool) $existing->is_correct,
                    'points_awarded' => (int) $existing->points_awarded,
                    'response_time_ms' => (int) $existing->response_time_ms,
                ];
            }

            abort_unless(
                $lockedRoom->status === 'running' && $lockedRoom->question_phase === 'question',
                409,
                'La pregunta ya no está recibiendo respuestas.'
            );
            abort_unless($activeQuestionId === $questionId, 409, 'La pregunta cambió. Espera la siguiente actualización.');

            $question = Question::with('options')->findOrFail($questionId);
            $validIds = $question->options->pluck('id')->map(fn ($value) => (int) $value)->sort()->values();
            abort_unless($selected->diff($validIds)->isEmpty(), 422, 'Alternativa no válida para esta pregunta.');

            $started = $lockedRoom->question_started_at;
            abort_unless($started, 409, 'No se pudo verificar el inicio del temporizador.');

            $timeLimit = max(1, (int) ($question->time_limit_seconds ?: $lockedRoom->quiz()->value('time_limit_seconds') ?: 20));
            $now = now();
            $deadline = $started->copy()->addSeconds($timeLimit);

            // Same deadline rule as the state endpoint: at the exact deadline, submissions close.
            abort_if($now->greaterThanOrEqualTo($deadline), 409, 'Se acabó el tiempo.');

            $elapsedMilliseconds = max(0.0, (float) $started->diffInMilliseconds($now));
            $elapsed = (int) round($elapsedMilliseconds);

            $correct = $question->options
                ->where('is_correct', true)
                ->pluck('id')
                ->map(fn ($value) => (int) $value)
                ->sort()
                ->values();

            // In classic Kahoot-style scoring, partially correct multi-select answers
            // earn zero; a fully correct answer earns 50%-100% based on speed.
            $isCorrect = $selected->values()->all() === $correct->values()->all();
            $maximumPoints = max(0, (int) ($question->points ?? 1000));

            if ($lockedRoom->mode === 'exam') {
                $points = $isCorrect ? $maximumPoints : 0;
            } elseif (! $isCorrect) {
                $points = 0;
            } elseif ($elapsedMilliseconds < 500) {
                $points = $maximumPoints;
            } else {
                $speedFactor = 1 - (($elapsedMilliseconds / ($timeLimit * 1000)) / 2);
                $calculatedPoints = (int) round($maximumPoints * $speedFactor);
                $points = max((int) ceil($maximumPoints / 2), $calculatedPoints);
            }

            GameAnswer::create([
                'game_room_id' => $lockedRoom->id,
                'game_participant_id' => $lockedParticipant->id,
                'question_id' => $questionId,
                'selected_option_ids' => $selected->all(),
                'is_correct' => $isCorrect,
                'points_awarded' => $points,
                'response_time_ms' => $elapsed,
                'answered_at' => $now,
            ]);

            $lockedParticipant->increment('score', $points);

            return [
                'saved' => true,
                'already_saved' => false,
                'question_id' => $questionId,
                'is_correct' => $isCorrect,
                'points_awarded' => $points,
                'response_time_ms' => $elapsed,
            ];
        });

        if ($room->mode === 'exam') {
            $result['is_correct'] = null;
            $result['points_awarded'] = 0;
        }

        return response()->json($result);
    }

    private function answerExam(GameRoom $room, GameParticipant $participant, int $questionId, $selected): JsonResponse
    {
        $result = DB::transaction(function () use ($room, $participant, $questionId, $selected): array {
            $lockedRoom = GameRoom::whereKey($room->id)->lockForUpdate()->firstOrFail();
            $lockedParticipant = GameParticipant::whereKey($participant->id)->lockForUpdate()->firstOrFail();

            abort_if($lockedParticipant->is_disqualified, 403, 'Tu intento fue anulado por superar el limite de salidas de pantalla completa.');

            $existing = GameAnswer::where('game_room_id', $lockedRoom->id)
                ->where('game_participant_id', $lockedParticipant->id)
                ->where('question_id', $questionId)
                ->first();

            if ($existing) {
                return [
                    'saved' => true,
                    'already_saved' => true,
                    'completed' => (bool) $lockedParticipant->exam_submitted_at,
                    'next_index' => (int) $lockedParticipant->exam_current_index,
                ];
            }

            abort_unless($lockedRoom->status === 'running', 409, 'El examen no está abierto para recibir respuestas.');
            abort_if(
                ! $lockedRoom->exam_opens_at || now('UTC')->lt($lockedRoom->exam_opens_at),
                409,
                'El examen todavía no ha llegado a su hora de apertura.'
            );
            abort_if(
                ! $lockedRoom->exam_closes_at || now('UTC')->greaterThanOrEqualTo($lockedRoom->exam_closes_at),
                409,
                'El horario disponible para este examen terminó.'
            );
            abort_if($lockedParticipant->exam_submitted_at, 409, 'Ya entregaste este examen.');

            $activeQuestionId = (int) ($lockedRoom->question_order[$lockedParticipant->exam_current_index] ?? 0);
            abort_unless($activeQuestionId > 0, 409, 'No quedan preguntas pendientes.');
            abort_unless($activeQuestionId === $questionId, 409, 'La pregunta cambió. Espera la sincronización del examen.');

            $question = Question::with('options')->findOrFail($questionId);
            $validIds = $question->options->pluck('id')->map(fn ($value) => (int) $value)->sort()->values();
            abort_unless($selected->diff($validIds)->isEmpty(), 422, 'Alternativa no válida para esta pregunta.');

            $correct = $question->options
                ->where('is_correct', true)
                ->pluck('id')
                ->map(fn ($value) => (int) $value)
                ->sort()
                ->values();
            $isCorrect = $selected->values()->all() === $correct->values()->all();

            GameAnswer::create([
                'game_room_id' => $lockedRoom->id,
                'game_participant_id' => $lockedParticipant->id,
                'question_id' => $questionId,
                'selected_option_ids' => $selected->all(),
                'is_correct' => $isCorrect,
                'points_awarded' => 0,
                'response_time_ms' => $lockedParticipant->exam_started_at
                    ? (int) $lockedParticipant->exam_started_at->diffInMilliseconds(now())
                    : 0,
                'answered_at' => now(),
            ]);

            $nextIndex = (int) $lockedParticipant->exam_current_index + 1;
            $completed = $nextIndex >= count($lockedRoom->question_order ?? []);

            $lockedParticipant->forceFill([
                'exam_current_index' => $nextIndex,
                'exam_submitted_at' => $completed ? now() : null,
            ])->save();

            return [
                'saved' => true,
                'already_saved' => false,
                'is_correct' => null,
                'points_awarded' => 0,
                'completed' => $completed,
                'next_index' => $nextIndex,
            ];
        });

        return response()->json($result + [
            'is_correct' => null,
            'points_awarded' => 0,
        ]);
    }

    public function start(string $code): RedirectResponse
    {
        $room = $this->findRoom($code);
        $this->authorizeHost($room);
        abort_if($room->mode === 'exam', 409, 'Los exámenes se abren automáticamente según el horario configurado.');

        DB::transaction(function () use ($room): void {
            $lockedRoom = GameRoom::whereKey($room->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedRoom->status === 'lobby', 409);

            $activeParticipants = $lockedRoom->participants()
                ->where('is_disqualified', false)
                ->count();

            abort_if(
                $activeParticipants < 1,
                422,
                'No puedes iniciar la partida: debe ingresar al menos un participante.'
            );

            $lockedRoom->update([
                'status' => 'running',
                'question_phase' => 'question',
                'current_question_index' => 0,
                'started_at' => now(),
                'question_started_at' => now(),
                'question_closed_at' => null,
            ]);
        });

        return back()->with('success', '¡Partida iniciada!');
    }

    public function reveal(string $code): RedirectResponse
    {
        $room = $this->findRoom($code);
        $this->authorizeHost($room);
        abort_if($room->mode === 'exam', 409, 'El examen no tiene revelación de respuestas durante el intento.');

        DB::transaction(function () use ($room): void {
            $lockedRoom = GameRoom::whereKey($room->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedRoom->status === 'running' && $lockedRoom->question_phase === 'question', 409);
            $lockedRoom->update(['question_phase' => 'reveal', 'question_closed_at' => now()]);
        });

        return back();
    }

    public function next(string $code): RedirectResponse
    {
        $room = $this->findRoom($code);
        $this->authorizeHost($room);
        abort_if($room->mode === 'exam', 409, 'El examen avanza automáticamente para cada estudiante.');

        DB::transaction(function () use ($room): void {
            $lockedRoom = GameRoom::whereKey($room->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedRoom->status === 'running' && $lockedRoom->question_phase === 'reveal', 409);

            $nextIndex = $lockedRoom->current_question_index + 1;
            if ($nextIndex >= count($lockedRoom->question_order ?? [])) {
                $lockedRoom->update(['status' => 'finished', 'question_phase' => 'finished']);
                return;
            }

            $lockedRoom->update([
                'current_question_index' => $nextIndex,
                'question_phase' => 'question',
                'question_started_at' => now(),
                'question_closed_at' => null,
            ]);
        });

        return back();
    }

    public function finish(string $code): RedirectResponse
    {
        $room = $this->findRoom($code);
        $this->authorizeHost($room);

        DB::transaction(function () use ($room): void {
            $lockedRoom = GameRoom::whereKey($room->id)->lockForUpdate()->firstOrFail();
            $lockedRoom->update([
                'status' => 'finished',
                'question_phase' => 'finished',
                'question_closed_at' => now('UTC'),
            ]);
        });

        return back()->with('success', 'Partida finalizada.');
    }

    private function syncExamWindow(GameRoom $room): GameRoom
    {
        if (
            $room->mode === 'exam'
            && $room->status !== 'finished'
            && $room->exam_closes_at
            && now('UTC')->greaterThanOrEqualTo($room->exam_closes_at)
        ) {
            DB::transaction(function () use ($room): void {
                $locked = GameRoom::whereKey($room->id)->lockForUpdate()->firstOrFail();

                if (
                    $locked->mode === 'exam'
                    && $locked->status !== 'finished'
                    && $locked->exam_closes_at
                    && now('UTC')->greaterThanOrEqualTo($locked->exam_closes_at)
                ) {
                    $locked->update([
                        'status' => 'finished',
                        'question_phase' => 'finished',
                        'question_closed_at' => now(),
                    ]);
                }
            });

            $room->refresh();
            $room->load('quiz');
        }

        return $room;
    }

    private function examState(GameRoom $room, bool $isHost, ?GameParticipant $participant): JsonResponse
    {
        $total = count($room->question_order ?? []);
        $now = now('UTC');
        $available = (bool) ($room->status !== 'finished'
            && $room->exam_opens_at
            && $room->exam_closes_at
            && $now->greaterThanOrEqualTo($room->exam_opens_at)
            && $now->lessThan($room->exam_closes_at));
        $timezone = 'America/Lima';
        $defaultOpensAt = now($timezone);
        $defaultClosesAt = now($timezone)->setTime(17, 0);
        if ($defaultClosesAt->lessThanOrEqualTo($defaultOpensAt)) {
            $defaultClosesAt = $defaultOpensAt->copy()->addHours(2);
        }

        $base = [
            'code' => $room->code,
            'title' => $room->title,
            'status' => $room->status,
            'phase' => $room->status === 'finished' ? 'finished' : ($room->status === 'running' ? 'question' : 'lobby'),
            'mode' => 'exam',
            'grade_max' => (float) $room->grade_max,
            'exam_attempt_limit' => max(1, (int) ($room->exam_attempt_limit ?? 1)),
            'total_questions' => $total,
            'is_host' => $isHost,
            'exam_available' => (bool) $available,
            'exam_opens_at' => $room->exam_opens_at?->toIso8601String(),
            'exam_closes_at' => $room->exam_closes_at?->toIso8601String(),
            'exam_opens_at_input' => $room->exam_opens_at?->copy()->timezone($timezone)->format('Y-m-d\\TH:i')
                ?? $defaultOpensAt->format('Y-m-d\\TH:i'),
            'exam_closes_at_input' => $room->exam_closes_at?->copy()->timezone($timezone)->format('Y-m-d\\TH:i')
                ?? $defaultClosesAt->format('Y-m-d\\TH:i'),
            'lock_keyboard' => (bool) $room->lock_keyboard,
            'require_fullscreen' => (bool) $room->require_fullscreen,
            'fullscreen_exit_limit' => (int) $room->fullscreen_exit_limit,
            'my_fullscreen_exit_count' => (int) ($participant?->fullscreen_exit_count ?? 0),
        ];

        if ($isHost) {
            $room->load(['participants.user', 'participants.answers']);
            $attempts = $room->participants->map(function (GameParticipant $player) use ($room, $total): array {
                $answers = $player->answers;
                $correct = $answers->where('is_correct', true)->count();
                $incorrect = $answers->where('is_correct', false)->count();
                $grade = $player->is_disqualified
                    ? 0.0
                    : round(($correct / max(1, $total)) * (float) $room->grade_max, 2);
                $studentAttempts = $room->participants->where('user_id', $player->user_id);
                $bestGrade = $studentAttempts->map(function (GameParticipant $attempt) use ($room, $total): float {
                    if ($attempt->is_disqualified) {
                        return 0.0;
                    }
                    $attemptCorrect = $attempt->answers->where('is_correct', true)->count();
                    return round(($attemptCorrect / max(1, $total)) * (float) $room->grade_max, 2);
                })->max() ?? 0;

                return [
                    'id' => $player->id,
                    'attempt_number' => (int) ($player->attempt_number ?? 1),
                    'attempt_limit' => (int) ($room->exam_attempt_limit ?? 1),
                    'attempts_used' => $studentAttempts->count(),
                    'best_grade' => (float) $bestGrade,
                    'name' => $player->user?->name ?? $player->display_name,
                    'email' => $player->user?->email,
                    'progress' => min((int) $player->exam_current_index, $total),
                    'correct_count' => $correct,
                    'incorrect_count' => $incorrect,
                    'unanswered_count' => max(0, $total - $answers->count()),
                    'grade' => $grade,
                    'submitted' => (bool) $player->exam_submitted_at,
                    'disqualified' => (bool) $player->is_disqualified,
                    'started_at' => $player->exam_started_at?->toIso8601String(),
                    'submitted_at' => $player->exam_submitted_at?->toIso8601String(),
                ];
            })->values();

            $allowedEmails = $room->examInvitations()
                ->orderBy('email')
                ->pluck('email')
                ->values()
                ->all();

            return response()->json($base + [
                'invitation_only' => $allowedEmails !== [],
                'allowed_emails' => $allowedEmails,
                'current_index' => 0,
                'participants' => $attempts->map(fn ($attempt) => [
                    'id' => $attempt['id'],
                    'name' => $attempt['name'],
                    'avatar' => '🎓',
                    'score' => 0,
                    'disqualified' => $attempt['disqualified'],
                    'fullscreen_exit_count' => 0,
                ]),
                'exam_attempts' => $attempts,
                'participant_count' => $room->participants->pluck('user_id')->filter()->unique()->count(),
                'submitted_participant_count' => $room->participants->whereNotNull('exam_submitted_at')->pluck('user_id')->filter()->unique()->count(),
                'attempt_count' => $attempts->count(),
                'active_participant_count' => $attempts->where('disqualified', false)->count(),
                'leaderboard' => [],
            ]);
        }

        abort_unless($participant, 403);
        $participant->refresh();

        if ($room->status === 'finished' || $participant->exam_submitted_at) {
            $result = $this->examParticipantResult($room, $participant);

            return response()->json($base + [
                'status' => 'finished',
                'phase' => 'finished',
                'participant_completed' => true,
                'current_index' => min((int) $participant->exam_current_index, $total),
                'my_participant_id' => $participant->id,
                'my_answer_result' => null,
                'participants' => [[
                    'id' => $participant->id,
                    'name' => $participant->display_name,
                    'avatar' => '🎓',
                    'score' => 0,
                    'disqualified' => (bool) $participant->is_disqualified,
                    'fullscreen_exit_count' => (int) $participant->fullscreen_exit_count,
                ]],
                'my_final_result' => $result,
                'final_results' => [$result],
                'leaderboard' => [],
            ]);
        }

        if (! $available) {
            return response()->json(array_merge($base, [
                'phase' => 'lobby',
                'waiting_for_exam' => true,
                'participant_completed' => false,
                'current_index' => min((int) $participant->exam_current_index, $total),
                'my_participant_id' => $participant->id,
                'my_answer' => false,
                'my_answer_result' => null,
                'question' => null,
                'participants' => [[
                    'id' => $participant->id,
                    'name' => $participant->display_name,
                    'avatar' => '🎓',
                    'score' => 0,
                    'disqualified' => (bool) $participant->is_disqualified,
                    'fullscreen_exit_count' => (int) $participant->fullscreen_exit_count,
                ]],
                'leaderboard' => [],
            ]));
        }

        $index = (int) $participant->exam_current_index;
        $questionId = $room->question_order[$index] ?? null;

        if (! $questionId) {
            $participant->forceFill(['exam_submitted_at' => now()])->save();
            $result = $this->examParticipantResult($room, $participant->fresh());

            return response()->json($base + [
                'status' => 'finished',
                'phase' => 'finished',
                'participant_completed' => true,
                'current_index' => $total,
                'my_participant_id' => $participant->id,
                'my_final_result' => $result,
                'final_results' => [$result],
                'participants' => [],
                'leaderboard' => [],
            ]);
        }

        $question = Question::with('options')->findOrFail($questionId);
        $order = $room->option_orders[(string) $question->id] ?? $question->options->pluck('id')->all();
        $options = $question->options->keyBy('id');

        return response()->json($base + [
            'status' => 'running',
            'phase' => 'question',
            'participant_completed' => false,
            'current_index' => $index,
            'my_participant_id' => $participant->id,
            'my_answer' => false,
            'my_answer_result' => null,
            'participants' => [[
                'id' => $participant->id,
                'name' => $participant->display_name,
                'avatar' => '🎓',
                'score' => 0,
                'disqualified' => (bool) $participant->is_disqualified,
                'fullscreen_exit_count' => (int) $participant->fullscreen_exit_count,
            ]],
            'question' => [
                'id' => $question->id,
                'text' => $question->question_text,
                'category' => $question->category,
                'type' => $question->question_type,
                'image_url' => $question->image_path ? asset($question->image_path) : null,
                'audio_url' => $question->audio_path ? asset($question->audio_path) : null,
                'youtube_video_id' => $question->youtube_video_id,
                'youtube_start_seconds' => (int) ($question->youtube_start_seconds ?? 0),
                'youtube_end_seconds' => $question->youtube_end_seconds ? (int) $question->youtube_end_seconds : null,
                'options' => collect($order)->map(fn ($id) => [
                    'id' => $id,
                    'text' => $options[$id]->option_text ?? '',
                ])->values(),
            ],
            'leaderboard' => [],
        ]);
    }

    private function examParticipantResult(GameRoom $room, GameParticipant $participant): array
    {
        $answers = $participant->answers()->where('game_room_id', $room->id)->get();
        $total = max(1, count($room->question_order ?? []));
        $correct = $answers->where('is_correct', true)->count();
        $incorrect = $answers->where('is_correct', false)->count();
        $unanswered = max(0, $total - $answers->count());
        $percentage = round(($correct / $total) * 100, 2);
        $grade = $participant->is_disqualified
            ? 0.0
            : round(($correct / $total) * (float) $room->grade_max, 2);

        $studentAttempts = $room->participants()
            ->where('user_id', $participant->user_id)
            ->with('answers')
            ->get();
        $attemptsUsed = max(1, $studentAttempts->count());
        $bestGrade = $studentAttempts->map(function (GameParticipant $attempt) use ($room, $total): float {
            if ($attempt->is_disqualified) {
                return 0.0;
            }

            $attemptCorrect = $attempt->answers->where('is_correct', true)->count();
            return round(($attemptCorrect / $total) * (float) $room->grade_max, 2);
        })->max() ?? $grade;

        $now = now('UTC');
        $canRetry = $room->status !== 'finished'
            && $room->exam_opens_at
            && $room->exam_closes_at
            && $now->greaterThanOrEqualTo($room->exam_opens_at)
            && $now->lessThan($room->exam_closes_at)
            && $attemptsUsed < max(1, (int) ($room->exam_attempt_limit ?? 1));

        return [
            'id' => $participant->id,
            'participant_id' => $participant->id,
            'name' => $participant->user?->name ?? $participant->display_name,
            'avatar' => '🎓',
            'score' => 0,
            'position' => 1,
            'correct_count' => $correct,
            'incorrect_count' => $incorrect,
            'unanswered_count' => $unanswered,
            'correct_percent' => round(($correct / $total) * 100, 2),
            'incorrect_percent' => round(($incorrect / $total) * 100, 2),
            'unanswered_percent' => round(($unanswered / $total) * 100, 2),
            'accuracy_percent' => $percentage,
            'grade_percent' => $percentage,
            'grade' => $grade,
            'best_grade' => (float) $bestGrade,
            'grade_max' => (float) $room->grade_max,
            'attempt_number' => (int) ($participant->attempt_number ?? 1),
            'attempts_used' => $attemptsUsed,
            'attempt_limit' => max(1, (int) ($room->exam_attempt_limit ?? 1)),
            'can_retry' => (bool) $canRetry,
            'submitted' => (bool) $participant->exam_submitted_at,
            'submitted_at' => $participant->exam_submitted_at?->toIso8601String(),
        ];
    }

    private function duplicateMediaPath(?string $path, string $directory): ?string
    {
        if (! $path || ! File::exists(public_path($path))) {
            return null;
        }

        File::ensureDirectoryExists(public_path($directory));
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $filename = Str::uuid() . ($extension ? '.' . $extension : '');
        $destination = $directory . '/' . $filename;
        File::copy(public_path($path), public_path($destination));

        return $destination;
    }

    private function examEmailAllowed(GameRoom $room, string $email): bool
    {
        $invitations = DB::table('exam_invitations')
            ->where('game_room_id', $room->id);

        if (! (clone $invitations)->exists()) {
            return true;
        }

        return (clone $invitations)
            ->where('email', mb_strtolower(trim($email)))
            ->exists();
    }

    private function findRoom(string $code, bool $expireAbandoned = true): GameRoom
    {
        $room = GameRoom::with('quiz')->whereNull('archived_at')->where('code', Str::upper($code))->firstOrFail();

        if ($expireAbandoned) {
            $lifecycle = app(RoomLifecycle::class);
            $expired = $lifecycle->expireIfAbandoned($room);
            $lifecycle->closeOverdueExams();

            if ($expired || ($room->mode === 'exam' && $room->exam_closes_at && now('UTC')->greaterThanOrEqualTo($room->exam_closes_at))) {
                $room->refresh()->load('quiz');
            }
        }

        return $room;
    }
    private function isHost(GameRoom $room): bool
    {
        if (! Auth::check()) {
            return false;
        }

        $role = Auth::user()->role ?? '';
        return in_array($role, ['admin', 'teacher'], true)
            && (Auth::id() === $room->host_id || $role === 'admin');
    }
    private function authorizeHost(GameRoom $room): void { abort_unless($this->isHost($room),403); }
    private function participantFor(GameRoom $room): ?GameParticipant
    {
        $token=session('playlab_participants.'.$room->code);
        if(!$token) return null;
        return $room->participants()->where('session_token',hash('sha256',$token))->first();
    }
    private function currentQuestion(GameRoom $room): ?Question
    {
        $id=$room->question_order[$room->current_question_index] ?? null;
        return $id ? Question::with('options')->find($id) : null;
    }
    private function answerSummary(GameRoom $room,Question $question): array
    {
        return $room->answers()->where('question_id',$question->id)->with('participant')->get()
            ->map(fn($answer)=>['name'=>$answer->participant->display_name,'correct'=>$answer->is_correct,'points'=>$answer->points_awarded,'time_ms'=>$answer->response_time_ms])
            ->sortBy('time_ms')->values()->all();
    }
}
