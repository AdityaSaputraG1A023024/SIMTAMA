<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('berkas_mahasiswa')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();
        if ($driver !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE berkas_mahasiswa MODIFY jenis_berkas ENUM('sempro','semhas','sidang','evaluasi_publikasi') NOT NULL");
    }

    public function down(): void
    {
        if (!Schema::hasTable('berkas_mahasiswa')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();
        if ($driver !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE berkas_mahasiswa MODIFY jenis_berkas ENUM('sempro','semhas','sidang') NOT NULL");
    }
};
