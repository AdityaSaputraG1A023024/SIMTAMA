<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('penilaian_tahap')
            ->where('peran', 'utama')
            ->update(['peran' => 'penguji_1']);

        DB::table('penilaian_tahap')
            ->where('peran', 'anggota')
            ->update(['peran' => 'penguji_2']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE penilaian_tahap MODIFY peran ENUM('pembimbing_utama','pembimbing_pendamping','penguji_1','penguji_2') NOT NULL");
        }
    }

    public function down(): void
    {
        DB::table('penilaian_tahap')
            ->where('peran', 'pembimbing_utama')
            ->update(['peran' => 'anggota']);

        DB::table('penilaian_tahap')
            ->where('peran', 'pembimbing_pendamping')
            ->update(['peran' => 'anggota']);

        DB::table('penilaian_tahap')
            ->where('peran', 'penguji_1')
            ->update(['peran' => 'utama']);

        DB::table('penilaian_tahap')
            ->where('peran', 'penguji_2')
            ->update(['peran' => 'anggota']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE penilaian_tahap MODIFY peran ENUM('utama','anggota') NOT NULL");
        }
    }
};
