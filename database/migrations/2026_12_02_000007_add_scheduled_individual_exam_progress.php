<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('game_rooms', function (Blueprint $table) {
            $table->timestamp('exam_opens_at')->nullable()->after('grade_max');
            $table->timestamp('exam_closes_at')->nullable()->after('exam_opens_at');
        });

        Schema::table('game_participants', function (Blueprint $table) {
            $table->timestamp('exam_started_at')->nullable()->after('disqualified_at');
            $table->unsignedInteger('exam_current_index')->default(0)->after('exam_started_at');
            $table->timestamp('exam_submitted_at')->nullable()->after('exam_current_index');
        });
    }

    public function down(): void
    {
        Schema::table('game_participants', function (Blueprint $table) {
            $table->dropColumn([
                'exam_started_at',
                'exam_current_index',
                'exam_submitted_at',
            ]);
        });

        Schema::table('game_rooms', function (Blueprint $table) {
            $table->dropColumn(['exam_opens_at', 'exam_closes_at']);
        });
    }
};
