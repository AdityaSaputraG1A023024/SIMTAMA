<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const JENIS_LAMA = [
        'pengajuan_usulan',
        'pendaftaran_sempro',
        'pendaftaran_semhas',
        'pendaftaran_sidang',
        'evaluasi_publikasi',
    ];

    public function up(): void
    {
        Schema::create('kompre_pendaftaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->unsignedTinyInteger('percobaan');
            // Klaster yang diuji pada percobaan ini: keduanya, klaster_1, atau klaster_2.
            $table->string('cakupan', 20)->default('keduanya');
            $table->string('judul');
            $table->foreignId('kbk_id')->constrained('kbk');
            $table->string('file_formulir');
            $table->string('file_transkrip');
            $table->string('status', 20)->default('diajukan');
            $table->text('catatan_admin')->nullable();
            $table->date('tanggal')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->string('ruang', 100)->nullable();
            $table->foreignId('penguji_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('nilai_klaster_1', 5, 2)->nullable();
            $table->decimal('nilai_klaster_2', 5, 2)->nullable();
            $table->text('catatan_penguji')->nullable();
            // Tiga desimal agar rata-rata 69,995 tidak dibulatkan menjadi 70.
            $table->decimal('nilai_akhir', 6, 3)->nullable();
            $table->string('hasil', 20)->nullable();
            // Keputusan admin setelah belum lulus, memakai nilai yang sama dengan cakupan.
            $table->string('ulang_cakupan', 20)->nullable();
            $table->timestamps();

            $table->unique(['mahasiswa_id', 'percobaan']);
        });

        Schema::table('periode', function (Blueprint $table) {
            $table->enum('jenis', [...self::JENIS_LAMA, 'pendaftaran_kompre'])->change();
        });

        DB::table('periode')->insertOrIgnore([
            'jenis' => 'pendaftaran_kompre',
            'is_open' => false,
            'catatan' => 'Periode pendaftaran Ujian Komprehensif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('periode')->where('jenis', 'pendaftaran_kompre')->delete();

        Schema::table('periode', function (Blueprint $table) {
            $table->enum('jenis', self::JENIS_LAMA)->change();
        });

        Schema::dropIfExists('kompre_pendaftaran');
    }
};
