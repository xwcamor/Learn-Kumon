<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BulkQuestionDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_delete_multiple_questions_and_each_is_audited(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $quiz = $this->makeQuiz($teacher, 'Banco de prueba');
        $first = $this->makeQuestion($quiz, 'Pregunta uno');
        $second = $this->makeQuestion($quiz, 'Pregunta dos');

        $this->actingAs($teacher)
            ->delete(route('questions.bulk-destroy', $quiz), [
                'question_ids' => [$first->id, $second->id],
                'reason' => 'Contenido duplicado en el banco.',
            ])
            ->assertRedirect(route('quizzes.edit', $quiz))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('questions', ['id' => $first->id]);
        $this->assertDatabaseMissing('questions', ['id' => $second->id]);
        $this->assertSame(2, AuditLog::query()->where('action', 'question.deleted')->count());
        $this->assertDatabaseHas('audit_logs', [
            'subject_type' => 'question',
            'subject_id' => $first->id,
            'action' => 'question.deleted',
            'reason' => 'Contenido duplicado en el banco.',
        ]);
    }

    public function test_bulk_delete_rejects_a_question_from_another_quiz(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $quiz = $this->makeQuiz($teacher, 'Banco propio');
        $otherQuiz = $this->makeQuiz($teacher, 'Otro banco');
        $foreignQuestion = $this->makeQuestion($otherQuiz, 'No pertenece');

        $this->actingAs($teacher)
            ->from(route('quizzes.edit', $quiz))
            ->delete(route('questions.bulk-destroy', $quiz), [
                'question_ids' => [$foreignQuestion->id],
                'reason' => 'Pregunta incorrecta.',
            ])
            ->assertRedirect(route('quizzes.edit', $quiz))
            ->assertSessionHasErrors('question_ids');

        $this->assertDatabaseHas('questions', ['id' => $foreignQuestion->id]);
    }

    private function makeQuiz(User $teacher, string $title): Quiz
    {
        return Quiz::create([
            'user_id' => $teacher->id,
            'title' => $title,
            'time_limit_seconds' => 20,
            'randomize_questions' => true,
            'randomize_answers' => true,
            'is_published' => true,
        ]);
    }

    private function makeQuestion(Quiz $quiz, string $text): Question
    {
        return $quiz->questions()->create([
            'category' => 'Prueba',
            'question_text' => $text,
            'question_type' => 'single_choice',
            'points' => 1000,
            'position' => (int) $quiz->questions()->max('position') + 1,
        ]);
    }
}
