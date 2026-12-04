<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('exam_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_room_id')->constrained('game_rooms')->cascadeOnDelete();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email', 190);
            $table->timestamps();
            $table->unique(['game_room_id', 'email'], 'exam_invitation_room_email_unique');
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_invitations');
    }
};
