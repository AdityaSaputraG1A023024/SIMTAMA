<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hasil_tahap', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usulan_skripsi_id')->constrained('usulan_skripsi')->cascadeOnDelete();
            $table->enum('tahap', ['sempro', 'semhas', 'sidang', 'evaluasi_publikasi']);
            $table->enum('status', ['lulus', 'gagal']);
            $table->unsignedInteger('percobaan_ke')->nullable();
            $table->foreignId('ditentukan_oleh')->constrained('users')->cascadeOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['usulan_skripsi_id', 'tahap', 'percobaan_ke'], 'hasil_tahap_unique_attempt');
            $table->index(['tahap', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hasil_tahap');
    }
};
