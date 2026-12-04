<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table): void {
            // Personal library: owner + active state + type + newest first.
            $table->index(
                ['user_id', 'archived_at', 'is_template', 'is_shared', 'created_at'],
                'quizzes_owner_page_idx'
            );

            // Institutional shared banks are paginated separately.
            $table->index(
                ['is_shared', 'archived_at', 'is_template', 'created_at'],
                'quizzes_shared_page_idx'
            );
        });

        Schema::table('game_rooms', function (Blueprint $table): void {
            // Teacher's room history and exam history.
            $table->index(
                ['host_id', 'archived_at', 'created_at'],
                'game_rooms_host_page_idx'
            );

            // Institutional/admin exam listing.
            $table->index(
                ['mode', 'archived_at', 'created_at'],
                'game_rooms_exam_page_idx'
            );

            // Public lobby discovery.
            $table->index(
                ['mode', 'visibility', 'status', 'archived_at', 'created_at'],
                'game_rooms_public_page_idx'
            );
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            // Admin audit view is not scoped to one actor.
            $table->index('created_at', 'audit_logs_recent_page_idx');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropIndex('audit_logs_recent_page_idx');
        });

        Schema::table('game_rooms', function (Blueprint $table): void {
            $table->dropIndex('game_rooms_host_page_idx');
            $table->dropIndex('game_rooms_exam_page_idx');
            $table->dropIndex('game_rooms_public_page_idx');
        });

        Schema::table('quizzes', function (Blueprint $table): void {
            $table->dropIndex('quizzes_owner_page_idx');
            $table->dropIndex('quizzes_shared_page_idx');
        });
    }
};
