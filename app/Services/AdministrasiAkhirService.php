<?php

namespace App\Services;

use App\Models\BerkasAkhir;
use App\Models\UsulanSkripsi;
use App\Support\ActiveThesis;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class AdministrasiAkhirService
{
    public const DISK = 'local';

    /** Alasan administrasi akhir belum dapat dimulai, atau null bila sudah. */
    public function alasanTerkunci(UsulanSkripsi $usulan): ?string
    {
        $tahap = PrasyaratTahapService::urutanTahap($usulan->jalur);
        $hasil = ActiveThesis::latestStageResult($usulan, end($tahap));

        return match (true) {
            $hasil?->status !== 'lulus' => 'Administrasi akhir dibuka setelah Anda lulus sidang.',
            ! $hasil->revisiTuntas() => 'Revisi sidang belum disetujui semua pembimbing dan penguji.',
            default => null,
        };
    }

    public function bisaDiunggah(UsulanSkripsi $usulan, string $jenis): bool
    {
        return $usulan->selesai_at === null
            && array_key_exists($jenis, BerkasAkhir::daftar($usulan->jalur))
            && $this->alasanTerkunci($usulan) === null
            && $usulan->berkasAkhir()->where('jenis', $jenis)->value('status') !== BerkasAkhir::DISETUJUI;
    }

    public function unggah(UsulanSkripsi $usulan, string $jenis, UploadedFile $file): void
    {
        $path = $file->store("berkas-akhir/{$usulan->id}", self::DISK)
            ?: throw new RuntimeException('Gagal menyimpan berkas.');

        try {
            $lama = DB::transaction(function () use ($usulan, $jenis, $file, $path) {
                $usulan = UsulanSkripsi::query()->whereKey($usulan->id)->lockForUpdate()->firstOrFail();
                abort_unless($this->bisaDiunggah($usulan, $jenis), 403, 'Berkas ini tidak dapat diunggah saat ini.');

                $lama = $usulan->berkasAkhir()->where('jenis', $jenis)->value('file_path');
                $usulan->berkasAkhir()->updateOrCreate(['jenis' => $jenis], [
                    'file_path' => $path,
                    'file_name' => $file->getClientOriginalName(),
                    'status' => BerkasAkhir::MENUNGGU,
                    'catatan' => null,
                ]);

                return $lama;
            });
        } catch (Throwable $exception) {
            Storage::disk(self::DISK)->delete($path);

            throw $exception;
        }

        if ($lama) {
            Storage::disk(self::DISK)->delete($lama);
        }
    }

    public function periksa(BerkasAkhir $berkas, string $status, ?string $catatan): void
    {
        DB::transaction(function () use ($berkas, $status, $catatan) {
            $usulan = UsulanSkripsi::query()->whereKey($berkas->usulan_skripsi_id)->lockForUpdate()->firstOrFail();
            $usulan->assertActive();
            abort_if($usulan->selesai_at !== null, 403, 'Skripsi ini sudah dinyatakan selesai.');

            $berkas->refresh()->update(['status' => $status, 'catatan' => $catatan]);
        });
    }

    /** @return list<string> Alasan skripsi belum dapat dinyatakan selesai. */
    public function kekurangan(UsulanSkripsi $usulan): array
    {
        if ($this->alasanTerkunci($usulan) !== null) {
            return ['Mahasiswa belum lulus sidang atau revisinya belum tuntas.'];
        }

        $berkas = $usulan->berkasAkhir()->get()->keyBy('jenis');

        return collect(BerkasAkhir::daftar($usulan->jalur))
            ->map(fn (array $item, string $jenis) => match (true) {
                ! $berkas->has($jenis) => $item['wajib'] ? "{$item['label']} belum diunggah." : null,
                $berkas[$jenis]->status !== BerkasAkhir::DISETUJUI => "{$item['label']} belum disetujui.",
                default => null,
            })
            ->filter()
            ->values()
            ->all();
    }

    public function selesaikan(UsulanSkripsi $usulan): void
    {
        DB::transaction(function () use ($usulan) {
            $usulan = UsulanSkripsi::query()->whereKey($usulan->id)->lockForUpdate()->firstOrFail();
            $usulan->assertActive();
            abort_if($usulan->selesai_at !== null, 403, 'Skripsi ini sudah dinyatakan selesai.');
            $kekurangan = $this->kekurangan($usulan);
            abort_if($kekurangan !== [], 403, implode(' ', $kekurangan));

            $usulan->update(['selesai_at' => now()]);
        });
    }
}
