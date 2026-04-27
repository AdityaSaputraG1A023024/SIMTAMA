<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usulan_skripsi', function (Blueprint $table) {
            $table->foreignId('kbk_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('usulan_skripsi', function (Blueprint $table) {
            $table->foreignId('kbk_id')->nullable(false)->change();
        });
    }
};
