<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionAiImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_valid_questions_from_fenced_json(): void
    {
        $user = User::factory()->create();
        $quiz = $this->makeQuiz($user);

        $payload = [
            'questions' => [[
                'category' => 'Redes',
                'question' => '¿Qué función cumple DNS?',
                'type' => 'single_choice',
                'explanation' => 'DNS resuelve nombres de dominio.',
                'options' => [
                    ['text' => 'Resuelve nombres de dominio a direcciones IP', 'correct' => true],
                    ['text' => 'Asigna direcciones IP automáticamente', 'correct' => false],
                    ['text' => 'Cifra archivos del equipo', 'correct' => false],
                    ['text' => 'Mide la velocidad de impresión', 'correct' => false],
                ],
            ]],
        ];

        $fence = str_repeat(chr(96), 3);
        $json = $fence . "json\n" . json_encode($payload, JSON_UNESCAPED_UNICODE) . "\n" . $fence;

        $response = $this->actingAs($user)->post(
            route('questions.import-ai', $quiz),
            ['questions_json' => $json]
        );

        $response->assertRedirect(route('quizzes.edit', $quiz));
        $this->assertDatabaseHas('questions', [
            'quiz_id' => $quiz->id,
            'question_text' => '¿Qué función cumple DNS?',
            'question_type' => 'single_choice',
        ]);

        $question = $quiz->questions()->firstOrFail();
        $this->assertSame(4, $question->options()->count());
        $this->assertSame(1, $question->options()->where('is_correct', true)->count());
    }

    public function test_it_rejects_multiple_choice_questions_with_only_one_correct_option(): void
    {
        $user = User::factory()->create();
        $quiz = $this->makeQuiz($user);

        $payload = [
            'questions' => [[
                'category' => 'Sistemas operativos',
                'question' => '¿Cuáles son sistemas operativos?',
                'type' => 'multiple_choice',
                'explanation' => 'Selecciona los dos sistemas.',
                'options' => [
                    ['text' => 'Linux', 'correct' => true],
                    ['text' => 'Windows', 'correct' => false],
                    ['text' => 'HDMI', 'correct' => false],
                    ['text' => 'Ethernet', 'correct' => false],
                ],
            ]],
        ];

        $response = $this->actingAs($user)->from(route('quizzes.edit', $quiz))->post(
            route('questions.import-ai', $quiz),
            ['questions_json' => json_encode($payload, JSON_UNESCAPED_UNICODE)]
        );

        $response->assertRedirect(route('quizzes.edit', $quiz));
        $response->assertSessionHasErrors('questions_json');
        $this->assertDatabaseCount('questions', 0);
    }

    public function test_a_user_cannot_import_questions_into_another_users_quiz(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $quiz = $this->makeQuiz($owner);

        $response = $this->actingAs($otherUser)->post(
            route('questions.import-ai', $quiz),
            ['questions_json' => '{"questions": []}']
        );

        $response->assertForbidden();
        $this->assertDatabaseCount('questions', 0);
    }

    private function makeQuiz(User $user): Quiz
    {
        return Quiz::create([
            'user_id' => $user->id,
            'title' => 'Cuestionario de prueba',
            'description' => 'Pruebas del importador IA',
            'time_limit_seconds' => 20,
            'randomize_questions' => true,
            'randomize_answers' => true,
            'is_published' => false,
            'is_template' => false,
        ]);
    }
}
