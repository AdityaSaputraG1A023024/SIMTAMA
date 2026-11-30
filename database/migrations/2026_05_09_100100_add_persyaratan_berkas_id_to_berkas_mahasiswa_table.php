<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('berkas_mahasiswa', function (Blueprint $table) {
            $table->foreignId('persyaratan_berkas_id')
                ->nullable()
                ->after('nama_berkas')
                ->constrained('persyaratan_berkas')
                ->nullOnDelete();
        });

        $requirements = DB::table('persyaratan_berkas')
            ->select(['id', 'tahap', 'nama'])
            ->get();

        foreach ($requirements as $requirement) {
            DB::table('berkas_mahasiswa')
                ->whereNull('persyaratan_berkas_id')
                ->where('jenis_berkas', $requirement->tahap)
                ->where('nama_berkas', $requirement->nama)
                ->update(['persyaratan_berkas_id' => $requirement->id]);
        }
    }

    public function down(): void
    {
        Schema::table('berkas_mahasiswa', function (Blueprint $table) {
            $table->dropConstrainedForeignId('persyaratan_berkas_id');
        });
    }
};
