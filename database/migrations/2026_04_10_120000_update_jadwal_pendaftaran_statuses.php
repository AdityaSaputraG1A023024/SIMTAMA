<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_pendaftaran_log', function (Blueprint $table) {
            $table->string('old_status', 20)->nullable()->after('changed_by');
            $table->string('new_status', 20)->nullable()->after('old_status');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE jadwal_pendaftaran MODIFY status ENUM('pending','done','rescheduled','cancelled','scheduled') NOT NULL DEFAULT 'pending'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE jadwal_pendaftaran MODIFY status ENUM('pending','done') NOT NULL DEFAULT 'pending'");
        }

        Schema::table('jadwal_pendaftaran_log', function (Blueprint $table) {
            $table->dropColumn(['old_status', 'new_status']);
        });
    }
};
