<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Normalize MySQL TIMESTAMP values before converting them to DATETIME.
        // The displayed schedule is Lima local time, but all persisted values are UTC.
        DB::statement("SET time_zone = '+00:00'");
        DB::statement(
            'ALTER TABLE game_rooms ' .
            'MODIFY exam_opens_at DATETIME NULL, ' .
            'MODIFY exam_closes_at DATETIME NULL'
        );
    }

    public function down(): void
    {
        DB::statement("SET time_zone = '+00:00'");
        DB::statement(
            'ALTER TABLE game_rooms ' .
            'MODIFY exam_opens_at TIMESTAMP NULL, ' .
            'MODIFY exam_closes_at TIMESTAMP NULL'
        );
    }
};
