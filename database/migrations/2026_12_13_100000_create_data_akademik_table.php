<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_akademik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->unique()->constrained('mahasiswa')->cascadeOnDelete();
            $table->unsignedSmallInteger('sks_lulus');
            $table->decimal('ipk', 3, 2);
            $table->boolean('ada_nilai_d_e');
            $table->string('nilai_metodologi', 2)->nullable();
            $table->boolean('mk_skripsi_di_krs');
            $table->unsignedTinyInteger('mk_peminatan');
            $table->unsignedSmallInteger('sks_peminatan');
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_akademik');
    }
};
