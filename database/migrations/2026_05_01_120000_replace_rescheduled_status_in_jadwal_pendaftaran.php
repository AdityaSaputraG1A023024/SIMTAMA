<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('jadwal_pendaftaran')
            ->where('status', 'rescheduled')
            ->update(['status' => 'done']);
    }

    public function down(): void
    {
        // Irreversible data normalization.
    }
};
