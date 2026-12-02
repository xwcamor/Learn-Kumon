<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // SQLite already stores these values as plain date strings; MySQL TIMESTAMP
        // needs an explicit UTC session before converting to timezone-neutral DATETIME.
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("SET time_zone = '+00:00'");
        DB::statement(
            'ALTER TABLE game_rooms ' .
            'MODIFY exam_opens_at DATETIME NULL, ' .
            'MODIFY exam_closes_at DATETIME NULL'
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("SET time_zone = '+00:00'");
        DB::statement(
            'ALTER TABLE game_rooms ' .
            'MODIFY exam_opens_at TIMESTAMP NULL, ' .
            'MODIFY exam_closes_at TIMESTAMP NULL'
        );
    }
};
