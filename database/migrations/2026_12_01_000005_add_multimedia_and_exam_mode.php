<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->string('background_path')->nullable();
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->string('image_path')->nullable();
            $table->string('audio_path')->nullable();
            $table->string('youtube_video_id', 20)->nullable();
            $table->unsignedInteger('youtube_start_seconds')->nullable();
            $table->unsignedInteger('youtube_end_seconds')->nullable();
        });

        Schema::table('game_rooms', function (Blueprint $table) {
            $table->string('mode', 12)->default('game');
            $table->decimal('grade_max', 6, 2)->default(20);
        });
    }

    public function down(): void
    {
        Schema::table('game_rooms', function (Blueprint $table) {
            $table->dropColumn(['mode', 'grade_max']);
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn([
                'image_path', 'audio_path', 'youtube_video_id',
                'youtube_start_seconds', 'youtube_end_seconds',
            ]);
        });

        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn('background_path');
        });
    }
};
