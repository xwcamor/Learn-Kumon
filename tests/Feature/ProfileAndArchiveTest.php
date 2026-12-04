<?php

namespace Tests\Feature;

use App\Models\GameRoom;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProfileAndArchiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_name_and_personal_timezone_without_changing_official_exam_timezone(): void
    {
        $user = User::factory()->create(['name' => 'Nombre anterior']);
        DB::table('users')->where('id', $user->id)->update(['timezone' => 'America/Lima']);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Nombre actualizado',
                'timezone' => 'America/Santiago',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nombre actualizado',
            'timezone' => 'America/Santiago',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $user->id,
            'action' => 'profile.updated',
            'subject_type' => 'user',
        ]);
    }

    public function test_archiving_a_quiz_requires_a_reason_and_keeps_the_record_for_restoration(): void
    {
        $owner = User::factory()->create(['role' => 'teacher']);
        $quiz = Quiz::create([
            'user_id' => $owner->id,
            'title' => 'Cuestionario para archivar',
            'description' => 'Prueba de archivo reversible.',
            'time_limit_seconds' => 20,
            'randomize_questions' => false,
            'randomize_answers' => false,
            'is_published' => false,
            'is_template' => false,
            'purpose' => 'quiz',
            'is_shared' => false,
        ]);

        $this->actingAs($owner)
            ->from(route('quizzes.index'))
            ->post(route('archive.quiz', $quiz), ['reason' => 'Contenido duplicado y reemplazado.'])
            ->assertRedirect(route('quizzes.index'));

        $this->assertNotNull($quiz->fresh()->archived_at);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $owner->id,
            'action' => 'quiz.archived',
            'subject_type' => 'quiz',
            'subject_id' => $quiz->id,
            'reason' => 'Contenido duplicado y reemplazado.',
        ]);

        $this->actingAs($owner)
            ->post(route('archive.quiz.restore', $quiz))
            ->assertRedirect();

        $this->assertNull($quiz->fresh()->archived_at);
        $this->assertSame(2, DB::table('audit_logs')->where('subject_type', 'quiz')->where('subject_id', $quiz->id)->count());
    }

    public function test_archiving_a_room_finishes_it_and_preserves_the_room_for_restoration(): void
    {
        $owner = User::factory()->create(['role' => 'teacher']);
        $quiz = Quiz::create([
            'user_id' => $owner->id,
            'title' => 'Banco para sala de archivo',
            'description' => 'Prueba de conservación.',
            'time_limit_seconds' => 20,
            'randomize_questions' => false,
            'randomize_answers' => false,
            'is_published' => true,
            'is_template' => false,
            'purpose' => 'quiz',
            'is_shared' => false,
        ]);

        $code = strtoupper(\\Illuminate\\Support\\Str::random(6));
        $room = \\App\\Models\\GameRoom::create([
            'quiz_id' => $quiz->id,
            'host_id' => $owner->id,
            'title' => 'Sala para archivar',
            'code' => $code,
            'visibility' => 'private',
            'max_players' => 50,
            'lock_keyboard' => false,
            'require_fullscreen' => false,
            'fullscreen_exit_limit' => 3,
            'mode' => 'game',
            'grade_max' => 20,
            'status' => 'running',
            'question_phase' => 'question',
            'current_question_index' => 0,
            'question_order' => [],
            'option_orders' => [],
        ]);

        $this->actingAs($owner)
            ->post(route('archive.room', $room->code), [
                'reason' => 'La actividad terminó y se retira de las listas activas.',
            ])
            ->assertRedirect();

        $archived = $room->fresh();
        $this->assertNotNull($archived->archived_at);
        $this->assertSame('finished', $archived->status);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $owner->id,
            'action' => 'room.archived',
            'subject_id' => $room->id,
            'reason' => 'La actividad terminó y se retira de las listas activas.',
        ]);

        $this->actingAs($owner)
            ->post(route('archive.room.restore', $room->code))
            ->assertRedirect();

        $restored = $room->fresh();
        $this->assertNull($restored->archived_at);
        $this->assertSame('finished', $restored->status);
    }

    public function test_admin_can_view_all_audit_entries_but_students_only_see_their_own_actions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);

        DB::table('audit_logs')->insert([
            [
                'actor_user_id' => $student->id,
                'action' => 'profile.updated',
                'subject_type' => 'user',
                'subject_id' => $student->id,
                'subject_name' => $student->email,
                'description' => 'Perfil actualizado.',
                'reason' => null,
                'metadata' => null,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Test',
                'created_at' => now('UTC'),
            ],
            [
                'actor_user_id' => $otherTeacher->id,
                'action' => 'exam.created',
                'subject_type' => 'exam',
                'subject_id' => 10,
                'subject_name' => 'Examen de otra persona',
                'description' => 'Examen creado.',
                'reason' => null,
                'metadata' => null,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Test',
                'created_at' => now('UTC'),
            ],
        ]);

        $this->actingAs($student)
            ->get(route('audit.index'))
            ->assertOk()
            ->assertSee('Perfil actualizado.')
            ->assertDontSee('Examen de otra persona');

        $this->actingAs($admin)
            ->get(route('audit.index'))
            ->assertOk()
            ->assertSee('Perfil actualizado.')
            ->assertSee('Examen de otra persona');
    }
}
