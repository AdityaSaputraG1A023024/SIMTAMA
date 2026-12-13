<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelaksanaan_seminar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_pendaftaran_id')->unique()->constrained('jadwal_pendaftaran')->cascadeOnDelete();
            // Ketiga kolom audiens tidak tumpang tindih; jumlahnya adalah total audiens.
            $table->unsignedSmallInteger('audiens_belum_keduanya');
            $table->unsignedSmallInteger('audiens_belum_semhas');
            $table->unsignedSmallInteger('audiens_lainnya');
            $table->json('dosen_luring');
            $table->string('foto_depan')->nullable();
            $table->string('foto_belakang')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pelaksanaan_seminar');
    }
};
