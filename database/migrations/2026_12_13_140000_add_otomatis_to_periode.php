<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('periode', function (Blueprint $table) {
            // Buka otomatis pada hari kerja pertama tiap bulan (Panduan subbab 2.6.5).
            $table->boolean('otomatis')->default(false)->after('is_open');
        });
    }

    public function down(): void
    {
        Schema::table('periode', fn (Blueprint $table) => $table->dropColumn('otomatis'));
    }
};
