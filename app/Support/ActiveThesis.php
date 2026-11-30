<?php

namespace App\Support;

use App\Models\BerkasMahasiswa;
use App\Models\HasilTahap;
use App\Models\JadwalPendaftaran;
use App\Models\Mahasiswa;
use App\Models\UsulanSkripsi;
use Illuminate\Database\Eloquent\Collection;

class ActiveThesis
{
    public static function activeUsulanQuery(Mahasiswa $mahasiswa)
    {
        return $mahasiswa->usulanSkripsi()
            ->active()
            ->latest('submitted_at')
            ->latest('id');
    }

    public static function activeUsulan(Mahasiswa $mahasiswa, array $with = []): ?UsulanSkripsi
    {
        return self::activeUsulanQuery($mahasiswa)->with($with)->first();
    }

    public static function approvedActiveUsulanQuery(Mahasiswa $mahasiswa)
    {
        return $mahasiswa->usulanSkripsi()
            ->active()
            ->where('status', 'approved')
            ->latest('approved_at')
            ->latest('id');
    }

    public static function approvedActiveUsulanWithTeam(Mahasiswa $mahasiswa, array $with = []): ?UsulanSkripsi
    {
        return self::approvedActiveUsulanQuery($mahasiswa)
            ->whereNotNull('pembimbing_utama_id')
            ->whereNotNull('pembimbing_pendamping_id')
            ->whereNotNull('penguji_1_id')
            ->whereNotNull('penguji_2_id')
            ->with($with)
            ->first();
    }

    public static function guardActive(?UsulanSkripsi $usulan): UsulanSkripsi
    {
        abort_unless($usulan, 404);
        $usulan->assertActive();

        return $usulan;
    }

    public static function stageBerkasQuery(UsulanSkripsi $usulan, string $jenis)
    {
        self::guardActive($usulan);

        return BerkasMahasiswa::query()
            ->where('usulan_skripsi_id', $usulan->id)
            ->where('jenis_berkas', $jenis);
    }

    public static function stageBerkasKeyed(UsulanSkripsi $usulan, string $jenis): Collection
    {
        return self::stageBerkasQuery($usulan, $jenis)->get()->keyBy('nama_berkas');
    }

    public static function stageBerkasStatus(UsulanSkripsi $usulan, string $jenis): string
    {
        $berkas = self::stageBerkasQuery($usulan, $jenis)->get();

        if ($berkas->isEmpty()) {
            return 'none';
        }

        if ($berkas->contains(fn (BerkasMahasiswa $item) => $item->status === 'rejected')) {
            return 'rejected';
        }

        if ($berkas->contains(fn (BerkasMahasiswa $item) => $item->status === 'pending')) {
            return 'pending';
        }

        return 'approved';
    }

    public static function hasFinalizedStage(UsulanSkripsi $usulan, string $tahap): bool
    {
        self::guardActive($usulan);

        return HasilTahap::query()
            ->where('usulan_skripsi_id', $usulan->id)
            ->where('tahap', $tahap)
            ->exists();
    }

    public static function activeJadwalQuery(Mahasiswa $mahasiswa)
    {
        $activeUsulan = self::activeUsulan($mahasiswa);

        return JadwalPendaftaran::query()
            ->when(
                $activeUsulan,
                fn ($query) => $query->where('usulan_skripsi_id', $activeUsulan->id),
                fn ($query) => $query->whereRaw('1 = 0')
            );
    }

    public static function latestStageJadwal(UsulanSkripsi $usulan, string $jenis): ?JadwalPendaftaran
    {
        self::guardActive($usulan);

        return JadwalPendaftaran::query()
            ->where('usulan_skripsi_id', $usulan->id)
            ->where('jenis', $jenis)
            ->latest('tanggal')
            ->latest('id')
            ->first();
    }
}
