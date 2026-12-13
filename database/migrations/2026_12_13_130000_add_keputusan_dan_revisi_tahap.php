<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hasil_tahap', function (Blueprint $table) {
            // Kosong untuk hasil lama yang hanya mengenal lulus/gagal.
            $table->enum('keputusan', ['minor', 'major', 'ulang'])->nullable()->after('status');
            $table->date('batas_waktu')->nullable()->after('keputusan');
        });

        // Percobaan kini berlaku untuk semua tahap.
        DB::table('hasil_tahap')->whereNull('percobaan_ke')->update(['percobaan_ke' => 1]);
        DB::table('jadwal_pendaftaran')->whereNull('attempt_ke')->update(['attempt_ke' => 1]);

        Schema::create('revisi_tahap', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hasil_tahap_id')->unique()->constrained('hasil_tahap')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('file_name');
            $table->text('catatan')->nullable();
            $table->timestamp('diunggah_at');
            $table->timestamps();
        });

        Schema::create('persetujuan_revisi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('revisi_tahap_id')->constrained('revisi_tahap')->cascadeOnDelete();
            $table->string('peran', 50);
            $table->enum('status', ['menunggu', 'disetujui', 'dikembalikan'])->default('menunggu');
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diputuskan_at')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['revisi_tahap_id', 'peran']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('persetujuan_revisi');
        Schema::dropIfExists('revisi_tahap');

        Schema::table('hasil_tahap', function (Blueprint $table) {
            $table->dropColumn(['keputusan', 'batas_waktu']);
        });
    }
};
