<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! $this->hasIndex('penilaian_tahap', 'penilaian_tahap_usulan_skripsi_id_index')) {
            Schema::table('penilaian_tahap', function (Blueprint $table) {
                $table->index('usulan_skripsi_id', 'penilaian_tahap_usulan_skripsi_id_index');
            });
        }

        Schema::table('penilaian_tahap', function (Blueprint $table) {
            if ($this->hasIndex('penilaian_tahap', 'penilaian_tahap_unique_assignment')) {
                $table->dropUnique('penilaian_tahap_unique_assignment');
            }
        });
    }

    public function down(): void
    {
        Schema::table('penilaian_tahap', function (Blueprint $table) {
            if (! $this->hasIndex('penilaian_tahap', 'penilaian_tahap_unique_assignment')) {
                $table->unique(['usulan_skripsi_id', 'tahap', 'dosen_id'], 'penilaian_tahap_unique_assignment');
            }
        });
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        return Schema::hasIndex($table, $indexName);
    }
};
