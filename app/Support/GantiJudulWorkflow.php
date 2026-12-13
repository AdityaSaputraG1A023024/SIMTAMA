<?php

namespace App\Support;

use App\Models\GantiJudul;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Support\Facades\DB;

class GantiJudulWorkflow
{
    public static function bisaDiajukan(UsulanSkripsi $usulan): bool
    {
        return ! $usulan->isInactive()
            && $usulan->selesai_at === null
            && $usulan->isApproved()
            && $usulan->hasCompleteTeam()
            && ! $usulan->gantiJudul()->where('status', GantiJudul::MENUNGGU)->exists();
    }

    public static function ajukan(UsulanSkripsi $usulan, string $judulBaru, string $alasan): GantiJudul
    {
        return DB::transaction(function () use ($usulan, $judulBaru, $alasan) {
            $usulan = UsulanSkripsi::query()->whereKey($usulan->id)->lockForUpdate()->firstOrFail();
            abort_unless(self::bisaDiajukan($usulan), 403, 'Ganti judul tidak dapat diajukan saat ini.');

            return $usulan->gantiJudul()->create([
                'judul_lama' => $usulan->judul,
                'judul_baru' => $judulBaru,
                'alasan' => $alasan,
            ]);
        });
    }

    /** Judul berubah setelah kedua pembimbing setuju; satu penolakan menutup permohonan. */
    public static function putuskan(GantiJudul $permohonan, User $dosen, bool $setuju, ?string $catatan): void
    {
        DB::transaction(function () use ($permohonan, $dosen, $setuju, $catatan) {
            $permohonan = GantiJudul::query()->whereKey($permohonan->id)->lockForUpdate()->firstOrFail();
            $usulan = $permohonan->usulanSkripsi;
            $usulan->assertActive();

            $kolom = match ($dosen->id) {
                (int) $usulan->pembimbing_utama_id => 'disetujui_pu_at',
                (int) $usulan->pembimbing_pendamping_id => 'disetujui_pp_at',
                default => abort(403),
            };
            abort_if($permohonan->status !== GantiJudul::MENUNGGU || $permohonan->{$kolom}, 403, 'Permohonan ini sudah diputuskan.');

            if (! $setuju) {
                $permohonan->update(['status' => GantiJudul::DITOLAK, 'ditolak_oleh' => $dosen->id, 'catatan' => $catatan]);

                return;
            }

            $permohonan->update([$kolom => now()]);

            if ($permohonan->disetujui_pu_at && $permohonan->disetujui_pp_at) {
                $permohonan->update(['status' => GantiJudul::DISETUJUI]);
                $usulan->update(['judul' => $permohonan->judul_baru]);
            }
        });
    }
}
