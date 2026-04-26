<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_usulan_skripsi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usulan_skripsi_id')->constrained('usulan_skripsi')->onDelete('cascade');
            $table->enum('jenis_berkas', ['proposal', 'transkrip', 'krs']);
            $table->string('file_path');
            $table->string('file_name');
            $table->unsignedBigInteger('file_size');
            $table->timestamps();

            $table->unique(['usulan_skripsi_id', 'jenis_berkas']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_usulan_skripsi');
    }
};
