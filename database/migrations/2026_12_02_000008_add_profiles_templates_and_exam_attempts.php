<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->string('purpose', 12)->default('quiz')->after('is_template');
            $table->boolean('is_shared')->default(false)->after('purpose');
            $table->index(['is_template', 'purpose']);
            $table->index(['is_shared', 'is_published']);
        });

        Schema::table('game_rooms', function (Blueprint $table) {
            $table->unsignedTinyInteger('exam_attempt_limit')->default(1)->after('grade_max');
        });

        Schema::table('game_participants', function (Blueprint $table) {
            $table->unsignedTinyInteger('attempt_number')->default(1)->after('exam_submitted_at');
            $table->index(['game_room_id', 'user_id', 'attempt_number'], 'participant_exam_attempt_lookup');
        });

        // The old "host" role was shared by teachers and student accounts.
        // Preserve former hosts who own rooms, unless they are known SENATI student accounts.
        DB::table('users')
            ->where('role', 'host')
            ->whereNull('student_id')
            ->whereIn('id', DB::table('game_rooms')->select('host_id'))
            ->update(['role' => 'teacher']);

        // Known student accounts and other unclassified host accounts become students.
        DB::table('users')->where('role', 'host')->update(['role' => 'student']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('student')->change();
        });

        // Previously, all six Camorales-owned question banks were mislabeled as templates.
        // Convert them into shared institutional banks, while retaining their ownership.
        DB::table('quizzes')->where('is_template', true)->update([
            'is_template' => false,
            'is_shared' => true,
        ]);

        DB::table('quizzes')
            ->where('title', 'EXAMEN INTEGRAL — 4 CURSOS (20 PREGUNTAS, NOTA 0 A 20)')
            ->update(['purpose' => 'exam']);

        DB::table('quizzes')
            ->where('title', '!=', 'EXAMEN INTEGRAL — 4 CURSOS (20 PREGUNTAS, NOTA 0 A 20)')
            ->update(['purpose' => 'quiz']);
    }

    public function down(): void
    {
        Schema::table('game_participants', function (Blueprint $table) {
            $table->dropIndex('participant_exam_attempt_lookup');
            $table->dropColumn('attempt_number');
        });

        Schema::table('game_rooms', function (Blueprint $table) {
            $table->dropColumn('exam_attempt_limit');
        });

        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropIndex(['is_template', 'purpose']);
            $table->dropIndex(['is_shared', 'is_published']);
            $table->dropColumn(['purpose', 'is_shared']);
        });
    }
};
