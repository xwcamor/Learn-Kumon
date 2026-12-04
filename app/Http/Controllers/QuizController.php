<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Support\AuditTrail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class QuizController
{
    public function index(): View
    {
        $user = Auth::user();
        $isManager = in_array($user->role ?? '', ['admin', 'teacher'], true);

        // Paginate the owner's collection in SQL. Never fetch all quizzes and filter a
        // Collection afterwards: the database returns only the current page (12 rows).
        $quizzes = Quiz::query()
            ->select([
                'id', 'user_id', 'title', 'description', 'time_limit_seconds',
                'is_published', 'is_template', 'purpose', 'is_shared', 'created_at',
            ])
            ->withCount('questions')
            ->where('user_id', $user->id)
            ->whereNull('archived_at')
            ->where('is_template', false)
            ->where('is_shared', false)
            ->latest('created_at')
            ->paginate(12)
            ->withQueryString();

        // Institutional shared banks are a separate, independently paginated list.
        // Students do not receive this query at all.
        $sharedQuizzes = $isManager
            ? Quiz::query()
                ->select([
                    'id', 'user_id', 'title', 'description', 'time_limit_seconds',
                    'is_published', 'is_template', 'purpose', 'is_shared', 'created_at',
                ])
                ->with(['user:id,name'])
                ->withCount('questions')
                ->whereNull('archived_at')
                ->where('is_template', false)
                ->where('is_shared', true)
                ->latest('created_at')
                ->paginate(6, ['*'], 'shared_page')
                ->withQueryString()
            : collect();

        $templates = Quiz::query()
            ->withCount('questions')
            ->whereNull('archived_at')
            ->where('is_template', true)
            ->whereIn('purpose', $isManager ? ['quiz', 'exam'] : ['quiz'])
            ->orderBy('purpose')
            ->limit(2)
            ->get();

        return view('quizzes.index', compact('quizzes', 'sharedQuizzes', 'templates', 'isManager'));
    }

    public function create(): View { return view('quizzes.create'); }

    public function store(Request $request): RedirectResponse
    {
        $data=$request->validate([
            'title'=>['required','string','max:160'],'description'=>['nullable','string','max:2000'],
            'time_limit_seconds'=>['required','integer','min:5','max:300'],
            'randomize_questions'=>['sometimes','boolean'],'randomize_answers'=>['sometimes','boolean'],
            'background'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
        ]);
        unset($data['background']);
        $data['user_id']=Auth::id();
        $data['purpose']='quiz';
        $data['is_shared']=false;
        $data['is_template']=false;
        $data['randomize_questions']=$request->boolean('randomize_questions');
        $data['randomize_answers']=$request->boolean('randomize_answers');
        $data['is_published']=false;
        $quiz = Quiz::create($data);
        $this->saveQuizBackground($request, $quiz);
        AuditTrail::record('quiz.created', 'quiz', (int) $quiz->id, $quiz->title, 'Cuestionario creado.');

        return redirect()->route('quizzes.edit', $quiz)
            ->with('success', 'Cuestionario creado. Puedes agregar preguntas manualmente o generarlas con el asistente de IA.');
    }

    public function edit(Quiz $quiz): View
    {
        abort_unless($quiz->user_id === Auth::id() || (Auth::user()->role ?? '') === 'admin', 403);
        abort_if($quiz->archived_at, 409, 'Este cuestionario está archivado. Restáuralo desde Papelera para editarlo.');

        $quiz->load('questions.options');

        return view('quizzes.edit', compact('quiz'));
    }

    public function update(Request $request, Quiz $quiz): RedirectResponse
    {
        abort_unless($quiz->user_id===Auth::id() || (Auth::user()->role ?? '')==='admin',403);
        abort_if($quiz->archived_at, 409, 'Este cuestionario está archivado.');
        $before = $quiz->only(['title', 'description', 'is_published', 'time_limit_seconds']);
        $data=$request->validate([
            'title'=>['required','string','max:160'],'description'=>['nullable','string','max:2000'],
            'time_limit_seconds'=>['required','integer','min:5','max:300'],
            'randomize_questions'=>['sometimes','boolean'],'randomize_answers'=>['sometimes','boolean'],
            'is_published'=>['sometimes','boolean'],
            'background'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
            'remove_background'=>['sometimes','boolean'],
        ]);
        $data['randomize_questions']=$request->boolean('randomize_questions');
        $data['randomize_answers']=$request->boolean('randomize_answers');
        $data['is_published']=$request->boolean('is_published');
        unset($data['background'], $data['remove_background']);
        $quiz->update($data);
        $this->saveQuizBackground($request, $quiz);
        AuditTrail::record(
            'quiz.updated',
            'quiz',
            (int) $quiz->id,
            $quiz->title,
            'Se actualizaron los datos del cuestionario.',
            null,
            ['before' => $before, 'after' => $quiz->only(['title', 'description', 'is_published', 'time_limit_seconds'])]
        );
        return redirect()->route('quizzes.index')->with('success','Cuestionario actualizado.');
    }

    public function duplicate(Quiz $quiz): RedirectResponse
    {
        $role = Auth::user()->role ?? '';
        $isManager = in_array($role, ['admin', 'teacher'], true);
        $canUseTemplate = $quiz->is_template
            && ($quiz->purpose !== 'exam' || $isManager);
        $canUseSharedBank = $quiz->is_shared && $isManager;

        abort_unless(
            $quiz->user_id === Auth::id() || $canUseTemplate || $canUseSharedBank || $role === 'admin',
            403
        );

        $quiz->load('questions.options');

        $copy = DB::transaction(function () use ($quiz) {
            $copy = Quiz::create([
                'user_id' => Auth::id(),
                'title' => str($quiz->title)->limit(145)->append(' (copia)')->toString(),
                'description' => $quiz->description,
                'time_limit_seconds' => $quiz->time_limit_seconds,
                'randomize_questions' => $quiz->randomize_questions,
                'randomize_answers' => $quiz->randomize_answers,
                'is_published' => false,
                'is_template' => false,
                'purpose' => $quiz->purpose === 'exam' ? 'exam' : 'quiz',
                'is_shared' => false,
                'background_path' => $this->duplicateMediaPath($quiz->background_path, 'media/backgrounds'),
            ]);

            foreach ($quiz->questions as $question) {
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

            return $copy;
        });

        return redirect()->route('quizzes.edit', $copy)
            ->with('success', 'Se creó una copia editable. El original compartido o la plantilla permanecen intactos.');
    }

    private function duplicateMediaPath(?string $path, string $directory): ?string
    {
        if (! $path) {
            return null;
        }

        $source = public_path($path);
        if (! File::exists($source)) {
            return null;
        }

        File::ensureDirectoryExists(public_path($directory));
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $filename = Str::uuid() . ($extension ? '.' . $extension : '');
        $destination = $directory . '/' . $filename;
        File::copy($source, public_path($destination));

        return $destination;
    }

    private function saveQuizBackground(Request $request, Quiz $quiz): void
    {
        if ($request->boolean('remove_background') && $quiz->background_path) {
            File::delete(public_path($quiz->background_path));
            $quiz->update(['background_path' => null]);
        }

        if ($request->hasFile('background')) {
            if ($quiz->background_path) {
                File::delete(public_path($quiz->background_path));
            }

            $directory = public_path('media/backgrounds');
            File::ensureDirectoryExists($directory);
            $filename = Str::uuid() . '.' . strtolower($request->file('background')->getClientOriginalExtension());
            $request->file('background')->move($directory, $filename);
            $quiz->update(['background_path' => 'media/backgrounds/' . $filename]);
        }
    }

    public function destroy(Request $request, Quiz $quiz): RedirectResponse
    {
        abort_unless($quiz->user_id===Auth::id() || (Auth::user()->role ?? '')==='admin',403);
        abort_if($quiz->is_template || $quiz->is_shared,403,'Los bancos compartidos y las plantillas institucionales están protegidos.');
        abort_if($quiz->archived_at, 409, 'El cuestionario ya está archivado.');

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $activeRooms = $quiz->rooms()
            ->whereNull('archived_at')
            ->whereIn('status', ['lobby', 'running'])
            ->count();

        if ($activeRooms > 0) {
            return back()->withErrors([
                'archive' => 'No puedes archivar este cuestionario porque tiene salas activas. Cierra o archiva primero esas salas.',
            ]);
        }

        $quiz->forceFill(['archived_at' => now('UTC')])->save();
        AuditTrail::record(
            'quiz.archived',
            'quiz',
            (int) $quiz->id,
            $quiz->title,
            'Cuestionario archivado; sus preguntas y referencias históricas se conservaron.',
            $data['reason']
        );

        return back()->with('success','Cuestionario archivado. Puedes restaurarlo desde Papelera.');
    }
}
