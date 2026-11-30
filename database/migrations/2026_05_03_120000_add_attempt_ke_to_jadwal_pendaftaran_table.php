<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('jadwal_pendaftaran', 'attempt_ke')) {
            Schema::table('jadwal_pendaftaran', function (Blueprint $table) {
                $table->unsignedInteger('attempt_ke')->nullable()->after('jenis');
            });
        }

        $grouped = DB::table('jadwal_pendaftaran')
            ->select('usulan_skripsi_id', 'jenis')
            ->whereNotNull('usulan_skripsi_id')
            ->whereIn('jenis', ['sidang', 'evaluasi_publikasi'])
            ->groupBy('usulan_skripsi_id', 'jenis')
            ->get();

        foreach ($grouped as $group) {
            $attempt = 1;

            $rows = DB::table('jadwal_pendaftaran')
                ->where('usulan_skripsi_id', $group->usulan_skripsi_id)
                ->where('jenis', $group->jenis)
                ->orderBy('tanggal')
                ->orderBy('created_at')
                ->orderBy('id')
                ->get(['id']);

            foreach ($rows as $row) {
                DB::table('jadwal_pendaftaran')
                    ->where('id', $row->id)
                    ->update(['attempt_ke' => $attempt++]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('jadwal_pendaftaran', 'attempt_ke')) {
            Schema::table('jadwal_pendaftaran', function (Blueprint $table) {
                $table->dropColumn('attempt_ke');
            });
        }
    }
};
