<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usulan_skripsi', function (Blueprint $table) {
            $table->timestamp('team_assigned_at')->nullable()->after('approved_at');
            $table->timestamp('team_updated_at')->nullable()->after('team_assigned_at');
        });
    }

    public function down(): void
    {
        Schema::table('usulan_skripsi', function (Blueprint $table) {
            $table->dropColumn(['team_assigned_at', 'team_updated_at']);
        });
    }
};
