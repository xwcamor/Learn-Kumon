<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // MySQL TIMESTAMP values are converted through the connection timezone.
        // Fix that timezone for the conversion, then keep these instants as UTC DATETIME
        // values so the application never depends on the MySQL server's local timezone.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("SET time_zone = '+00:00'");

            Schema::table('game_rooms', function (Blueprint $table) {
                $table->dateTime('exam_opens_at')->nullable()->change();
                $table->dateTime('exam_closes_at')->nullable()->change();
            });

            Schema::table('game_participants', function (Blueprint $table) {
                $table->dateTime('exam_started_at')->nullable()->change();
                $table->dateTime('exam_submitted_at')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("SET time_zone = '+00:00'");

            Schema::table('game_rooms', function (Blueprint $table) {
                $table->timestamp('exam_opens_at')->nullable()->change();
                $table->timestamp('exam_closes_at')->nullable()->change();
            });

            Schema::table('game_participants', function (Blueprint $table) {
                $table->timestamp('exam_started_at')->nullable()->change();
                $table->timestamp('exam_submitted_at')->nullable()->change();
            });
        }
    }
};
