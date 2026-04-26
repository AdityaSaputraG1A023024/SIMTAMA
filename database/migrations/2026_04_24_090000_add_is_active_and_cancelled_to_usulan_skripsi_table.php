<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if (!Schema::hasColumn('usulan_skripsi', 'is_active')) {
            Schema::table('usulan_skripsi', function (Blueprint $table) {
                $table->boolean('is_active')->default(false)->after('status');
            });
        }

        if ($driver === 'sqlite') {
            $this->backfillIsActive();

            return;
        }

        DB::statement("ALTER TABLE usulan_skripsi MODIFY status ENUM('draft','submitted','under_review','approved','rejected','cancelled') NOT NULL DEFAULT 'draft'");

        $this->backfillIsActive();
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver !== 'sqlite') {
            DB::table('usulan_skripsi')
                ->where('status', 'cancelled')
                ->update([
                    'status' => 'rejected',
                    'rejected_at' => DB::raw('COALESCE(rejected_at, CURRENT_TIMESTAMP)'),
                ]);

            DB::statement("ALTER TABLE usulan_skripsi MODIFY status ENUM('draft','submitted','under_review','approved','rejected') NOT NULL DEFAULT 'draft'");
        }

        if (Schema::hasColumn('usulan_skripsi', 'is_active')) {
            Schema::table('usulan_skripsi', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }

    private function backfillIsActive(): void
    {
        DB::table('usulan_skripsi')->update(['is_active' => false]);

        $mahasiswaIds = DB::table('usulan_skripsi')
            ->select('mahasiswa_id')
            ->distinct()
            ->pluck('mahasiswa_id');

        foreach ($mahasiswaIds as $mahasiswaId) {
            $activeId = DB::table('usulan_skripsi')
                ->where('mahasiswa_id', $mahasiswaId)
                ->whereIn('status', ['submitted', 'under_review', 'approved'])
                ->orderByRaw('COALESCE(submitted_at, approved_at, created_at) DESC')
                ->orderByDesc('id')
                ->value('id');

            if ($activeId) {
                DB::table('usulan_skripsi')
                    ->where('id', $activeId)
                    ->update(['is_active' => true]);
            }
        }
    }
};
