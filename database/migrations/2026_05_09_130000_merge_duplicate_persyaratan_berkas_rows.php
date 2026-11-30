<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicateGroups = DB::table('persyaratan_berkas')
            ->select('tahap', 'nama', DB::raw('COUNT(*) as total'))
            ->groupBy('tahap', 'nama')
            ->having('total', '>', 1)
            ->get();

        foreach ($duplicateGroups as $group) {
            $rows = DB::table('persyaratan_berkas')
                ->where('tahap', $group->tahap)
                ->where('nama', $group->nama)
                ->orderBy('id')
                ->get(['id']);

            $keeperId = $rows->first()?->id;
            $duplicateIds = $rows->skip(1)->pluck('id')->all();

            if (!$keeperId || $duplicateIds === []) {
                continue;
            }

            DB::table('berkas_mahasiswa')
                ->whereIn('persyaratan_berkas_id', $duplicateIds)
                ->update(['persyaratan_berkas_id' => $keeperId]);

            DB::table('persyaratan_berkas')
                ->whereIn('id', $duplicateIds)
                ->delete();
        }

        Schema::table('persyaratan_berkas', function (Blueprint $table) {
            $table->unique(['tahap', 'nama'], 'persyaratan_berkas_tahap_nama_unique');
        });
    }

    public function down(): void
    {
        Schema::table('persyaratan_berkas', function (Blueprint $table) {
            $table->dropUnique('persyaratan_berkas_tahap_nama_unique');
        });
    }
};
