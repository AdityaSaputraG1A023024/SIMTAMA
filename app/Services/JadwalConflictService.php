<?php

namespace App\Services;

use App\Models\JadwalPendaftaran;
use App\Models\KomprePendaftaran;
use App\Models\UsulanSkripsi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class JadwalConflictService
{
    /** Serialize schedule checks and writes so two concurrent requests cannot reserve the same lecturer slot. */
    public function withSchedulingLock(callable $callback): mixed
    {
        return Cache::lock('jadwal-pendaftaran:scheduling', 60)->block(10, $callback);
    }

    private const DOSEN_FIELDS = [
        'pembimbing_utama_id',
        'pembimbing_pendamping_id',
        'penguji_1_id',
        'penguji_2_id',
    ];

    public function assertNoConflict(
        JadwalPendaftaran $jadwal,
        UsulanSkripsi $usulan,
        string $tanggal,
        string $jamMulai,
        string $jamSelesai,
    ): void {
        $this->assertDosenLuang($this->dosenIds($usulan), $tanggal, $jamMulai, $jamSelesai, jadwal: $jadwal);
    }

    public function assertKompreTidakBentrok(
        KomprePendaftaran $kompre,
        ?int $pengujiId,
        string $tanggal,
        string $jamMulai,
        string $jamSelesai,
    ): void {
        if ($pengujiId) {
            $this->assertDosenLuang([$pengujiId], $tanggal, $jamMulai, $jamSelesai, kompre: $kompre);
        }
    }

    /** @param int[] $dosenIds */
    private function assertDosenLuang(
        array $dosenIds,
        string $tanggal,
        string $jamMulai,
        string $jamSelesai,
        ?JadwalPendaftaran $jadwal = null,
        ?KomprePendaftaran $kompre = null,
    ): void {
        $query = JadwalPendaftaran::query()
            ->with([
                'mahasiswa.user',
                'usulanSkripsi.pembimbingUtama',
                'usulanSkripsi.pembimbingPendamping',
                'usulanSkripsi.penguji1',
                'usulanSkripsi.penguji2',
            ]);

        if ($jadwal?->exists) {
            $query->whereKeyNot($jadwal->id);
        }

        $conflicts = $query
            ->whereDate('tanggal', $tanggal)
            ->where('status', '!=', JadwalPendaftaran::STATUS_CANCELLED)
            ->whereNotNull('jam_mulai')
            ->whereNotNull('jam_selesai')
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->whereHas('usulanSkripsi', function ($query) use ($dosenIds) {
                $query->where(function ($facultyQuery) use ($dosenIds) {
                    foreach (self::DOSEN_FIELDS as $field) {
                        $facultyQuery->orWhereIn($field, $dosenIds);
                    }
                });
            })
            ->orderBy('jam_mulai')
            ->get();

        $kompreConflicts = KomprePendaftaran::query()
            ->with(['mahasiswa.user', 'penguji'])
            ->when($kompre?->exists, fn ($query) => $query->whereKeyNot($kompre->id))
            ->whereIn('penguji_id', $dosenIds)
            ->whereDate('tanggal', $tanggal)
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->orderBy('jam_mulai')
            ->get();

        if ($conflicts->isEmpty() && $kompreConflicts->isEmpty()) {
            return;
        }

        $details = $conflicts->toBase()->map(function (JadwalPendaftaran $conflict) use ($dosenIds) {
            $conflictingLecturers = $this->lecturers($conflict->usulanSkripsi)
                ->filter(fn (array $lecturer) => in_array($lecturer['id'], $dosenIds, true))
                ->pluck('name')
                ->unique()
                ->values();

            return sprintf(
                '%s (%s) pukul %s–%s, dosen: %s',
                $conflict->jenisLabel(),
                $conflict->mahasiswa?->user?->name ?? 'mahasiswa lain',
                $conflict->jam_mulai?->format('H:i') ?? (string) $conflict->jam_mulai,
                $conflict->jam_selesai?->format('H:i') ?? (string) $conflict->jam_selesai,
                $conflictingLecturers->implode(', '),
            );
        })->concat($kompreConflicts->toBase()->map(fn (KomprePendaftaran $conflict) => sprintf(
            'Kompre (%s) pukul %s–%s, dosen: %s',
            $conflict->mahasiswa?->user?->name ?? 'mahasiswa lain',
            $conflict->jam_mulai->format('H:i'),
            $conflict->jam_selesai->format('H:i'),
            $conflict->penguji->name,
        )))->implode('; ');

        throw ValidationException::withMessages([
            'jam_mulai' => "Jadwal bertabrakan dengan jadwal dosen yang sudah ada: {$details}. Silakan pilih tanggal atau jam lain.",
        ]);
    }

    public function assertScheduleTimeIsComplete(string $status, ?string $tanggal, ?string $jamMulai, ?string $jamSelesai): void
    {
        if (!in_array($status, [JadwalPendaftaran::STATUS_DONE, JadwalPendaftaran::STATUS_SCHEDULED], true)) {
            return;
        }

        if (!$tanggal || !$jamMulai || !$jamSelesai) {
            throw ValidationException::withMessages([
                'tanggal' => 'Tanggal, jam mulai, dan jam selesai wajib diisi sebelum jadwal diterbitkan.',
            ]);
        }
    }

    private function dosenIds(UsulanSkripsi $usulan): array
    {
        return collect(self::DOSEN_FIELDS)
            ->map(fn (string $field) => $usulan->{$field})
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function lecturers(?UsulanSkripsi $usulan): Collection
    {
        if (!$usulan) {
            return collect();
        }

        return collect([
            ['id' => (int) $usulan->pembimbing_utama_id, 'name' => $usulan->pembimbingUtama?->name],
            ['id' => (int) $usulan->pembimbing_pendamping_id, 'name' => $usulan->pembimbingPendamping?->name],
            ['id' => (int) $usulan->penguji_1_id, 'name' => $usulan->penguji1?->name],
            ['id' => (int) $usulan->penguji_2_id, 'name' => $usulan->penguji2?->name],
        ])->filter(fn (array $lecturer) => $lecturer['id'] > 0 && filled($lecturer['name']));
    }
}
