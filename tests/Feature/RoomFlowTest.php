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

class RoomFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_host_cannot_start_a_room_without_participants(): void
    {
        [$host, $room] = $this->makeRoom();

        $this->actingAs($host)
            ->post(route('rooms.start', $room->code))
            ->assertUnprocessable();

        $this->assertDatabaseHas('game_rooms', [
            'id' => $room->id,
            'status' => 'lobby',
        ]);
    }

    public function test_host_can_start_a_room_after_a_participant_joins(): void
    {
        [$host, $room] = $this->makeRoom();
        $this->addParticipant($room);

        $this->actingAs($host)
            ->post(route('rooms.start', $room->code))
            ->assertRedirect();

        $this->assertDatabaseHas('game_rooms', [
            'id' => $room->id,
            'status' => 'running',
        ]);
    }

    public function test_rejoining_from_the_same_browser_session_does_not_duplicate_participant(): void
    {
        [$host, $room] = $this->makeRoom();
        [$token, $participant] = $this->addParticipant($room);

        $this->withSession([
            'playlab_participants.' . $room->code => $token,
        ])->post(route('rooms.join'), [
            'code' => $room->code,
            'display_name' => 'Nombre actualizado',
            'avatar' => '🚀',
        ])->assertRedirect(route('rooms.show', $room->code));

        $this->assertDatabaseCount('game_participants', 1);
        $this->assertDatabaseHas('game_participants', [
            'id' => $participant->id,
            'game_room_id' => $room->id,
        ]);
    }

    public function test_join_is_rejected_when_the_room_has_reached_its_capacity(): void
    {
        [$host, $room] = $this->makeRoom();
        $room->update(['max_players' => 1]);
        $this->addParticipant($room);

        $this->from(route('rooms.show', $room->code))
            ->post(route('rooms.join'), [
                'code' => $room->code,
                'display_name' => 'Participante extra',
                'avatar' => '🎮',
            ])
            ->assertRedirect(route('rooms.show', $room->code))
            ->assertSessionHasErrors('code');

        $this->assertDatabaseCount('game_participants', 1);
    }

    public function test_repeated_answer_submission_is_idempotent_and_does_not_duplicate_points(): void
    {
        [$host, $room, $question, $correctOption] = $this->makeRoom('running');
        [$participantToken, $participant] = $this->addParticipant($room);
        $room->update([
            'question_phase' => 'question',
            'question_started_at' => now()->subSecond(),
        ]);

        $payload = [
            'question_id' => $question->id,
            'option_ids' => [$correctOption->id],
        ];
        $first = $this->withSession([
            'playlab_participants.' . $room->code => $participantToken,
        ])->postJson(route('rooms.answer', $room->code), $payload);

        $first->assertOk()
            ->assertJsonPath('saved', true)
            ->assertJsonPath('already_saved', false);

        $scoreAfterFirstAnswer = $participant->fresh()->score;

        // A late retry must recover the saved score even after the host reveals the answer.
        $room->update(['question_phase' => 'reveal']);

        $second = $this->withSession([
            'playlab_participants.' . $room->code => $participantToken,
        ])->postJson(route('rooms.answer', $room->code), $payload);

        $second->assertOk()
            ->assertJsonPath('saved', true)
            ->assertJsonPath('already_saved', true);

        $this->assertDatabaseCount('game_answers', 1);
        $this->assertSame($scoreAfterFirstAnswer, $participant->fresh()->score);
    }


    public function test_two_participants_who_answer_correctly_both_receive_points(): void
    {
        [$host, $room, $question, $correctOption] = $this->makeRoom('running');
        [$firstToken, $firstParticipant] = $this->addParticipant($room);
        [$secondToken, $secondParticipant] = $this->addParticipant($room);

        $room->update(['question_started_at' => now()->subSecond()]);
        $payload = [
            'question_id' => $question->id,
            'option_ids' => [$correctOption->id],
        ];

        $this->withSession([
            'playlab_participants.' . $room->code => $firstToken,
        ])->postJson(route('rooms.answer', $room->code), $payload)->assertOk();

        $this->withSession([
            'playlab_participants.' . $room->code => $secondToken,
        ])->postJson(route('rooms.answer', $room->code), $payload)->assertOk();

        $this->assertDatabaseCount('game_answers', 2);
        $this->assertGreaterThan(0, $firstParticipant->fresh()->score);
        $this->assertGreaterThan(0, $secondParticipant->fresh()->score);
    }

    public function test_correct_answer_near_the_deadline_still_receives_at_least_half_points(): void
    {
        [$host, $room, $question, $correctOption] = $this->makeRoom('running');
        [$token, $participant] = $this->addParticipant($room);
        $room->update(['question_started_at' => now()->subSeconds(18)]);

        $this->withSession([
            'playlab_participants.' . $room->code => $token,
        ])->postJson(route('rooms.answer', $room->code), [
            'question_id' => $question->id,
            'option_ids' => [$correctOption->id],
        ])->assertOk();

        $this->assertGreaterThanOrEqual(500, $participant->fresh()->score);
    }

    public function test_answer_after_the_deadline_is_rejected_and_does_not_award_points(): void
    {
        [$host, $room, $question, $correctOption] = $this->makeRoom('running');
        [$token, $participant] = $this->addParticipant($room);
        $room->update(['question_started_at' => now()->subSeconds(21)]);

        $this->withSession([
            'playlab_participants.' . $room->code => $token,
        ])->postJson(route('rooms.answer', $room->code), [
            'question_id' => $question->id,
            'option_ids' => [$correctOption->id],
        ])->assertStatus(409);

        $this->assertDatabaseCount('game_answers', 0);
        $this->assertSame(0, $participant->fresh()->score);
    }

    public function test_finished_room_returns_per_player_correct_incorrect_and_unanswered_statistics(): void
    {
        [$host, $room, $question, $correctOption] = $this->makeRoom('finished');

        [$correctToken, $correctPlayer] = $this->addParticipant($room);
        [, $incorrectPlayer] = $this->addParticipant($room);
        [$noAnswerToken, $noAnswerPlayer] = $this->addParticipant($room);

        $wrongOption = QuestionOption::where('question_id', $question->id)
            ->where('is_correct', false)
            ->firstOrFail();

        GameAnswer::create([
            'game_room_id' => $room->id,
            'game_participant_id' => $correctPlayer->id,
            'question_id' => $question->id,
            'selected_option_ids' => [$correctOption->id],
            'is_correct' => true,
            'points_awarded' => 900,
            'response_time_ms' => 2000,
            'answered_at' => now(),
        ]);

        GameAnswer::create([
            'game_room_id' => $room->id,
            'game_participant_id' => $incorrectPlayer->id,
            'question_id' => $question->id,
            'selected_option_ids' => [$wrongOption->id],
            'is_correct' => false,
            'points_awarded' => 0,
            'response_time_ms' => 5000,
            'answered_at' => now(),
        ]);

        $correctPlayer->update(['score' => 900]);
        $room->update(['question_phase' => 'finished']);

        $response = $this->withSession([
            'playlab_participants.' . $room->code => $correctToken,
        ])->getJson(route('rooms.state', $room->code));

        $response->assertOk()
            ->assertJsonPath('total_questions', 1)
            ->assertJsonPath('my_final_result.correct_count', 1)
            ->assertJsonPath('my_final_result.incorrect_count', 0)
            ->assertJsonPath('my_final_result.unanswered_count', 0);

        $results = collect($response->json('final_results'))->keyBy('id');

        $this->assertSame(1, (int) $results[$correctPlayer->id]['correct_count']);
        $this->assertSame(0, (int) $results[$correctPlayer->id]['incorrect_count']);
        $this->assertSame(1, (int) $results[$incorrectPlayer->id]['incorrect_count']);
        $this->assertSame(1, (int) $results[$noAnswerPlayer->id]['unanswered_count']);
        $this->assertSame(0, (int) $results[$noAnswerPlayer->id]['correct_count']);
    }

    private function makeRoom(string $status = 'lobby'): array
    {
        $host = User::factory()->create(['role' => 'teacher']);
        $quiz = Quiz::create([
            'user_id' => $host->id,
            'title' => 'Cuestionario de prueba',
            'description' => 'Sala de prueba',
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

        $correctOption = QuestionOption::create([
            'question_id' => $question->id,
            'option_text' => 'Correcta',
            'is_correct' => true,
            'position' => 1,
        ]);

        $wrongOption = QuestionOption::create([
            'question_id' => $question->id,
            'option_text' => 'Incorrecta',
            'is_correct' => false,
            'position' => 2,
        ]);

        $room = GameRoom::create([
            'quiz_id' => $quiz->id,
            'host_id' => $host->id,
            'title' => 'Sala de prueba',
            'code' => 'AB1234',
            'visibility' => 'public',
            'max_players' => 200,
            'lock_keyboard' => false,
            'require_fullscreen' => false,
            'fullscreen_exit_limit' => 3,
            'status' => $status,
            'question_phase' => 'question',
            'current_question_index' => 0,
            'question_order' => [$question->id],
            'option_orders' => [
                (string) $question->id => [$correctOption->id, $wrongOption->id],
            ],
            'question_started_at' => $status === 'running' ? now()->subSecond() : null,
        ]);

        return [$host, $room, $question, $correctOption];
    }

    private function addParticipant(GameRoom $room): array
    {
        $token = Str::random(64);
        $participant = $room->participants()->create([
            'display_name' => 'Participante de prueba',
            'avatar' => '🎮',
            'session_token' => hash('sha256', $token),
            'score' => 0,
            'joined_at' => now(),
            'last_seen_at' => now(),
            'fullscreen_exit_count' => 0,
            'is_disqualified' => false,
        ]);

        return [$token, $participant];
    }
}
