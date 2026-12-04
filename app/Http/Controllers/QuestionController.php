<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\Quiz;
use App\Support\AuditTrail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class QuestionController
{
    public function create(Quiz $quiz): View
    {
        $this->authorizeQuiz($quiz);
        return view('questions.create',compact('quiz'));
    }

    public function store(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->authorizeQuiz($quiz);
        $data=$this->validateQuestion($request);
        $question=$quiz->questions()->create([
            'category'=>$data['category'] ?? 'General','question_text'=>$data['question_text'],
            'question_type'=>$data['question_type'],'explanation'=>$data['explanation'] ?? null,
            'time_limit_seconds'=>$data['time_limit_seconds'] ?? null,'points'=>$data['points'] ?? 1000,
            'position'=>(int)$quiz->questions()->max('position')+1,
        ]);
        $this->saveQuestionMedia($request, $question);
        foreach ($data['options'] as $index=>$option) {
            $question->options()->create([
                'option_text'=>$option['text'],'is_correct'=>in_array((string)$index,$data['correct'] ?? [],true),
                'position'=>$index+1,
            ]);
        }
        $this->syncExamRoomQuestionOrders($quiz);
        AuditTrail::record(
            'question.created',
            'question',
            (int) $question->id,
            Str::limit($question->question_text, 185),
            'Se agregó una pregunta al cuestionario.',
            null,
            ['quiz_id' => $quiz->id, 'quiz_title' => $quiz->title]
        );
        return redirect()->route('quizzes.edit',$quiz)->with('success','Pregunta agregada.');
    }

    public function edit(Question $question): View
    {
        $this->authorizeQuiz($question->quiz);
        $question->load('options');
        return view('questions.edit',compact('question'));
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        $this->authorizeQuiz($question->quiz);
        $beforeText = $question->question_text;
        $data=$this->validateQuestion($request);
        $question->update([
            'category'=>$data['category'] ?? 'General','question_text'=>$data['question_text'],
            'question_type'=>$data['question_type'],'explanation'=>$data['explanation'] ?? null,
            'time_limit_seconds'=>$data['time_limit_seconds'] ?? null,'points'=>$data['points'] ?? 1000,
        ]);
        $question->options()->delete();
        foreach ($data['options'] as $index=>$option) {
            $question->options()->create([
                'option_text'=>$option['text'],
                'is_correct'=>in_array((string)$index,$data['correct'] ?? [],true),
                'position'=>$index+1,
            ]);
        }

        // Apply image/audio uploads and removals on edits as well as on creation.
        $this->saveQuestionMedia($request, $question);
        $this->syncExamRoomQuestionOrders($question->quiz);
        AuditTrail::record(
            'question.updated',
            'question',
            (int) $question->id,
            Str::limit($question->question_text, 185),
            'Se actualizó el contenido de una pregunta.',
            null,
            ['quiz_id' => $question->quiz->id, 'quiz_title' => $question->quiz->title, 'before' => $beforeText]
        );

        return redirect()->route('quizzes.edit',$question->quiz)->with('success','Pregunta actualizada.');
    }

    public function destroy(Request $request, Question $question): RedirectResponse
    {
        $this->authorizeQuiz($question->quiz);
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        $quiz = $question->quiz;
        $questionName = $question->question_text;
        $questionId = (int) $question->id;
        foreach ([$question->image_path, $question->audio_path] as $mediaPath) {
            if ($mediaPath) {
                File::delete(public_path($mediaPath));
            }
        }
        $question->delete();
        $this->syncExamRoomQuestionOrders($quiz);

        AuditTrail::record(
            'question.deleted',
            'question',
            $questionId,
            Str::limit($questionName, 185),
            'Se eliminó una pregunta del cuestionario.',
            $data['reason'],
            ['quiz_id' => $quiz->id, 'quiz_title' => $quiz->title]
        );

        return back()->with('success','Pregunta eliminada. La acción quedó registrada en auditoría.');
    }

    public function bulkDestroy(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        $data = $request->validate([
            'question_ids' => ['required', 'array', 'min:1', 'max:200'],
            'question_ids.*' => ['required', 'integer', 'distinct', 'min:1'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $ids = array_map('intval', $data['question_ids']);
        $questions = $quiz->questions()->whereIn('id', $ids)->get();

        if ($questions->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'question_ids' => 'Una o más preguntas no pertenecen a este cuestionario. Actualiza la página e inténtalo de nuevo.',
            ]);
        }

        $deletedCount = $questions->count();

        DB::transaction(function () use ($questions, $quiz, $data, $deletedCount): void {
            foreach ($questions as $question) {
                $questionName = $question->question_text;
                $questionId = (int) $question->id;

                foreach ([$question->image_path, $question->audio_path] as $mediaPath) {
                    if ($mediaPath) {
                        File::delete(public_path($mediaPath));
                    }
                }

                $question->delete();

                AuditTrail::record(
                    'question.deleted',
                    'question',
                    $questionId,
                    Str::limit($questionName, 185),
                    'Se eliminó una pregunta mediante una operación de eliminación múltiple.',
                    $data['reason'],
                    [
                        'quiz_id' => $quiz->id,
                        'quiz_title' => $quiz->title,
                        'bulk' => true,
                        'bulk_count' => $deletedCount,
                    ]
                );
            }
        });

        $this->syncExamRoomQuestionOrders($quiz);

        return redirect()->route('quizzes.edit', $quiz)
            ->with('success', $deletedCount . ' pregunta(s) eliminada(s). Cada eliminación quedó registrada en auditoría.');
    }

    public function importAi(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        $validated = $request->validate([
            'questions_json' => ['required', 'string', 'max:400000'],
        ]);

        $jsonContent = trim($validated['questions_json']);
        $codeFence = str_repeat(chr(96), 3);
        if (str_starts_with($jsonContent, $codeFence . 'json')) {
            $jsonContent = substr($jsonContent, strlen($codeFence . 'json'));
        } elseif (str_starts_with($jsonContent, $codeFence)) {
            $jsonContent = substr($jsonContent, strlen($codeFence));
        }
        if (str_ends_with(trim($jsonContent), $codeFence)) {
            $jsonContent = substr(rtrim($jsonContent), 0, -strlen($codeFence));
        }

        try {
            $payload = json_decode(trim($jsonContent), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw ValidationException::withMessages([
                'questions_json' => 'El contenido no es JSON válido. Copia el bloque completo que generó la IA.',
            ]);
        }

        $items = is_array($payload) ? ($payload['questions'] ?? null) : null;

        if (! is_array($items) || ! array_is_list($items) || count($items) < 1 || count($items) > 50) {
            throw ValidationException::withMessages([
                'questions_json' => 'El JSON debe contener una lista "questions" con entre 1 y 50 preguntas.',
            ]);
        }

        $normalized = [];

        foreach ($items as $index => $item) {
            $number = $index + 1;
            if (! is_array($item)) {
                throw ValidationException::withMessages([
                    'questions_json' => "La pregunta {$number} tiene un formato incorrecto.",
                ]);
            }

            $rawText = $item['question'] ?? null;
            $rawCategory = $item['category'] ?? 'General';
            $rawExplanation = $item['explanation'] ?? '';

            if (! is_string($rawText) || ! is_string($rawCategory) || ! is_string($rawExplanation)) {
                throw ValidationException::withMessages([
                    'questions_json' => "La pregunta {$number} contiene campos de texto con formato incorrecto.",
                ]);
            }

            $text = trim($rawText);
            $category = trim($rawCategory);
            $type = $item['type'] ?? 'single_choice';
            $explanation = trim($rawExplanation);
            $options = $item['options'] ?? null;

            if ($text === '' || mb_strlen($text) > 2000) {
                throw ValidationException::withMessages([
                    'questions_json' => "La pregunta {$number} debe tener un enunciado de 1 a 2.000 caracteres.",
                ]);
            }

            if ($category === '') {
                $category = 'General';
            }

            if (mb_strlen($category) > 100 || mb_strlen($explanation) > 2000) {
                throw ValidationException::withMessages([
                    'questions_json' => "La categoría o explicación de la pregunta {$number} excede el límite permitido.",
                ]);
            }

            if (! in_array($type, ['single_choice', 'multiple_choice', 'true_false'], true)) {
                throw ValidationException::withMessages([
                    'questions_json' => "El tipo de pregunta {$number} no es compatible.",
                ]);
            }

            if (! is_array($options) || ! array_is_list($options) || count($options) < 2 || count($options) > 6) {
                throw ValidationException::withMessages([
                    'questions_json' => "La pregunta {$number} debe incluir entre 2 y 6 alternativas.",
                ]);
            }

            $normalizedOptions = [];
            $correctCount = 0;

            foreach ($options as $optionIndex => $option) {
                if (! is_array($option)) {
                    throw ValidationException::withMessages([
                        'questions_json' => "La alternativa " . ($optionIndex + 1) . " de la pregunta {$number} no es válida.",
                    ]);
                }

                $rawOptionText = $option['text'] ?? null;
                $isCorrect = $option['correct'] ?? null;

                if (! is_string($rawOptionText) || ! is_bool($isCorrect)) {
                    throw ValidationException::withMessages([
                        'questions_json' => "Cada alternativa de la pregunta {$number} necesita texto y un valor booleano en el campo correct.",
                    ]);
                }

                $optionText = trim($rawOptionText);

                if ($optionText === '' || mb_strlen($optionText) > 500) {
                    throw ValidationException::withMessages([
                        'questions_json' => "El texto de una alternativa de la pregunta {$number} está vacío o excede 500 caracteres.",
                    ]);
                }

                if ($isCorrect) {
                    $correctCount++;
                }

                $normalizedOptions[] = [
                    'text' => $optionText,
                    'correct' => $isCorrect,
                ];
            }

            if (
                ($type === 'single_choice' && $correctCount !== 1) ||
                ($type === 'multiple_choice' && $correctCount < 2) ||
                ($type === 'true_false' && (count($normalizedOptions) !== 2 || $correctCount !== 1))
            ) {
                throw ValidationException::withMessages([
                    'questions_json' => "Revisa las respuestas correctas de la pregunta {$number}.",
                ]);
            }

            $normalized[] = [
                'category' => $category,
                'question' => $text,
                'type' => $type,
                'explanation' => $explanation !== '' ? $explanation : null,
                'options' => $normalizedOptions,
            ];
        }

        DB::transaction(function () use ($quiz, $normalized) {
            $position = (int) $quiz->questions()->max('position');

            foreach ($normalized as $item) {
                $position++;

                $question = $quiz->questions()->create([
                    'category' => $item['category'],
                    'question_text' => $item['question'],
                    'question_type' => $item['type'],
                    'explanation' => $item['explanation'],
                    'time_limit_seconds' => null,
                    'points' => 1000,
                    'position' => $position,
                ]);

                foreach ($item['options'] as $optionIndex => $option) {
                    $question->options()->create([
                        'option_text' => $option['text'],
                        'is_correct' => $option['correct'],
                        'position' => $optionIndex + 1,
                    ]);
                }
            }
        });

        $this->syncExamRoomQuestionOrders($quiz);

        return redirect()->route('quizzes.edit', $quiz)
            ->with('success', 'Se importaron ' . count($normalized) . ' preguntas. Revísalas antes de publicar el cuestionario.');
    }

    private function saveQuestionMedia(Request $request, Question $question): void
    {
        $updates = [];

        foreach (['image' => 'image_path', 'audio' => 'audio_path'] as $input => $column) {
            $remove = $request->boolean('remove_' . $input);
            if ($remove && $question->{$column}) {
                File::delete(public_path($question->{$column}));
                $updates[$column] = null;
            }

            if ($request->hasFile($input)) {
                if ($question->{$column}) {
                    File::delete(public_path($question->{$column}));
                }

                $directory = public_path('media/questions');
                File::ensureDirectoryExists($directory);
                $extension = $request->file($input)->getClientOriginalExtension();
                $filename = Str::uuid() . '.' . strtolower($extension);
                $request->file($input)->move($directory, $filename);
                $updates[$column] = 'media/questions/' . $filename;
            }
        }

        $videoId = $this->youtubeVideoId($request->input('youtube_url'));
        $start = $request->input('youtube_start_seconds');
        $end = $request->input('youtube_end_seconds');

        if ($end !== null && $start !== null && (int) $end <= (int) $start) {
            throw ValidationException::withMessages([
                'youtube_end_seconds' => 'El segundo final debe ser mayor que el segundo de inicio.',
            ]);
        }

        $updates['youtube_video_id'] = $videoId;
        $updates['youtube_start_seconds'] = $videoId ? ($start !== null ? (int) $start : 0) : null;
        $updates['youtube_end_seconds'] = $videoId && $end !== null ? (int) $end : null;

        $question->update($updates);
    }

    private function youtubeVideoId(?string $url): ?string
    {
        if (! filled($url)) {
            return null;
        }

        $parts = parse_url(trim($url));
        $host = strtolower($parts['host'] ?? '');
        if (! in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be'], true)) {
            throw ValidationException::withMessages(['youtube_url' => 'Usa un enlace válido de YouTube.']);
        }

        $path = trim($parts['path'] ?? '', '/');
        $id = null;

        if (str_contains($host, 'youtu.be')) {
            $id = explode('/', $path)[0] ?? null;
        } elseif ($path === 'watch') {
            parse_str($parts['query'] ?? '', $query);
            $id = $query['v'] ?? null;
        } elseif (preg_match('~^(?:embed|shorts|live)/([A-Za-z0-9_-]{11})$~', $path, $match)) {
            $id = $match[1];
        }

        if (! is_string($id) || ! preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
            throw ValidationException::withMessages(['youtube_url' => 'No se pudo reconocer el identificador del video de YouTube.']);
        }

        return $id;
    }

    private function authorizeQuiz(Quiz $quiz): void
    {
        abort_unless($quiz->user_id===Auth::id() || (Auth::user()->role ?? '')==='admin',403);
        abort_if($quiz->archived_at, 409, 'El cuestionario está archivado. Restáuralo desde Papelera para editar sus preguntas.');
        abort_if(
            $quiz->rooms()->whereHas('answers')->exists(),
            409,
            'El banco de preguntas está protegido porque ya existen respuestas registradas en una sala. No se puede modificar sin poner en riesgo el historial.'
        );
    }

    private function syncExamRoomQuestionOrders(Quiz $quiz): void
    {
        $questions = $quiz->questions()->with('options')->get();

        $quiz->rooms()
            ->where('mode', 'exam')
            ->whereNotIn('status', ['finished', 'expired'])
            ->get()
            ->each(function ($room) use ($quiz, $questions): void {
                $questionIds = $questions->pluck('id')->all();
                if ($quiz->randomize_questions) {
                    shuffle($questionIds);
                }

                $optionOrders = [];
                foreach ($questions as $question) {
                    $optionIds = $question->options->pluck('id')->all();
                    if ($quiz->randomize_answers) {
                        shuffle($optionIds);
                    }
                    $optionOrders[(string) $question->id] = $optionIds;
                }

                $room->forceFill([
                    'question_order' => $questionIds,
                    'option_orders' => $optionOrders,
                ])->save();
            });
    }

    private function validateQuestion(Request $request): array
    {
        $data=$request->validate([
            'category'=>['nullable','string','max:100'],'question_text'=>['required','string','max:2000'],
            'question_type'=>['required','in:single_choice,multiple_choice,true_false'],
            'explanation'=>['nullable','string','max:2000'],'time_limit_seconds'=>['nullable','integer','min:5','max:300'],
            'points'=>['nullable','integer','min:100','max:5000'],
            'options'=>['required','array','min:2','max:6'],
            'options.*.text'=>['required','string','max:500'],
            'correct'=>['required','array','min:1'],'correct.*'=>['required','integer','min:0','max:5'],
            'image'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
            'audio'=>['nullable','file','mimes:mp3,wav,ogg,m4a,aac','max:10240'],
            'youtube_url'=>['nullable','string','max:500'],
            'youtube_start_seconds'=>['nullable','integer','min:0','max:86400'],
            'youtube_end_seconds'=>['nullable','integer','min:1','max:86400'],
            'remove_image'=>['sometimes','boolean'],
            'remove_audio'=>['sometimes','boolean'],
        ]);
        $optionCount=count($data['options']);
        $correct=array_unique(array_map('strval',$data['correct']));
        foreach ($correct as $index) {
            if ((int)$index >= $optionCount) throw ValidationException::withMessages(['correct'=>'La respuesta correcta seleccionada no existe.']);
        }
        if ($data['question_type']==='single_choice' && count($correct)!==1) {
            throw ValidationException::withMessages(['correct'=>'Selecciona exactamente una respuesta correcta.']);
        }
        if ($data['question_type']==='multiple_choice' && count($correct)<2) {
            throw ValidationException::withMessages(['correct'=>'Selecciona al menos dos respuestas correctas para una pregunta de selección múltiple.']);
        }
        if ($data['question_type']==='true_false' && $optionCount!==2) {
            throw ValidationException::withMessages(['options'=>'Verdadero/falso debe tener exactamente dos alternativas.']);
        }
        if ($data['question_type']==='true_false' && count($correct)!==1) {
            throw ValidationException::withMessages(['correct'=>'Verdadero/Falso debe tener exactamente una respuesta correcta.']);
        }
        $data['correct']=$correct;
        $data['youtube_video_id'] = $this->youtubeVideoId($data['youtube_url'] ?? null);

        $start = $data['youtube_start_seconds'] ?? null;
        $end = $data['youtube_end_seconds'] ?? null;
        if ($end !== null && $start !== null && (int) $end <= (int) $start) {
            throw ValidationException::withMessages([
                'youtube_end_seconds' => 'El segundo final debe ser mayor que el segundo de inicio.',
            ]);
        }

        return $data;
    }
}
