<?php

namespace Tests\Feature;

use App\Models\GameRoom;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ExamModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_exam_requires_student_to_sign_in_and_records_the_account(): void
    {
        [$host, $room] = $this->makeExamRoom();
        $student = User::factory()->create(['name' => 'Alumno Uno', 'email' => 'alumno@example.test']);

        $this->get(route('rooms.show', $room->code))
            ->assertRedirect(route('login'));

        $this->actingAs($student)
            ->post(route('rooms.join'), [
                'code' => $room->code,
                'display_name' => $student->name,
                'avatar' => '🎓',
            ])
            ->assertRedirect(route('rooms.show', $room->code));

        $this->assertDatabaseHas('game_participants', [
            'game_room_id' => $room->id,
            'user_id' => $student->id,
            'display_name' => $student->name,
        ]);
    }

    public function test_exam_correct_answer_uses_fixed_points_not_speed_bonus(): void
    {
        [$host, $room, $question, $correctOption] = $this->makeExamRoom('running');
        $student = User::factory()->create();
        $token = Str::random(64);
        $participant = $room->participants()->create([
            'user_id' => $student->id,
            'display_name' => $student->name,
            'avatar' => '🎓',
            'session_token' => hash('sha256', $token),
            'score' => 0,
            'joined_at' => now(),
            'last_seen_at' => now(),
        ]);

        $room->update(['question_started_at' => now()->subSeconds(15)]);

        $this->withSession([
            'playlab_participants.' . $room->code => $token,
        ])->postJson(route('rooms.answer', $room->code), [
            'question_id' => $question->id,
            'option_ids' => [$correctOption->id],
        ])->assertOk()
            ->assertJsonPath('is_correct', true)
            ->assertJsonPath('points_awarded', 1000);

        $this->assertSame(1000, (int) $participant->fresh()->score);
    }

    private function makeExamRoom(string $status = 'lobby'): array
    {
        $host = User::factory()->create();
        $quiz = Quiz::create([
            'user_id' => $host->id,
            'title' => 'Examen de prueba',
            'time_limit_seconds' => 20,
            'randomize_questions' => false,
            'randomize_answers' => false,
            'is_published' => true,
            'is_template' => false,
        ]);

        $question = Question::create([
            'quiz_id' => $quiz->id,
            'category' => 'Prueba',
            'question_text' => '¿Cuál es la respuesta correcta?',
            'question_type' => 'single_choice',
            'time_limit_seconds' => 20,
            'points' => 1000,
            'position' => 1,
        ]);

        $correct = QuestionOption::create([
            'question_id' => $question->id,
            'option_text' => 'Correcta',
            'is_correct' => true,
            'position' => 1,
        ]);
        $wrong = QuestionOption::create([
            'question_id' => $question->id,
            'option_text' => 'Incorrecta',
            'is_correct' => false,
            'position' => 2,
        ]);

        $room = GameRoom::create([
            'quiz_id' => $quiz->id,
            'host_id' => $host->id,
            'title' => 'Examen de prueba',
            'code' => strtoupper(Str::random(6)),
            'visibility' => 'private',
            'max_players' => 50,
            'lock_keyboard' => false,
            'require_fullscreen' => false,
            'fullscreen_exit_limit' => 3,
            'mode' => 'exam',
            'grade_max' => 20,
            'status' => $status,
            'question_phase' => 'question',
            'current_question_index' => 0,
            'question_order' => [$question->id],
            'option_orders' => [(string) $question->id => [$correct->id, $wrong->id]],
            'question_started_at' => $status === 'running' ? now()->subSecond() : null,
        ]);

        return [$host, $room, $question, $correct];
    }
}
