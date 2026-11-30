<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE jadwal_pendaftaran MODIFY status ENUM('pending','done','cancelled','scheduled') NOT NULL DEFAULT 'pending'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE jadwal_pendaftaran MODIFY status ENUM('pending','done','rescheduled','cancelled','scheduled') NOT NULL DEFAULT 'pending'");
        }
    }
};
