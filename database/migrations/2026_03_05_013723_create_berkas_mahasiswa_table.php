<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('berkas_mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->onDelete('cascade');
            $table->foreignId('usulan_skripsi_id')->constrained('usulan_skripsi')->onDelete('cascade');
            
            $table->enum('jenis_berkas', ['sempro', 'semhas', 'sidang', 'evaluasi_publikasi']);
            $table->string('nama_berkas'); // nama file requirement (misal: "Surat Rekomendasi")
            $table->string('file_path');
            $table->string('file_name');
            $table->integer('file_size'); // dalam bytes
            
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('catatan_admin')->nullable();
            
            $table->timestamp('uploaded_at');
            $table->timestamp('validated_at')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berkas_mahasiswa');
    }
};
