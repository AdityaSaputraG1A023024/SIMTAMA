<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Hanya untuk dosen dan koordinator; kosong berarti belum diisi admin.
            $table->string('jabatan_akademik', 30)->nullable()->after('kbk_id');
            $table->string('pendidikan_terakhir', 5)->nullable()->after('jabatan_akademik');
            $table->boolean('homebase_informatika')->default(false)->after('pendidikan_terakhir');
        });

        Schema::create('ganti_judul', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usulan_skripsi_id')->constrained('usulan_skripsi')->cascadeOnDelete();
            $table->string('judul_lama');
            $table->string('judul_baru');
            $table->text('alasan');
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->timestamp('disetujui_pu_at')->nullable();
            $table->timestamp('disetujui_pp_at')->nullable();
            $table->foreignId('ditolak_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ganti_judul');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['jabatan_akademik', 'pendidikan_terakhir', 'homebase_informatika']);
        });
    }
};
