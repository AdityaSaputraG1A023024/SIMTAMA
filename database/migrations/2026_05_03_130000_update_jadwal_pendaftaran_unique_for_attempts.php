<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! $this->hasIndex('jadwal_pendaftaran', 'jadwal_pendaftaran_mahasiswa_id_index')) {
            Schema::table('jadwal_pendaftaran', function (Blueprint $table) {
                $table->index('mahasiswa_id', 'jadwal_pendaftaran_mahasiswa_id_index');
            });
        }

        Schema::table('jadwal_pendaftaran', function (Blueprint $table) {
            if ($this->hasIndex('jadwal_pendaftaran', 'jadwal_pendaftaran_unique')) {
                $table->dropUnique('jadwal_pendaftaran_unique');
            }

            if (! $this->hasIndex('jadwal_pendaftaran', 'jadwal_pendaftaran_attempt_unique')) {
                $table->unique(['mahasiswa_id', 'usulan_skripsi_id', 'jenis', 'attempt_ke'], 'jadwal_pendaftaran_attempt_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_pendaftaran', function (Blueprint $table) {
            if ($this->hasIndex('jadwal_pendaftaran', 'jadwal_pendaftaran_attempt_unique')) {
                $table->dropUnique('jadwal_pendaftaran_attempt_unique');
            }

            if (! $this->hasIndex('jadwal_pendaftaran', 'jadwal_pendaftaran_unique')) {
                $table->unique(['mahasiswa_id', 'usulan_skripsi_id', 'jenis'], 'jadwal_pendaftaran_unique');
            }
        });
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        return Schema::hasIndex($table, $indexName);
    }
};
