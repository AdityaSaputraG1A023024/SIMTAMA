<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->enum('jalur', ['reguler', 'publikasi'])->nullable()->after('angkatan');
            $table->timestamp('jalur_selected_at')->nullable()->after('jalur');
        });
    }

    public function down(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->dropColumn(['jalur', 'jalur_selected_at']);
        });
    }
};