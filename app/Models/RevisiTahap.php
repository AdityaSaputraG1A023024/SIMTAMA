<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RevisiTahap extends Model
{
    protected $table = 'revisi_tahap';

    protected $fillable = ['hasil_tahap_id', 'file_path', 'file_name', 'catatan', 'diunggah_at'];

    protected $casts = ['diunggah_at' => 'datetime'];

    public function hasilTahap(): BelongsTo
    {
        return $this->belongsTo(HasilTahap::class);
    }

    public function persetujuan(): HasMany
    {
        return $this->hasMany(PersetujuanRevisi::class)->orderBy('id');
    }

    public function selesai(): bool
    {
        return $this->persetujuan->isNotEmpty()
            && $this->persetujuan->every(fn (PersetujuanRevisi $item) => $item->status === PersetujuanRevisi::DISETUJUI);
    }

    public function dikembalikan(): bool
    {
        return $this->persetujuan->contains('status', PersetujuanRevisi::DIKEMBALIKAN);
    }

    /** Revisi dari usulan aktif yang tim dosennya memuat dosen ini; opsional hanya yang menunggu keputusannya. */
    public function scopeUntukDosen(Builder $query, User $dosen, bool $hanyaMenunggu = false): Builder
    {
        return $query->where(function (Builder $query) use ($dosen, $hanyaMenunggu) {
            foreach (PersetujuanRevisi::KOLOM_PERAN as $peran => $kolom) {
                $query->orWhere(fn (Builder $query) => $query
                    ->whereHas('hasilTahap.usulanSkripsi', fn ($usulan) => $usulan->where('is_active', true)->where($kolom, $dosen->id))
                    ->when($hanyaMenunggu, fn ($query) => $query->whereHas('persetujuan', fn ($item) => $item
                        ->where('peran', $peran)
                        ->where('status', PersetujuanRevisi::MENUNGGU))));
            }
        });
    }
}
