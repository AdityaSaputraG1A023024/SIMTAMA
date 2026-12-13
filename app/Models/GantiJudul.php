<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Permohonan ganti judul (Panduan Lampiran 24). Judul lama tersimpan sebagai riwayat. */
class GantiJudul extends Model
{
    public const MENUNGGU = 'menunggu';

    public const DISETUJUI = 'disetujui';

    public const DITOLAK = 'ditolak';

    protected $table = 'ganti_judul';

    protected $fillable = [
        'judul_lama', 'judul_baru', 'alasan', 'status', 'disetujui_pu_at', 'disetujui_pp_at', 'ditolak_oleh', 'catatan',
    ];

    protected $casts = [
        'disetujui_pu_at' => 'datetime',
        'disetujui_pp_at' => 'datetime',
    ];

    public function usulanSkripsi(): BelongsTo
    {
        return $this->belongsTo(UsulanSkripsi::class);
    }

    public function penolak(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditolak_oleh');
    }

    /** Permohonan yang masih menunggu keputusan pembimbing ini. */
    public function scopeMenungguPembimbing(Builder $query, User $dosen): Builder
    {
        return $query->where('status', self::MENUNGGU)->where(function (Builder $query) use ($dosen) {
            foreach (['pembimbing_utama_id' => 'disetujui_pu_at', 'pembimbing_pendamping_id' => 'disetujui_pp_at'] as $peran => $kolom) {
                $query->orWhere(fn (Builder $query) => $query
                    ->whereNull($kolom)
                    ->whereHas('usulanSkripsi', fn ($usulan) => $usulan->where('is_active', true)->where($peran, $dosen->id)));
            }
        });
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            self::DISETUJUI => 'status-approved',
            self::DITOLAK => 'status-rejected',
            default => 'status-pending',
        };
    }
}
