<?php

namespace Tests\Feature;

use App\Models\GameRoom;
use App\Models\Quiz;
use App\Models\User;
use App\Support\RoomLifecycle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_abandoned_lobby_expires_after_two_hours_and_is_audited(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $room = $this->makeRoom($teacher, 'lobby');
        $room->forceFill([
            'created_at' => now('UTC')->subHours(3),
            'updated_at' => now('UTC')->subHours(3),
        ])->save();

        $this->actingAs($teacher);
        $count = app(RoomLifecycle::class)->expireAbandonedRooms();

        $this->assertSame(1, $count);
        $this->assertDatabaseHas('game_rooms', ['id' => $room->id, 'status' => 'expired']);
        $this->assertNotNull($room->fresh()->expired_at);
        $this->assertDatabaseHas('audit_logs', [
            'subject_type' => 'room',
            'subject_id' => $room->id,
            'action' => 'room.expired',
        ]);
    }

    public function test_active_lobby_is_not_expired_even_after_two_hours(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $room = $this->makeRoom($teacher, 'lobby');
        $room->forceFill([
            'created_at' => now('UTC')->subHours(3),
            'updated_at' => now('UTC')->subHours(3),
        ])->save();

        $room->participants()->create([
            'display_name' => 'Participante activo',
            'avatar' => '🎮',
            'session_token' => hash('sha256', 'active-lobby'),
            'score' => 0,
            'joined_at' => now('UTC')->subMinutes(5),
            'last_seen_at' => now('UTC')->subMinutes(2),
        ]);

        $this->actingAs($teacher);
        $count = app(RoomLifecycle::class)->expireAbandonedRooms();

        $this->assertSame(0, $count);
        $this->assertDatabaseHas('game_rooms', ['id' => $room->id, 'status' => 'lobby']);
    }

    public function test_idle_running_game_expires_but_scheduled_exam_does_not_use_game_idle_timeout(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $game = $this->makeRoom($teacher, 'running', 'game');
        $game->forceFill([
            'started_at' => now('UTC')->subHour(),
            'updated_at' => now('UTC')->subHour(),
        ])->save();

        $exam = $this->makeRoom($teacher, 'running', 'exam');
        $exam->forceFill([
            'started_at' => now('UTC')->subHours(10),
            'exam_opens_at' => now('UTC')->subHours(10),
            'exam_closes_at' => now('UTC')->addHour(),
        ])->save();

        $this->actingAs($teacher);
        app(RoomLifecycle::class)->expireAbandonedRooms();

        $this->assertSame('expired', $game->fresh()->status);
        $this->assertSame('running', $exam->fresh()->status);
    }

    public function test_overdue_exam_is_finished_by_its_schedule_not_marked_expired(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $exam = $this->makeRoom($teacher, 'running', 'exam');
        $exam->forceFill([
            'exam_opens_at' => now('UTC')->subHours(2),
            'exam_closes_at' => now('UTC')->subMinute(),
            'updated_at' => now('UTC')->subHours(2),
        ])->save();

        $this->actingAs($teacher);
        $count = app(RoomLifecycle::class)->closeOverdueExams();

        $this->assertSame(1, $count);
        $this->assertSame('finished', $exam->fresh()->status);
        $this->assertNull($exam->fresh()->expired_at);
    }

    private function makeRoom(User $teacher, string $status, string $mode = 'game'): GameRoom
    {
        $quiz = Quiz::create([
            'user_id' => $teacher->id,
            'title' => 'Cuestionario ' . $mode,
            'time_limit_seconds' => 20,
            'randomize_questions' => true,
            'randomize_answers' => true,
            'is_published' => true,
        ]);

        return GameRoom::create([
            'quiz_id' => $quiz->id,
            'host_id' => $teacher->id,
            'title' => 'Sala ' . $mode,
            'code' => strtoupper(substr(uniqid(), -6)),
            'visibility' => 'private',
            'max_players' => 20,
            'status' => $status,
            'question_phase' => 'question',
            'current_question_index' => 0,
            'question_order' => [],
            'option_orders' => [],
            'mode' => $mode,
            'grade_max' => 20,
            'exam_attempt_limit' => 1,
        ]);
    }
}
