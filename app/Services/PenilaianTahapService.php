<?php

namespace App\Services;

use App\Models\HasilTahap;
use App\Models\JadwalPendaftaran;
use App\Models\PenilaianTahap;
use App\Models\User;
use App\Models\UsulanSkripsi;
use App\Support\ActiveThesis;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PenilaianTahapService
{
    public const TAHAP_OPTIONS = ['sempro', 'semhas', 'sidang', 'evaluasi_publikasi'];
    private const FOUR_EVALUATOR_STAGES = ['sempro', 'semhas', 'sidang', 'evaluasi_publikasi'];

    public function createAssignmentsFromJadwal(JadwalPendaftaran $jadwal): Collection
    {
        $jadwal->loadMissing('usulanSkripsi');

        $usulan = $jadwal->usulanSkripsi;

        if (!$usulan) {
            throw ValidationException::withMessages([
                'jadwal' => 'Jadwal belum terhubung ke usulan skripsi.',
            ]);
        }

        $usulan->assertActive();
        $this->assertValidTahap($jadwal->jenis);
        $this->assertTeamReady($usulan, $jadwal->jenis);

        return DB::transaction(function () use ($jadwal, $usulan) {
            $assignments = $this->assignmentDefinitions($jadwal, $usulan);

            foreach ($assignments as $assignment) {
                PenilaianTahap::query()->updateOrCreate(
                    [
                        'created_from_jadwal_id' => $jadwal->id,
                        'peran' => $assignment['peran'],
                    ],
                    [
                        'usulan_skripsi_id' => $usulan->id,
                        'tahap' => $jadwal->jenis,
                        'dosen_id' => $assignment['dosen_id'],
                    ]
                );
            }

            $this->syncJadwalStatusPenilaian($jadwal->fresh());

            return $this->getAssignmentsForJadwal($jadwal->fresh());
        });
    }

    public function getAssignmentsForJadwal(JadwalPendaftaran $jadwal): Collection
    {
        return PenilaianTahap::query()
            ->with('dosen')
            ->where('created_from_jadwal_id', $jadwal->id)
            ->orderBy('id')
            ->get()
            ->sortBy(fn (PenilaianTahap $item) => PenilaianTahap::roleOrder()[$item->peran] ?? 999)
            ->values();
    }

    /** Percobaan yang sedang berjalan: bertambah setiap kali hasil terakhir dinyatakan ulang. */
    public function currentAttempt(UsulanSkripsi $usulan, string $tahap): int
    {
        $hasil = $this->finalResult($usulan, $tahap);

        if (!$hasil) {
            return 1;
        }

        return $hasil->status === 'lulus' ? $hasil->percobaan_ke : $hasil->percobaan_ke + 1;
    }

    /** Jadwal untuk percobaan yang sedang berjalan; dibuat pending bila belum ada. */
    public function jadwalPercobaan(UsulanSkripsi $usulan, string $tahap): JadwalPendaftaran
    {
        $this->assertValidTahap($tahap);

        return JadwalPendaftaran::query()->firstOrCreate(
            [
                'mahasiswa_id' => $usulan->mahasiswa_id,
                'usulan_skripsi_id' => $usulan->id,
                'jenis' => $tahap,
                'attempt_ke' => $this->currentAttempt($usulan, $tahap),
            ],
            [
                'status' => JadwalPendaftaran::STATUS_PENDING,
                'pembimbing_utama' => $usulan->pembimbingUtama?->name,
                'pembimbing_pendamping' => $usulan->pembimbingPendamping?->name,
                'penguji_1' => $usulan->penguji1?->name,
                'penguji_2' => $usulan->penguji2?->name,
            ]
        );
    }

    public function finalResult(UsulanSkripsi $usulan, string $tahap): ?HasilTahap
    {
        return ActiveThesis::latestStageResult($usulan, $tahap);
    }

    public function resultForJadwal(JadwalPendaftaran $jadwal): ?HasilTahap
    {
        return HasilTahap::query()
            ->where('usulan_skripsi_id', $jadwal->usulan_skripsi_id)
            ->where('tahap', $jadwal->jenis)
            ->where('percobaan_ke', $jadwal->attempt_ke)
            ->latest('id')
            ->first();
    }

    public function getAccessibleJadwal(UsulanSkripsi $usulan, string $tahap, User $dosen, ?int $jadwalId = null): JadwalPendaftaran
    {
        $usulan->assertActive();
        $this->assertValidTahap($tahap);
        $this->assertDosenAssigned($usulan, $tahap, $dosen);

        $jadwalQuery = JadwalPendaftaran::query()
            ->with(['mahasiswa.user', 'usulanSkripsi', 'penilaianTahap.dosen'])
            ->where('usulan_skripsi_id', $usulan->id)
            ->where('jenis', $tahap);

        if ($jadwalId) {
            $jadwalQuery->whereKey($jadwalId);
        } else {
            $jadwalQuery
                ->orderByDesc('attempt_ke')
                ->orderByDesc('tanggal')
                ->orderByDesc('id');
        }

        $jadwal = $jadwalQuery->first();

        if (!$jadwal) {
            abort(404);
        }

        if (!in_array($jadwal->status, JadwalPendaftaran::assessableStatuses(), true)) {
            abort(403, 'Jadwal penilaian tidak valid untuk diakses.');
        }

        return $jadwal;
    }

    public function submitPenilaian(UsulanSkripsi $usulan, string $tahap, User $dosen, array $data, ?int $jadwalId = null): PenilaianTahap
    {
        return DB::transaction(function () use ($usulan, $tahap, $dosen, $data, $jadwalId) {
            $jadwal = $this->getAccessibleJadwal($usulan, $tahap, $dosen, $jadwalId);
            $this->guardCanEditPenilaian($jadwal, $dosen);

            $penilaian = PenilaianTahap::query()
                ->where('created_from_jadwal_id', $jadwal->id)
                ->where('dosen_id', $dosen->id)
                ->firstOrFail();

            $payload = [
                'catatan' => $data['catatan'],
                'submitted_at' => now(),
                'status' => $tahap === 'semhas' ? null : $data['status'],
            ];

            $penilaian->update($payload);

            $this->syncJadwalStatusPenilaian($jadwal->fresh());

            return $penilaian->fresh('dosen');
        });
    }

    public function finalize(UsulanSkripsi $usulan, string $tahap, User $dosenUtama, array $data, ?int $jadwalId = null): HasilTahap
    {
        return DB::transaction(function () use ($usulan, $tahap, $dosenUtama, $data, $jadwalId) {
            $this->assertValidTahap($tahap);
            $this->assertPengujiUtama($usulan, $dosenUtama);
            $jadwal = $this->getAccessibleJadwal($usulan, $tahap, $dosenUtama, $jadwalId);

            $penilaian = $this->getAssignmentsForJadwal($jadwal);

            if ($this->resultForJadwal($jadwal)) {
                throw ValidationException::withMessages([
                    'tahap' => 'Percobaan tahap ini sudah difinalisasi.',
                ]);
            }

            if ($penilaian->contains(fn (PenilaianTahap $item) => !$item->isSubmitted())) {
                throw ValidationException::withMessages([
                    'penilaian' => 'Semua dosen harus mengisi penilaian sebelum hasil akhir ditentukan.',
                ]);
            }

            if ($penilaian->count() !== $this->requiredEvaluatorCount($tahap)) {
                throw ValidationException::withMessages([
                    'penilaian' => 'Data evaluator belum lengkap untuk tahap ini.',
                ]);
            }

            $conflict = $this->hasConflict($penilaian, $tahap);
            $keputusan = $data['keputusan'];
            $catatan = trim((string) ($data['catatan'] ?? ''));

            if ($conflict && $catatan === '') {
                throw ValidationException::withMessages([
                    'catatan' => 'Catatan keputusan wajib diisi jika terdapat konflik penilaian.',
                ]);
            }

            $hasil = HasilTahap::query()->create([
                'usulan_skripsi_id' => $usulan->id,
                'tahap' => $tahap,
                'status' => $keputusan === HasilTahap::ULANG ? 'gagal' : 'lulus',
                'keputusan' => $keputusan,
                'batas_waktu' => ($jadwal->tanggal ?? today())->copy()->addMonthsNoOverflow(config("skripsi.batas_keputusan_bulan.{$keputusan}")),
                'percobaan_ke' => $jadwal->attempt_ke,
                'ditentukan_oleh' => $dosenUtama->id,
                'catatan' => $catatan !== '' ? $catatan : null,
            ]);

            $this->lockAssignments($jadwal);
            $this->markJadwalPenilaianStatus($jadwal, JadwalPendaftaran::PENILAIAN_SELESAI);
            $jadwal->update(['status' => JadwalPendaftaran::STATUS_SCHEDULED]);

            if ($keputusan === HasilTahap::ULANG) {
                $this->mintaDaftarUlang($usulan, $tahap);
            }

            return $hasil->fresh('penentu');
        });
    }

    public function hasConflict(Collection $penilaian, string $tahap): bool
    {
        if ($tahap === 'semhas') {
            return false;
        }

        return collect($penilaian)->pluck('status')->filter()->unique()->count() > 1;
    }

    public function guardCanEditPenilaian(JadwalPendaftaran $jadwal, User $dosen): void
    {
        $jadwal->usulanSkripsi?->assertActive();
        $this->assertDosenAssigned($jadwal->usulanSkripsi, $jadwal->jenis, $dosen);

        if (!in_array($jadwal->status, JadwalPendaftaran::assessableStatuses(), true)) {
            throw ValidationException::withMessages([
                'penilaian' => 'Jadwal penilaian tidak valid untuk diubah.',
            ]);
        }

        $penilaian = PenilaianTahap::query()
            ->where('created_from_jadwal_id', $jadwal->id)
            ->where('dosen_id', $dosen->id)
            ->first();

        if (!$penilaian) {
            throw ValidationException::withMessages([
                'penilaian' => 'Penilaian tahap untuk dosen ini belum tersedia.',
            ]);
        }

        if ($penilaian->isLocked()) {
            abort(403, 'Penilaian sudah dikunci');
        }

        if ($this->resultForJadwal($jadwal)) {
            throw ValidationException::withMessages([
                'penilaian' => 'Penilaian tidak dapat diubah karena percobaan ini sudah difinalisasi.',
            ]);
        }
    }

    public function validationRulesForPenilai(string $tahap): array
    {
        return [
            'status' => $tahap === 'semhas'
                ? ['nullable']
                : ['required', Rule::in(['lulus', 'gagal'])],
            'catatan' => $tahap === 'semhas'
                ? ['required', 'string', 'max:2000']
                : ['nullable', 'string', 'max:2000'],
        ];
    }

    public function validationRulesForFinalisasi(string $tahap): array
    {
        return [
            'keputusan' => ['required', Rule::in(array_keys(self::pilihanKeputusan($tahap)))],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Keputusan yang tersedia (Panduan subbab 2.9.3); Semhas tidak mengenal "ulang".
     *
     * @return array<string, string>
     */
    public static function pilihanKeputusan(string $tahap): array
    {
        return $tahap === 'semhas'
            ? array_diff_key(HasilTahap::KEPUTUSAN, [HasilTahap::ULANG => true])
            : HasilTahap::KEPUTUSAN;
    }

    public function stageLabel(string $tahap): string
    {
        return match ($tahap) {
            'sempro' => 'Sempro',
            'semhas' => 'Semhas',
            'sidang' => 'Sidang',
            'evaluasi_publikasi' => 'Sidang Publikasi',
            default => ucfirst(str_replace('_', ' ', $tahap)),
        };
    }

    /** Hasil ulang berarti mahasiswa mendaftar lagi: semua berkas tahap harus diunggah dan divalidasi ulang. */
    private function mintaDaftarUlang(UsulanSkripsi $usulan, string $tahap): void
    {
        ActiveThesis::stageBerkasQuery($usulan, $tahap)->update([
            'status' => BerkasRequirementService::STATUS_REJECTED,
            'catatan_admin' => "{$this->stageLabel($tahap)} dinyatakan ulang. Unggah kembali berkas untuk pendaftaran berikutnya.",
            'validated_at' => now(),
        ]);
    }

    private function assertValidTahap(string $tahap): void
    {
        if (!in_array($tahap, self::TAHAP_OPTIONS, true)) {
            throw ValidationException::withMessages([
                'tahap' => 'Tahap tidak valid.',
            ]);
        }
    }

    private function assertTeamReady(UsulanSkripsi $usulan, string $tahap): void
    {
        if (in_array($tahap, self::FOUR_EVALUATOR_STAGES, true) && (
            !$usulan->pembimbing_utama_id
            || !$usulan->pembimbing_pendamping_id
            || !$usulan->penguji_1_id
            || !$usulan->penguji_2_id
        )) {
            throw ValidationException::withMessages([
                'tahap' => 'Tim evaluator tahap ini belum lengkap.',
            ]);
        }

        if (!in_array($tahap, self::FOUR_EVALUATOR_STAGES, true) && (!$usulan->penguji_1_id || !$usulan->penguji_2_id)) {
            throw ValidationException::withMessages([
                'tahap' => 'Tim penguji belum lengkap untuk tahap ini.',
            ]);
        }
    }

    private function assertDosenAssigned(UsulanSkripsi $usulan, string $tahap, User $dosen): void
    {
        if (!in_array($dosen->id, $this->assignedDosenIds($usulan, $tahap), true)) {
            throw ValidationException::withMessages([
                'penilaian' => 'Anda tidak terdaftar sebagai evaluator pada tahap ini.',
            ]);
        }
    }

    private function assertPengujiUtama(UsulanSkripsi $usulan, User $dosen): void
    {
        if ((int) $usulan->penguji_1_id !== (int) $dosen->id) {
            throw ValidationException::withMessages([
                'hasil' => 'Hanya penguji utama yang dapat menentukan hasil akhir.',
            ]);
        }
    }

    private function syncJadwalStatusPenilaian(JadwalPendaftaran $jadwal): void
    {
        if ($this->resultForJadwal($jadwal)) {
            if ($jadwal->status !== JadwalPendaftaran::STATUS_SCHEDULED) {
                $jadwal->update(['status' => JadwalPendaftaran::STATUS_SCHEDULED]);
            }

            $this->markJadwalPenilaianStatus($jadwal, JadwalPendaftaran::PENILAIAN_SELESAI);

            return;
        }

        $hasSubmission = PenilaianTahap::query()
            ->where('created_from_jadwal_id', $jadwal->id)
            ->whereNotNull('submitted_at')
            ->exists();

        $this->markJadwalPenilaianStatus(
            $jadwal,
            $hasSubmission ? JadwalPendaftaran::PENILAIAN_SEDANG_DINILAI : JadwalPendaftaran::PENILAIAN_BELUM_DINILAI
        );
    }

    private function markJadwalPenilaianStatus(JadwalPendaftaran $jadwal, string $status): void
    {
        if ($jadwal->status_penilaian === $status) {
            return;
        }

        $jadwal->update(['status_penilaian' => $status]);
    }

    private function lockAssignments(JadwalPendaftaran $jadwal): void
    {
        PenilaianTahap::query()
            ->where('created_from_jadwal_id', $jadwal->id)
            ->update(['is_locked' => true]);
    }

    private function assignmentDefinitions(JadwalPendaftaran $jadwal, UsulanSkripsi $usulan): array
    {
        if (in_array($jadwal->jenis, self::FOUR_EVALUATOR_STAGES, true)) {
            return [
                [
                    'dosen_id' => $usulan->pembimbing_utama_id,
                    'peran' => PenilaianTahap::ROLE_PEMBIMBING_UTAMA,
                ],
                [
                    'dosen_id' => $usulan->pembimbing_pendamping_id,
                    'peran' => PenilaianTahap::ROLE_PEMBIMBING_PENDAMPING,
                ],
                [
                    'dosen_id' => $usulan->penguji_1_id,
                    'peran' => PenilaianTahap::ROLE_PENGUJI_1,
                ],
                [
                    'dosen_id' => $usulan->penguji_2_id,
                    'peran' => PenilaianTahap::ROLE_PENGUJI_2,
                ],
            ];
        }

        return [
            [
                'dosen_id' => $usulan->penguji_1_id,
                'peran' => PenilaianTahap::ROLE_PENGUJI_1,
            ],
            [
                'dosen_id' => $usulan->penguji_2_id,
                'peran' => PenilaianTahap::ROLE_PENGUJI_2,
            ],
        ];
    }

    private function assignedDosenIds(UsulanSkripsi $usulan, string $tahap): array
    {
        return collect($this->assignmentDefinitions(new JadwalPendaftaran(['jenis' => $tahap]), $usulan))
            ->pluck('dosen_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    private function requiredEvaluatorCount(string $tahap): int
    {
        return in_array($tahap, self::FOUR_EVALUATOR_STAGES, true) ? 4 : 2;
    }
}
