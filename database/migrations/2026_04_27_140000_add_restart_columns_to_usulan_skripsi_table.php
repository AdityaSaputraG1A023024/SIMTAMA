<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usulan_skripsi', function (Blueprint $table) {
            $table->string('restart_reason_code', 50)->nullable()->after('catatan_koordinator');
            $table->timestamp('restart_ready_at')->nullable()->after('restart_reason_code');
            $table->timestamp('restart_started_at')->nullable()->after('restart_ready_at');
        });
    }

    public function down(): void
    {
        Schema::table('usulan_skripsi', function (Blueprint $table) {
            $table->dropColumn([
                'restart_reason_code',
                'restart_ready_at',
                'restart_started_at',
            ]);
        });
    }
};
