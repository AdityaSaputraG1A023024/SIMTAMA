<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penilaian_tahap', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usulan_skripsi_id')->constrained('usulan_skripsi')->cascadeOnDelete();
            $table->enum('tahap', ['sempro', 'semhas', 'sidang', 'evaluasi_publikasi']);
            $table->foreignId('dosen_id')->constrained('users')->cascadeOnDelete();
            $table->enum('peran', ['pembimbing_utama', 'pembimbing_pendamping', 'penguji_1', 'penguji_2']);
            $table->enum('status', ['lulus', 'gagal'])->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['usulan_skripsi_id', 'tahap', 'dosen_id'], 'penilaian_tahap_unique_assignment');
            $table->index(['tahap', 'dosen_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penilaian_tahap');
    }
};
