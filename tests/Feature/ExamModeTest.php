<?php

namespace Tests\Feature;

use App\Models\GameAnswer;
use App\Models\GameRoom;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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

    public function test_exam_creation_normalizes_and_saves_the_authorized_email_list(): void
    {
        [$teacher, $existingRoom] = $this->makeExamRoom('lobby');
        $quiz = $existingRoom->quiz()->firstOrFail();
        $opensAt = now('America/Lima')->addMinutes(5)->format('Y-m-d\\TH:i');
        $closesAt = now('America/Lima')->addHours(4)->format('Y-m-d\\TH:i');

        $this->actingAs($teacher)->post(route('rooms.store'), [
            'quiz_id' => $quiz->id,
            'title' => 'Examen con lista de invitados',
            'visibility' => 'private',
            'max_players' => 50,
            'fullscreen_exit_limit' => 3,
            'mode' => 'exam',
            'grade_max' => 20,
            'exam_attempt_limit' => 2,
            'exam_attempt_limit' => 2,
            'exam_opens_at' => $opensAt,
            'exam_closes_at' => $closesAt,
            'allowed_emails' => "Alumno1@Example.test, alumno2@example.test\nALUMNO1@example.test",
        ])->assertSessionHasNoErrors();

        $createdRoom = GameRoom::query()
            ->where('host_id', $teacher->id)
            ->where('title', 'Examen con lista de invitados')
            ->latest('id')
            ->firstOrFail();

        $this->assertDatabaseHas('exam_invitations', [
            'game_room_id' => $createdRoom->id,
            'invited_by' => $teacher->id,
            'email' => 'alumno1@example.test',
        ]);
        $this->assertDatabaseHas('exam_invitations', [
            'game_room_id' => $createdRoom->id,
            'invited_by' => $teacher->id,
            'email' => 'alumno2@example.test',
        ]);
        $this->assertSame(2, $createdRoom->examInvitations()->count());
    }

    public function test_exam_link_denies_a_logged_in_student_whose_email_is_not_invited(): void
    {
        [$teacher, $room] = $this->makeExamRoom('lobby');
        $room->examInvitations()->create([
            'invited_by' => $teacher->id,
            'email' => 'authorized@example.test',
        ]);
        $student = User::factory()->create(['email' => 'not-authorized@example.test']);

        $this->actingAs($student)
            ->get(route('rooms.show', $room->code))
            ->assertOk()
            ->assertSee('Este examen es por invitación')
            ->assertDontSee('Comenzar examen');

        $this->actingAs($student)
            ->from(route('rooms.show', $room->code))
            ->post(route('rooms.join'), [
                'code' => $room->code,
                'display_name' => $student->name,
                'avatar' => '🎓',
            ])
            ->assertRedirect(route('rooms.show', $room->code))
            ->assertSessionHasErrors('email');

        $this->assertSame(0, $room->participants()->count());
    }

    public function test_exam_link_allows_an_invited_student_after_signing_in_with_the_matching_email(): void
    {
        [$teacher, $room] = $this->makeExamRoom('lobby');
        $room->examInvitations()->create([
            'invited_by' => $teacher->id,
            'email' => 'authorized@example.test',
        ]);
        $student = User::factory()->create(['email' => 'authorized@example.test']);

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
        ]);
    }

    public function test_exam_answer_does_not_use_game_points_or_speed_bonus(): void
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

        $this->assertSame(0, (int) $participant->fresh()->score);
        $this->assertSame(1, (int) $participant->fresh()->exam_current_index);
        $this->assertDatabaseHas('game_answers', [
            'game_participant_id' => $participant->id,
            'is_correct' => true,
            'points_awarded' => 0,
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
            'role' => 'student',
            'password' => 'Password2026!',
            'password_confirmation' => 'Password2026!',
        ])->assertRedirect(route('rooms.show', $room->code));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'nuevo.alumno@example.test',
            'role' => 'student',
        ]);
    }

    public function test_student_cannot_create_a_room_or_schedule_an_exam(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->post(route('rooms.store'), [])
            ->assertForbidden();
    }

    public function test_scheduled_exam_uses_a_teacher_owned_non_template_copy(): void
    {
        [$host, $sourceRoom, $question] = $this->makeExamRoom('lobby');
        $sourceQuiz = $sourceRoom->quiz()->firstOrFail();
        $sourceQuiz->update([
            'title' => 'EXAMEN INTEGRAL — 4 CURSOS (20 PREGUNTAS, NOTA 0 A 20)',
            'is_template' => false,
            'is_shared' => true,
            'purpose' => 'exam',
        ]);

        $opensAt = now('America/Lima')->format('Y-m-d\\TH:i');
        $closesAt = now('America/Lima')->addHours(4)->format('Y-m-d\\TH:i');

        $this->actingAs($host)->post(route('rooms.store'), [
            'quiz_id' => $sourceQuiz->id,
            'title' => 'Examen integral de 4 cursos',
            'visibility' => 'private',
            'max_players' => 50,
            'fullscreen_exit_limit' => 3,
            'mode' => 'exam',
            'grade_max' => 20,
            'exam_attempt_limit' => 2,
            'exam_attempt_limit' => 1,
            'exam_opens_at' => $opensAt,
            'exam_closes_at' => $closesAt,
        ])->assertSessionHasNoErrors();

        $scheduledRoom = GameRoom::query()
            ->where('host_id', $host->id)
            ->where('title', 'Examen integral de 4 cursos')
            ->latest('id')
            ->firstOrFail();

        $this->assertNotSame($sourceQuiz->id, $scheduledRoom->quiz_id);
        $this->assertDatabaseHas('quizzes', [
            'id' => $scheduledRoom->quiz_id,
            'user_id' => $host->id,
            'is_template' => false,
            'is_published' => true,
            'is_shared' => false,
            'purpose' => 'exam',
        ]);
        $this->assertSame(
            $sourceQuiz->questions()->count(),
            Quiz::findOrFail($scheduledRoom->quiz_id)->questions()->count()
        );
        $this->assertDatabaseHas('quizzes', [
            'id' => $sourceQuiz->id,
            'is_template' => false,
            'is_shared' => true,
            'purpose' => 'exam',
        ]);
        $this->assertSame('exam', $scheduledRoom->mode);
        $this->assertSame(20.0, (float) $scheduledRoom->grade_max);
    }

    public function test_exam_answers_advance_only_the_submitting_students_question_index(): void
    {
        [$host, $room, $firstQuestion, $firstCorrect] = $this->makeExamRoom('running');

        $secondQuestion = Question::create([
            'quiz_id' => $room->quiz_id,
            'category' => 'Prueba',
            'question_text' => '¿Cuál es la segunda pregunta?',
            'question_type' => 'single_choice',
            'points' => 1000,
            'position' => 2,
        ]);
        $secondCorrect = QuestionOption::create([
            'question_id' => $secondQuestion->id,
            'option_text' => 'Segunda correcta',
            'is_correct' => true,
            'position' => 1,
        ]);
        $secondWrong = QuestionOption::create([
            'question_id' => $secondQuestion->id,
            'option_text' => 'Segunda incorrecta',
            'is_correct' => false,
            'position' => 2,
        ]);

        $room->update([
            'question_order' => [$firstQuestion->id, $secondQuestion->id],
            'option_orders' => [
                (string) $firstQuestion->id => $firstQuestion->options->pluck('id')->all(),
                (string) $secondQuestion->id => [$secondCorrect->id, $secondWrong->id],
            ],
        ]);

        $firstStudent = User::factory()->create();
        $secondStudent = User::factory()->create();
        $firstToken = Str::random(64);
        $secondToken = Str::random(64);

        $firstAttempt = $room->participants()->create([
            'user_id' => $firstStudent->id,
            'display_name' => $firstStudent->name,
            'avatar' => '🎓',
            'session_token' => hash('sha256', $firstToken),
            'score' => 0,
            'joined_at' => now(),
            'last_seen_at' => now(),
            'exam_started_at' => now(),
            'exam_current_index' => 0,
        ]);
        $secondAttempt = $room->participants()->create([
            'user_id' => $secondStudent->id,
            'display_name' => $secondStudent->name,
            'avatar' => '🎓',
            'session_token' => hash('sha256', $secondToken),
            'score' => 0,
            'joined_at' => now(),
            'last_seen_at' => now(),
            'exam_started_at' => now(),
            'exam_current_index' => 0,
        ]);

        $this->actingAs($firstStudent)->withSession([
            'playlab_participants.' . $room->code => $firstToken,
        ])->postJson(route('rooms.answer', $room->code), [
            'question_id' => $firstQuestion->id,
            'option_ids' => [$firstCorrect->id],
        ])->assertOk()
            ->assertJsonPath('completed', false)
            ->assertJsonPath('next_index', 1);

        $this->assertSame(1, (int) $firstAttempt->fresh()->exam_current_index);
        $this->assertSame(0, (int) $secondAttempt->fresh()->exam_current_index);

        $this->actingAs($firstStudent)->withSession([
            'playlab_participants.' . $room->code => $firstToken,
        ])->getJson(route('rooms.state', $room->code))
            ->assertOk()
            ->assertJsonPath('current_index', 1)
            ->assertJsonPath('question.text', '¿Cuál es la segunda pregunta?');

        $this->actingAs($secondStudent)->withSession([
            'playlab_participants.' . $room->code => $secondToken,
        ])->getJson(route('rooms.state', $room->code))
            ->assertOk()
            ->assertJsonPath('current_index', 0)
            ->assertJsonPath('question.text', $firstQuestion->question_text);
    }

    public function test_exam_closes_at_the_scheduled_time_and_keeps_partial_results(): void
    {
        [$host, $room, $question] = $this->makeExamRoom('running');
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
            'exam_started_at' => now()->subMinutes(20),
            'exam_current_index' => 0,
        ]);

        $this->travelTo(now()->addHours(2));

        $this->actingAs($student)->withSession([
            'playlab_participants.' . $room->code => $token,
        ])->getJson(route('rooms.state', $room->code))
            ->assertOk()
            ->assertJsonPath('status', 'finished')
            ->assertJsonPath('participant_completed', true)
            ->assertJsonPath('my_final_result.unanswered_count', 1);

        $this->assertDatabaseHas('game_rooms', [
            'id' => $room->id,
            'status' => 'finished',
            'question_phase' => 'finished',
        ]);
        $this->assertNull($participant->fresh()->exam_submitted_at);

        $this->travelBack();
    }

    public function test_exam_cannot_be_started_before_its_opening_time(): void
    {
        [$host, $room] = $this->makeExamRoom('lobby');
        $room->update([
            'exam_opens_at' => now()->addHour(),
            'exam_closes_at' => now()->addHours(2),
        ]);
        $student = User::factory()->create();

        $this->actingAs($student)
            ->from(route('rooms.show', $room->code))
            ->post(route('rooms.join'), [
                'code' => $room->code,
                'display_name' => $student->name,
                'avatar' => '🎓',
            ])
            ->assertRedirect(route('rooms.show', $room->code))
            ->assertSessionHasErrors('code');

        $this->assertSame(0, $room->participants()->count());
        $this->assertDatabaseHas('game_rooms', [
            'id' => $room->id,
            'status' => 'lobby',
        ]);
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

    public function test_host_can_set_dates_on_an_existing_exam_without_creating_a_new_room(): void
    {
        [$host, $room] = $this->makeExamRoom('lobby');
        $room->update([
            'exam_opens_at' => null,
            'exam_closes_at' => null,
        ]);

        $student = User::factory()->create();
        $room->participants()->create([
            'user_id' => $student->id,
            'display_name' => $student->name,
            'avatar' => '🎓',
            'session_token' => hash('sha256', Str::random(64)),
            'score' => 0,
            'joined_at' => now(),
            'last_seen_at' => now(),
            'exam_started_at' => now(),
            'exam_current_index' => 0,
        ]);

        $opensAt = now('America/Lima')->addMinutes(15)->format('Y-m-d\\TH:i');
        $closesAt = now('America/Lima')->addHours(5)->format('Y-m-d\\TH:i');

        $this->actingAs($host)
            ->postJson(route('exams.schedule', $room->code), [
                'exam_opens_at' => $opensAt,
                'exam_closes_at' => $closesAt,
                'exam_attempt_limit' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('message', 'La programación del examen fue actualizada.');

        $updatedRoom = $room->fresh();

        $this->assertSame($room->id, $updatedRoom->id);
        $this->assertSame($room->code, $updatedRoom->code);
        $this->assertSame('running', $updatedRoom->status);
        $this->assertSame(1, $updatedRoom->participants()->count());
        $expectedOpenUtc = Carbon::parse($opensAt, 'America/Lima')->utc();
        $expectedCloseUtc = Carbon::parse($closesAt, 'America/Lima')->utc();
        $this->assertTrue($updatedRoom->exam_opens_at->equalTo($expectedOpenUtc));
        $this->assertTrue($updatedRoom->exam_closes_at->equalTo($expectedCloseUtc));
    }

    public function test_student_with_an_existing_attempt_cannot_see_questions_before_the_opening_time(): void
    {
        [$host, $room] = $this->makeExamRoom('running');
        $room->update([
            'exam_opens_at' => now()->addHour(),
            'exam_closes_at' => now()->addHours(2),
        ]);

        $student = User::factory()->create();
        $token = Str::random(64);
        $room->participants()->create([
            'user_id' => $student->id,
            'display_name' => $student->name,
            'avatar' => '🎓',
            'session_token' => hash('sha256', $token),
            'score' => 0,
            'joined_at' => now(),
            'last_seen_at' => now(),
            'exam_started_at' => now(),
            'exam_current_index' => 0,
        ]);

        $this->actingAs($student)->withSession([
            'playlab_participants.' . $room->code => $token,
        ])->getJson(route('rooms.state', $room->code))
            ->assertOk()
            ->assertJsonPath('waiting_for_exam', true)
            ->assertJsonPath('exam_available', false)
            ->assertJsonPath('question', null);
    }

    public function test_admin_can_open_the_editor_of_a_questionnaire_owned_by_another_teacher(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $quiz = Quiz::create([
            'user_id' => $owner->id,
            'title' => 'Cuestionario de otro docente',
            'time_limit_seconds' => 20,
            'randomize_questions' => false,
            'randomize_answers' => false,
            'is_published' => true,
            'is_template' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('quizzes.edit', $quiz))
            ->assertOk()
            ->assertSee('Cuestionario de otro docente');
    }

    public function test_student_can_use_multiple_exam_attempts_only_up_to_the_configured_limit(): void
    {
        [$host, $room] = $this->makeExamRoom('running');
        $room->update(['exam_attempt_limit' => 2]);

        $student = User::factory()->create();
        $firstToken = Str::random(64);
        $room->participants()->create([
            'user_id' => $student->id,
            'display_name' => $student->name,
            'avatar' => '🎓',
            'session_token' => hash('sha256', $firstToken),
            'score' => 0,
            'joined_at' => now(),
            'last_seen_at' => now(),
            'exam_started_at' => now()->subMinutes(2),
            'exam_current_index' => 1,
            'exam_submitted_at' => now(),
            'attempt_number' => 1,
        ]);

        $this->actingAs($student)->withSession([
            'playlab_participants.' . $room->code => $firstToken,
        ])->post(route('rooms.join'), [
            'code' => $room->code,
            'display_name' => $student->name,
            'avatar' => '🎓',
        ])->assertRedirect(route('rooms.show', $room->code));

        $attempts = $room->participants()->where('user_id', $student->id)->orderBy('attempt_number')->get();
        $this->assertCount(2, $attempts);
        $this->assertSame(2, (int) $attempts[1]->attempt_number);
        $this->assertNull($attempts[1]->exam_submitted_at);

        $attempts[1]->forceFill([
            'exam_current_index' => 1,
            'exam_submitted_at' => now(),
        ])->save();

        // The third join displays the previous result but cannot create a third attempt.
        $thirdToken = Str::random(64);
        $this->actingAs($student)->withSession([
            'playlab_participants.' . $room->code => $thirdToken,
        ])->post(route('rooms.join'), [
            'code' => $room->code,
            'display_name' => $student->name,
            'avatar' => '🎓',
        ])->assertRedirect(route('rooms.show', $room->code));

        $this->assertSame(2, $room->participants()->where('user_id', $student->id)->count());
    }

    public function test_exam_act_uses_the_highest_grade_across_a_students_attempts(): void
    {
        [$host, $room, $question, $correctOption] = $this->makeExamRoom('finished');
        $wrongOption = QuestionOption::where('question_id', $question->id)
            ->where('is_correct', false)
            ->firstOrFail();
        $student = User::factory()->create(['name' => 'Alumno con dos intentos']);
        $attempts = [];

        foreach ([1, 2] as $attemptNumber) {
            $token = Str::random(64);
            $attempts[] = $room->participants()->create([
                'user_id' => $student->id,
                'display_name' => $student->name,
                'avatar' => '🎓',
                'session_token' => hash('sha256', $token),
                'score' => 0,
                'joined_at' => now(),
                'last_seen_at' => now(),
                'exam_started_at' => now()->subMinutes(5),
                'exam_current_index' => 1,
                'exam_submitted_at' => now(),
                'attempt_number' => $attemptNumber,
            ]);
        }

        GameAnswer::create([
            'game_room_id' => $room->id,
            'game_participant_id' => $attempts[0]->id,
            'question_id' => $question->id,
            'selected_option_ids' => [$correctOption->id],
            'is_correct' => true,
            'points_awarded' => 0,
            'response_time_ms' => 1000,
            'answered_at' => now(),
        ]);
        GameAnswer::create([
            'game_room_id' => $room->id,
            'game_participant_id' => $attempts[1]->id,
            'question_id' => $question->id,
            'selected_option_ids' => [$wrongOption->id],
            'is_correct' => false,
            'points_awarded' => 0,
            'response_time_ms' => 1000,
            'answered_at' => now(),
        ]);

        $this->actingAs($host)
            ->get(route('exams.results', $room->code))
            ->assertOk()
            ->assertSee('Alumno con dos intentos')
            ->assertSee('20.00 / 20.00')
            ->assertSee('1')
            ->assertSee('2 / 2');
    }

    private function makeExamRoom(string $status = 'lobby'): array
    {
        $host = User::factory()->create(['role' => 'teacher']);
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
            'exam_attempt_limit' => 2,
            'status' => $status,
            'question_phase' => 'question',
            'current_question_index' => 0,
            'question_order' => [$question->id],
            'option_orders' => [(string) $question->id => [$correct->id, $wrong->id]],
            'exam_opens_at' => now()->subHour(),
            'exam_closes_at' => now()->addHour(),
            'question_started_at' => $status === 'running' ? now()->subSecond() : null,
        ]);

        return [$host, $room, $question, $correct];
    }
}
