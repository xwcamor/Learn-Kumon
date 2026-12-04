<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('game_rooms', function (Blueprint $table): void {
            $table->dateTime('expired_at')->nullable()->after('archived_at');
            $table->index(['mode', 'status', 'expired_at'], 'game_rooms_lifecycle_idx');
        });
    }

    public function down(): void
    {
        Schema::table('game_rooms', function (Blueprint $table): void {
            $table->dropIndex('game_rooms_lifecycle_idx');
            $table->dropColumn('expired_at');
        });
    }
};
