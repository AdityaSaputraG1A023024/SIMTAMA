<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periode', function (Blueprint $table) {
            $table->id();
            
            // Jenis periode (FIXED - tidak bisa tambah/kurang)
            $table->enum('jenis', [
                'pengajuan_usulan',
                'pendaftaran_sempro',
                'pendaftaran_semhas',
                'pendaftaran_sidang',
                'evaluasi_publikasi'
            ])->unique(); // ← UNIQUE! Setiap jenis cuma 1 row
            
            // Status buka/tutup
            $table->boolean('is_open')->default(false);
            
            // Tanggal periode
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            
            // Kuota
            $table->integer('kuota')->nullable();
            
            // Catatan/Deskripsi
            $table->text('catatan')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periode');
    }
};