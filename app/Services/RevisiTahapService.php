<?php

namespace App\Services;

use App\Models\HasilTahap;
use App\Models\PersetujuanRevisi;
use App\Models\RevisiTahap;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/** Revisi setelah keputusan Minor atau Major (Panduan subbab 2.9.3). */
class RevisiTahapService
{
    public const DISK = 'local';

    /** Mahasiswa boleh mengunggah bila belum ada revisi, atau ada dosen yang mengembalikannya. */
    public function bisaDiunggah(HasilTahap $hasil): bool
    {
        return ! $hasil->usulanSkripsi->isInactive()
            && $hasil->perluRevisi()
            && (! $hasil->revisi || $hasil->revisi->dikembalikan());
    }

    public function unggah(HasilTahap $hasil, UploadedFile $file, ?string $catatan): RevisiTahap
    {
        $path = $file->store("revisi/{$hasil->usulan_skripsi_id}", self::DISK)
            ?: throw new RuntimeException('Gagal menyimpan berkas revisi.');

        try {
            [$revisi, $lama] = DB::transaction(function () use ($hasil, $file, $catatan, $path) {
                $hasil = HasilTahap::query()->whereKey($hasil->id)->lockForUpdate()->firstOrFail();
                abort_unless($this->bisaDiunggah($hasil), 403, 'Revisi tidak dapat diunggah saat ini.');

                $lama = $hasil->revisi?->file_path;
                $revisi = $hasil->revisi()->updateOrCreate([], [
                    'file_path' => $path,
                    'file_name' => $file->getClientOriginalName(),
                    'catatan' => $catatan,
                    'diunggah_at' => now(),
                ]);

                if ($lama) {
                    // Persetujuan yang sudah diberikan tetap berlaku; hanya yang mengembalikan memeriksa lagi.
                    $revisi->persetujuan()->where('status', PersetujuanRevisi::DIKEMBALIKAN)
                        ->update(['status' => PersetujuanRevisi::MENUNGGU]);
                } else {
                    $revisi->persetujuan()->createMany(array_map(
                        fn (string $peran) => ['peran' => $peran],
                        array_keys(PersetujuanRevisi::KOLOM_PERAN),
                    ));
                }

                return [$revisi, $lama];
            });
        } catch (Throwable $exception) {
            Storage::disk(self::DISK)->delete($path);

            throw $exception;
        }

        if ($lama) {
            Storage::disk(self::DISK)->delete($lama);
        }

        return $revisi;
    }

    public function putuskan(RevisiTahap $revisi, User $dosen, string $status, ?string $catatan): void
    {
        DB::transaction(function () use ($revisi, $dosen, $status, $catatan) {
            // Baris revisi dikunci supaya keputusan tidak tertumpuk dengan unggah ulang.
            $revisi = RevisiTahap::query()->whereKey($revisi->id)->lockForUpdate()->firstOrFail();
            $usulan = $revisi->hasilTahap->usulanSkripsi;
            $usulan->assertActive();

            $peran = $this->peranDosen($usulan, $dosen);
            abort_if($peran === null, 403);

            $persetujuan = $revisi->persetujuan()->where('peran', $peran)->firstOrFail();
            abort_unless($persetujuan->status === PersetujuanRevisi::MENUNGGU, 403, 'Revisi ini sudah Anda putuskan.');

            $persetujuan->update([
                'status' => $status,
                'catatan' => $catatan,
                'diputuskan_oleh' => $dosen->id,
                'diputuskan_at' => now(),
            ]);
        });
    }

    public function peranDosen(UsulanSkripsi $usulan, User $dosen): ?string
    {
        foreach (PersetujuanRevisi::KOLOM_PERAN as $peran => $kolom) {
            if ((int) $usulan->{$kolom} === $dosen->id) {
                return $peran;
            }
        }

        return null;
    }
}
