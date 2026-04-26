<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_pendaftaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->onDelete('cascade');
            $table->foreignId('usulan_skripsi_id')->constrained('usulan_skripsi')->onDelete('cascade');
            $table->enum('jenis', ['sempro', 'semhas', 'sidang', 'evaluasi_publikasi']);
            $table->enum('status', ['pending', 'done', 'rescheduled', 'cancelled', 'scheduled'])->default('pending');
            $table->date('tanggal')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->string('ruang', 100)->nullable();
            $table->string('pembimbing_utama', 100)->nullable();
            $table->string('pembimbing_pendamping', 100)->nullable();
            $table->string('penguji_1', 100)->nullable();
            $table->string('penguji_2', 100)->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamps();

            $table->unique(['mahasiswa_id', 'usulan_skripsi_id', 'jenis'], 'jadwal_pendaftaran_unique');
        });

        $this->migrateOldTable('jadwal_sempro', 'sempro');
        $this->migrateOldTable('jadwal_semhas', 'semhas');
        $this->migrateOldTable('jadwal_sidang', 'sidang');
        $this->migrateOldTable('jadwal_evaluasi_publikasi', 'evaluasi_publikasi');

        Schema::dropIfExists('jadwal_sempro');
        Schema::dropIfExists('jadwal_semhas');
        Schema::dropIfExists('jadwal_sidang');
        Schema::dropIfExists('jadwal_evaluasi_publikasi');
    }

    public function down(): void
    {
        // Recreate old tables is intentionally skipped.
        Schema::dropIfExists('jadwal_pendaftaran');
    }

    private function migrateOldTable(string $table, string $jenis): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }

        DB::table($table)
            ->orderBy('id')
            ->chunkById(100, function ($rows) use ($jenis) {
                $payload = [];

                foreach ($rows as $row) {
                    $payload[] = [
                        'mahasiswa_id' => $row->mahasiswa_id,
                        'usulan_skripsi_id' => $row->usulan_skripsi_id,
                        'jenis' => $jenis,
                        'status' => $row->status ?? 'pending',
                        'tanggal' => $row->tanggal ?? null,
                        'jam_mulai' => $row->jam_mulai ?? null,
                        'jam_selesai' => $row->jam_selesai ?? null,
                        'ruang' => $row->ruang ?? null,
                        'pembimbing_utama' => $row->pembimbing_utama ?? null,
                        'pembimbing_pendamping' => $row->pembimbing_pendamping ?? null,
                        'penguji_1' => $row->penguji_1 ?? null,
                        'penguji_2' => $row->penguji_2 ?? null,
                        'scheduled_at' => $row->scheduled_at ?? null,
                        'created_at' => $row->created_at ?? now(),
                        'updated_at' => $row->updated_at ?? now(),
                    ];
                }

                if ($payload) {
                    DB::table('jadwal_pendaftaran')->insert($payload);
                }
            });
    }
};
