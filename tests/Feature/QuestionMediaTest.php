<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class QuestionMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_question_can_store_a_youtube_clip_with_start_and_end_seconds(): void
    {
        $teacher = User::factory()->create();
        $quiz = $this->makeQuiz($teacher);

        $this->actingAs($teacher)
            ->post(route('questions.store', $quiz), [
                'category' => 'Video',
                'question_text' => 'Observa el fragmento y responde.',
                'question_type' => 'single_choice',
                'options' => [
                    ['text' => 'Respuesta A'],
                    ['text' => 'Respuesta B'],
                ],
                'correct' => ['0'],
                'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
                'youtube_start_seconds' => 12,
                'youtube_end_seconds' => 28,
            ])
            ->assertRedirect(route('quizzes.edit', $quiz));

        $this->assertDatabaseHas('questions', [
            'quiz_id' => $quiz->id,
            'youtube_video_id' => 'dQw4w9WgXcQ',
            'youtube_start_seconds' => 12,
            'youtube_end_seconds' => 28,
        ]);
    }

    public function test_editing_a_question_saves_an_uploaded_image(): void
    {
        $teacher = User::factory()->create();
        $quiz = $this->makeQuiz($teacher);
        $question = $this->makeQuestion($quiz);

        $this->actingAs($teacher)
            ->put(route('questions.update', $question), [
                'category' => 'Multimedia',
                'question_text' => '¿Qué muestra la imagen?',
                'question_type' => 'single_choice',
                'options' => [
                    ['text' => 'Respuesta A'],
                    ['text' => 'Respuesta B'],
                ],
                'correct' => ['0'],
                'image' => UploadedFile::fake()->image('diagrama.png'),
            ])
            ->assertRedirect(route('quizzes.edit', $quiz));

        $imagePath = $question->fresh()->image_path;

        $this->assertNotNull($imagePath);
        $this->assertFileExists(public_path($imagePath));

        File::delete(public_path($imagePath));
    }

    public function test_edit_form_can_render_old_options_after_a_validation_error(): void
    {
        $teacher = User::factory()->create();
        $quiz = $this->makeQuiz($teacher);
        $question = $this->makeQuestion($quiz);

        $this->actingAs($teacher)
            ->from(route('questions.edit', $question))
            ->put(route('questions.update', $question), [
                'category' => str_repeat('x', 101),
                'question_text' => 'Pregunta de prueba',
                'question_type' => 'single_choice',
                'options' => [
                    ['text' => 'Alternativa anterior A'],
                    ['text' => 'Alternativa anterior B'],
                ],
                'correct' => ['0'],
            ])
            ->assertRedirect(route('questions.edit', $question))
            ->assertSessionHasErrors('category');

        $this->get(route('questions.edit', $question))
            ->assertOk()
            ->assertSee('Alternativa anterior A')
            ->assertSee('Alternativa anterior B');
    }

    public function test_multiple_choice_requires_at_least_two_correct_options(): void
    {
        $teacher = User::factory()->create();
        $quiz = $this->makeQuiz($teacher);

        $this->actingAs($teacher)
            ->from(route('questions.create', $quiz))
            ->post(route('questions.store', $quiz), [
                'category' => 'Validación',
                'question_text' => 'Selecciona todas las respuestas correctas.',
                'question_type' => 'multiple_choice',
                'options' => [
                    ['text' => 'Alternativa A'],
                    ['text' => 'Alternativa B'],
                ],
                'correct' => ['0'],
            ])
            ->assertRedirect(route('questions.create', $quiz))
            ->assertSessionHasErrors('correct');
    }

    private function makeQuiz(User $teacher): Quiz
    {
        return Quiz::create([
            'user_id' => $teacher->id,
            'title' => 'Pruebas de multimedia',
            'time_limit_seconds' => 20,
            'randomize_questions' => false,
            'randomize_answers' => false,
            'is_published' => false,
            'is_template' => false,
        ]);
    }

    private function makeQuestion(Quiz $quiz)
    {
        $question = $quiz->questions()->create([
            'category' => 'Multimedia',
            'question_text' => 'Pregunta original',
            'question_type' => 'single_choice',
            'points' => 1000,
            'position' => 1,
        ]);

        $question->options()->create([
            'option_text' => 'Opción A',
            'is_correct' => true,
            'position' => 1,
        ]);
        $question->options()->create([
            'option_text' => 'Opción B',
            'is_correct' => false,
            'position' => 2,
        ]);

        return $question;
    }
}
