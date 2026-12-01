<?php

namespace Tests\Feature;

use App\Models\GameAnswer;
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
            ->assertJsonPath('is_correct', null)
            ->assertJsonPath('points_awarded', 0);

        $this->assertSame(1000, (int) $participant->fresh()->score);
        $this->assertDatabaseHas('game_answers', [
            'game_participant_id' => $participant->id,
            'is_correct' => true,
            'points_awarded' => 1000,
        ]);
    }

    public function test_exam_students_cannot_see_answer_keys_or_classmates_results_mid_exam(): void
    {
        [$host, $room, $question, $correctOption] = $this->makeExamRoom('running');
        $student = User::factory()->create();
        $otherStudent = User::factory()->create();
        $token = Str::random(64);

        $participant = $room->participants()->create([
            'user_id' => $student->id,
            'display_name' => $student->name,
            'avatar' => '🎓',
            'session_token' => hash('sha256', $token),
            'score' => 1000,
            'joined_at' => now(),
            'last_seen_at' => now(),
        ]);

        $room->participants()->create([
            'user_id' => $otherStudent->id,
            'display_name' => $otherStudent->name,
            'avatar' => '🎮',
            'session_token' => hash('sha256', Str::random(64)),
            'score' => 0,
            'joined_at' => now(),
            'last_seen_at' => now(),
        ]);

        GameAnswer::create([
            'game_room_id' => $room->id,
            'game_participant_id' => $participant->id,
            'question_id' => $question->id,
            'selected_option_ids' => [$correctOption->id],
            'is_correct' => true,
            'points_awarded' => 1000,
            'response_time_ms' => 1000,
            'answered_at' => now(),
        ]);

        $room->update(['question_phase' => 'reveal']);

        $this->actingAs($student)->withSession([
            'playlab_participants.' . $room->code => $token,
        ])->getJson(route('rooms.state', $room->code))
            ->assertOk()
            ->assertJsonMissingPath('question.correct_option_ids')
            ->assertJsonMissingPath('question.answer_summary')
            ->assertJsonPath('my_answer_result', null)
            ->assertJsonCount(1, 'participants')
            ->assertJsonCount(0, 'leaderboard');
    }

    public function test_teacher_can_review_exam_grades_and_download_an_excel_compatible_file(): void
    {
        [$host, $room, $question, $correctOption] = $this->makeExamRoom('finished');
        $student = User::factory()->create(['name' => 'Alumna de prueba', 'email' => 'alumna@example.test']);
        $token = Str::random(64);
        $participant = $room->participants()->create([
            'user_id' => $student->id,
            'display_name' => $student->name,
            'avatar' => '🎓',
            'session_token' => hash('sha256', $token),
            'score' => 1000,
            'joined_at' => now(),
            'last_seen_at' => now(),
        ]);

        GameAnswer::create([
            'game_room_id' => $room->id,
            'game_participant_id' => $participant->id,
            'question_id' => $question->id,
            'selected_option_ids' => [$correctOption->id],
            'is_correct' => true,
            'points_awarded' => 1000,
            'response_time_ms' => 15000,
            'answered_at' => now(),
        ]);

        $this->actingAs($host)
            ->get(route('exams.results', $room->code))
            ->assertOk()
            ->assertSee('Alumna de prueba')
            ->assertSee('20.00 / 20.00');

        $this->actingAs($host)
            ->get(route('exams.export', $room->code))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_new_student_registration_returns_to_the_exam_they_were_trying_to_join(): void
    {
        [$host, $room] = $this->makeExamRoom();

        $this->get(route('rooms.show', $room->code))
            ->assertRedirect(route('login'));

        $this->post(route('register'), [
            'name' => 'Nuevo alumno',
            'email' => 'nuevo.alumno@example.test',
            'password' => 'Password2026!',
            'password_confirmation' => 'Password2026!',
        ])->assertRedirect(route('rooms.show', $room->code));

        $this->assertAuthenticated();
    }

    public function test_exam_student_can_reconnect_after_start_without_creating_a_second_attempt(): void
    {
        [$host, $room] = $this->makeExamRoom('running');
        $student = User::factory()->create(['name' => 'Alumno que regresa']);
        $oldToken = Str::random(64);
        $participant = $room->participants()->create([
            'user_id' => $student->id,
            'display_name' => $student->name,
            'avatar' => '🎓',
            'session_token' => hash('sha256', $oldToken),
            'score' => 0,
            'joined_at' => now(),
            'last_seen_at' => now(),
        ]);

        $this->actingAs($student)
            ->post(route('rooms.join'), [
                'code' => $room->code,
                'display_name' => $student->name,
                'avatar' => '🎓',
            ])
            ->assertRedirect(route('rooms.show', $room->code));

        $this->assertSame(1, $room->participants()->count());
        $this->assertNotSame(hash('sha256', $oldToken), $participant->fresh()->session_token);

        $this->getJson(route('rooms.state', $room->code))
            ->assertOk()
            ->assertJsonPath('my_participant_id', $participant->id)
            ->assertJsonCount(1, 'participants');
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
