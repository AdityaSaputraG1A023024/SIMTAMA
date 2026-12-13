<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('berkas_akhir', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usulan_skripsi_id')->constrained('usulan_skripsi')->cascadeOnDelete();
            $table->string('jenis', 40);
            $table->string('file_path');
            $table->string('file_name');
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['usulan_skripsi_id', 'jenis']);
        });

        Schema::table('usulan_skripsi', function (Blueprint $table) {
            $table->timestamp('selesai_at')->nullable()->after('approved_at');
        });
    }

    public function down(): void
    {
        Schema::table('usulan_skripsi', function (Blueprint $table) {
            $table->dropColumn('selesai_at');
        });

        Schema::dropIfExists('berkas_akhir');
    }
};
