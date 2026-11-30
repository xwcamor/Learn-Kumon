<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('game_rooms', function (Blueprint $table) {
            $table->boolean('lock_keyboard')->default(false);
            $table->boolean('require_fullscreen')->default(false);
            $table->unsignedTinyInteger('fullscreen_exit_limit')->default(3);
        });

        Schema::table('game_participants', function (Blueprint $table) {
            $table->unsignedTinyInteger('fullscreen_exit_count')->default(0);
            $table->boolean('is_disqualified')->default(false);
            $table->timestamp('disqualified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('game_participants', function (Blueprint $table) {
            $table->dropColumn(['fullscreen_exit_count', 'is_disqualified', 'disqualified_at']);
        });

        Schema::table('game_rooms', function (Blueprint $table) {
            $table->dropColumn(['lock_keyboard', 'require_fullscreen', 'fullscreen_exit_limit']);
        });
    }
};
