<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_pendaftaran', function (Blueprint $table) {
            $table->enum('status_penilaian', ['belum_dinilai', 'sedang_dinilai', 'selesai'])
                ->default('belum_dinilai')
                ->after('status');
        });

        Schema::table('penilaian_tahap', function (Blueprint $table) {
            $table->foreignId('created_from_jadwal_id')
                ->nullable()
                ->after('usulan_skripsi_id')
                ->constrained('jadwal_pendaftaran')
                ->cascadeOnDelete();
            $table->boolean('is_locked')->default(false)->after('submitted_at');
        });

        DB::table('jadwal_pendaftaran')
            ->join('usulan_skripsi', 'usulan_skripsi.id', '=', 'jadwal_pendaftaran.usulan_skripsi_id')
            ->select([
                'jadwal_pendaftaran.id as jadwal_id',
                'jadwal_pendaftaran.usulan_skripsi_id',
                'jadwal_pendaftaran.jenis',
                'usulan_skripsi.pembimbing_utama_id',
                'usulan_skripsi.pembimbing_pendamping_id',
                'usulan_skripsi.penguji_1_id',
                'usulan_skripsi.penguji_2_id',
            ])
            ->orderBy('jadwal_pendaftaran.id')
            ->chunk(100, function ($rows) {
                $payload = [];
                $now = now();

                foreach ($rows as $row) {
                    if (in_array($row->jenis, ['sempro', 'sidang', 'evaluasi_publikasi'], true) && $row->pembimbing_utama_id) {
                        $payload[] = [
                            'usulan_skripsi_id' => $row->usulan_skripsi_id,
                            'created_from_jadwal_id' => $row->jadwal_id,
                            'tahap' => $row->jenis,
                            'dosen_id' => $row->pembimbing_utama_id,
                            'peran' => 'pembimbing_utama',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    if (in_array($row->jenis, ['sempro', 'sidang', 'evaluasi_publikasi'], true) && $row->pembimbing_pendamping_id) {
                        $payload[] = [
                            'usulan_skripsi_id' => $row->usulan_skripsi_id,
                            'created_from_jadwal_id' => $row->jadwal_id,
                            'tahap' => $row->jenis,
                            'dosen_id' => $row->pembimbing_pendamping_id,
                            'peran' => 'pembimbing_pendamping',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    if ($row->penguji_1_id) {
                        $payload[] = [
                            'usulan_skripsi_id' => $row->usulan_skripsi_id,
                            'created_from_jadwal_id' => $row->jadwal_id,
                            'tahap' => $row->jenis,
                            'dosen_id' => $row->penguji_1_id,
                            'peran' => 'penguji_1',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    if ($row->penguji_2_id) {
                        $payload[] = [
                            'usulan_skripsi_id' => $row->usulan_skripsi_id,
                            'created_from_jadwal_id' => $row->jadwal_id,
                            'tahap' => $row->jenis,
                            'dosen_id' => $row->penguji_2_id,
                            'peran' => 'penguji_2',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                if ($payload !== []) {
                    DB::table('penilaian_tahap')->upsert(
                        $payload,
                        ['usulan_skripsi_id', 'tahap', 'dosen_id'],
                        ['created_from_jadwal_id', 'peran', 'updated_at']
                    );
                }
            });

        DB::table('penilaian_tahap')
            ->select(['id', 'usulan_skripsi_id', 'tahap'])
            ->orderBy('id')
            ->chunk(100, function ($rows) {
                foreach ($rows as $row) {
                    $jadwalId = DB::table('jadwal_pendaftaran')
                        ->where('usulan_skripsi_id', $row->usulan_skripsi_id)
                        ->where('jenis', $row->tahap)
                        ->value('id');

                    if ($jadwalId) {
                        DB::table('penilaian_tahap')
                            ->where('id', $row->id)
                            ->update(['created_from_jadwal_id' => $jadwalId]);
                    }
                }
            });

        DB::table('jadwal_pendaftaran')
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('hasil_tahap')
                    ->whereColumn('hasil_tahap.usulan_skripsi_id', 'jadwal_pendaftaran.usulan_skripsi_id')
                    ->whereColumn('hasil_tahap.tahap', 'jadwal_pendaftaran.jenis');
            })
            ->update(['status_penilaian' => 'selesai']);

        DB::table('jadwal_pendaftaran')
            ->where('status_penilaian', 'belum_dinilai')
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('penilaian_tahap')
                    ->whereColumn('penilaian_tahap.created_from_jadwal_id', 'jadwal_pendaftaran.id')
                    ->whereNotNull('penilaian_tahap.submitted_at');
            })
            ->update(['status_penilaian' => 'sedang_dinilai']);

        DB::table('penilaian_tahap')
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('hasil_tahap')
                    ->whereColumn('hasil_tahap.usulan_skripsi_id', 'penilaian_tahap.usulan_skripsi_id')
                    ->whereColumn('hasil_tahap.tahap', 'penilaian_tahap.tahap');
            })
            ->update(['is_locked' => true]);

        Schema::table('penilaian_tahap', function (Blueprint $table) {
            $table->unique(['created_from_jadwal_id', 'dosen_id'], 'penilaian_tahap_unique_jadwal_dosen');
            $table->unique(['created_from_jadwal_id', 'peran'], 'penilaian_tahap_unique_jadwal_peran');
            $table->index(['created_from_jadwal_id', 'peran'], 'penilaian_tahap_jadwal_peran_index');
        });
    }

    public function down(): void
    {
        Schema::table('penilaian_tahap', function (Blueprint $table) {
            $table->dropUnique('penilaian_tahap_unique_jadwal_dosen');
            $table->dropUnique('penilaian_tahap_unique_jadwal_peran');
            $table->dropIndex('penilaian_tahap_jadwal_peran_index');
            $table->dropConstrainedForeignId('created_from_jadwal_id');
            $table->dropColumn('is_locked');
        });

        Schema::table('jadwal_pendaftaran', function (Blueprint $table) {
            $table->dropColumn('status_penilaian');
        });
    }
};
