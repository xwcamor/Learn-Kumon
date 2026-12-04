<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('timezone', 64)->default('America/Lima')->after('student_id');
        });

        Schema::table('quizzes', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('is_shared');
            $table->index('archived_at');
        });

        Schema::table('game_rooms', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('exam_closes_at');
            $table->index(['mode', 'archived_at']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->string('subject_type', 80);
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_name', 190)->nullable();
            $table->text('description')->nullable();
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['subject_type', 'subject_id']);
            $table->index(['actor_user_id', 'created_at']);
            $table->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');

        Schema::table('game_rooms', function (Blueprint $table) {
            $table->dropIndex(['mode', 'archived_at']);
            $table->dropColumn('archived_at');
        });

        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropIndex(['archived_at']);
            $table->dropColumn('archived_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('timezone');
        });
    }
};
