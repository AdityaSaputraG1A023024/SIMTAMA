<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('usulan_skripsi', 'attempt_ke')) {
            Schema::table('usulan_skripsi', function (Blueprint $table) {
                $table->unsignedInteger('attempt_ke')->default(1)->after('is_active');
            });
        }

        $this->backfillAttemptKe();
    }

    public function down(): void
    {
        if (Schema::hasColumn('usulan_skripsi', 'attempt_ke')) {
            Schema::table('usulan_skripsi', function (Blueprint $table) {
                $table->dropColumn('attempt_ke');
            });
        }
    }

    private function backfillAttemptKe(): void
    {
        $mahasiswaIds = DB::table('usulan_skripsi')
            ->select('mahasiswa_id')
            ->distinct()
            ->pluck('mahasiswa_id');

        foreach ($mahasiswaIds as $mahasiswaId) {
            $records = DB::table('usulan_skripsi')
                ->where('mahasiswa_id', $mahasiswaId)
                ->orderByRaw('COALESCE(submitted_at, approved_at, created_at) ASC')
                ->orderBy('id')
                ->get(['id']);

            $attempt = 1;

            foreach ($records as $record) {
                DB::table('usulan_skripsi')
                    ->where('id', $record->id)
                    ->update(['attempt_ke' => $attempt++]);
            }
        }
    }

};
