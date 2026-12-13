<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Persetujuan satu peran atas sebuah revisi. Dosen yang berhak ditentukan dari tim usulan saat ini,
 * sehingga penggantian tim tidak membuat persetujuan menggantung pada dosen lama.
 */
class PersetujuanRevisi extends Model
{
    public const MENUNGGU = 'menunggu';

    public const DISETUJUI = 'disetujui';

    public const DIKEMBALIKAN = 'dikembalikan';

    public const KOLOM_PERAN = [
        PenilaianTahap::ROLE_PEMBIMBING_UTAMA => 'pembimbing_utama_id',
        PenilaianTahap::ROLE_PEMBIMBING_PENDAMPING => 'pembimbing_pendamping_id',
        PenilaianTahap::ROLE_PENGUJI_1 => 'penguji_1_id',
        PenilaianTahap::ROLE_PENGUJI_2 => 'penguji_2_id',
    ];

    protected $table = 'persetujuan_revisi';

    protected $fillable = ['peran', 'status', 'diputuskan_oleh', 'diputuskan_at', 'catatan'];

    protected $casts = ['diputuskan_at' => 'datetime'];

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    public function peranLabel(): string
    {
        return (new PenilaianTahap(['peran' => $this->peran]))->peranLabel();
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            self::DISETUJUI => 'status-approved',
            self::DIKEMBALIKAN => 'status-rejected',
            default => 'status-pending',
        };
    }
}
