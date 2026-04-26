<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('mahasiswa', 'status')) {
            Schema::table('mahasiswa', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('mahasiswa', 'status')) {
            Schema::table('mahasiswa', function (Blueprint $table) {
                $table->enum('status', ['aktif', 'cuti', 'non_aktif'])->default('aktif')->after('dosen_pa_id');
            });
        }
    }
};
