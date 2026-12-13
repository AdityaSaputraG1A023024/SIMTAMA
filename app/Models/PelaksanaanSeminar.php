<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Catatan audiens, kehadiran dosen, dan foto Sempro/Semhas (Panduan subbab 2.6.2 dan 2.6.3). */
class PelaksanaanSeminar extends Model
{
    public const DISK = 'local';

    public const TAHAP = ['sempro', 'semhas'];

    protected $table = 'pelaksanaan_seminar';

    protected $fillable = [
        'audiens_belum_keduanya', 'audiens_belum_semhas', 'audiens_lainnya',
        'dosen_luring', 'foto_depan', 'foto_belakang', 'catatan', 'dicatat_oleh',
    ];

    protected $casts = [
        'audiens_belum_keduanya' => 'integer',
        'audiens_belum_semhas' => 'integer',
        'audiens_lainnya' => 'integer',
        'dosen_luring' => 'array',
    ];

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPendaftaran::class, 'jadwal_pendaftaran_id');
    }

    public function totalAudiens(): int
    {
        return $this->audiens_belum_keduanya + $this->audiens_belum_semhas + $this->audiens_lainnya;
    }

    /**
     * Ketentuan yang belum terpenuhi. Hanya penanda, tidak menghalangi penilaian.
     *
     * @return list<string>
     */
    public function kekurangan(): array
    {
        $aturan = config('skripsi.seminar');
        $kekurangan = [];

        if ($this->totalAudiens() < $aturan['audiens_minimal']) {
            $kekurangan[] = "Audiens {$this->totalAudiens()} orang, minimal {$aturan['audiens_minimal']}.";
        }

        // Audiens yang belum Sempro otomatis belum Semhas, jadi kelebihannya boleh mengisi syarat Semhas.
        $belumSemhas = $this->audiens_belum_semhas + max(0, $this->audiens_belum_keduanya - $aturan['belum_sempro']);
        $ketentuan1 = $this->audiens_belum_keduanya >= $aturan['belum_sempro'] && $belumSemhas >= $aturan['belum_semhas'];

        if (! $ketentuan1) {
            $kekurangan[] = "Komposisi audiens belum memenuhi minimal {$aturan['belum_sempro']} orang belum Sempro dan {$aturan['belum_semhas']} orang belum Semhas.";
        }

        $luring = count($this->dosen_luring);
        if ($luring < $aturan['dosen_luring_minimal']) {
            $kekurangan[] = "Dosen hadir luring {$luring} dari 4, minimal {$aturan['dosen_luring_minimal']}.";
        }

        foreach (['foto_depan' => 'depan', 'foto_belakang' => 'belakang'] as $kolom => $label) {
            if (! $this->{$kolom}) {
                $kekurangan[] = "Foto dari bagian {$label} ruangan belum ada.";
            }
        }

        return $kekurangan;
    }
}
