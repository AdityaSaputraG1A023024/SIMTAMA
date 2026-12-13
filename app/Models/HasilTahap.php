<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class HasilTahap extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $table = 'hasil_tahap';

    public const ULANG = 'ulang';

    public const KEPUTUSAN = [
        'minor' => 'Revisi Minor',
        'major' => 'Revisi Major',
        self::ULANG => 'Ulang',
    ];

    protected $fillable = [
        'usulan_skripsi_id',
        'tahap',
        'status',
        'keputusan',
        'batas_waktu',
        'percobaan_ke',
        'ditentukan_oleh',
        'catatan',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'batas_waktu' => 'date',
        'percobaan_ke' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(fn (self $hasil) => $hasil->percobaan_ke ??= 1);
    }

    public function usulanSkripsi()
    {
        return $this->belongsTo(UsulanSkripsi::class);
    }

    public function penentu()
    {
        return $this->belongsTo(User::class, 'ditentukan_oleh');
    }

    public function revisi(): HasOne
    {
        return $this->hasOne(RevisiTahap::class);
    }

    /** Jadwal percobaan yang menghasilkan keputusan ini. */
    public function jadwal(): ?JadwalPendaftaran
    {
        return JadwalPendaftaran::query()
            ->with('penilaianTahap.dosen')
            ->where('usulan_skripsi_id', $this->usulan_skripsi_id)
            ->where('jenis', $this->tahap)
            ->where('attempt_ke', $this->percobaan_ke)
            ->first();
    }

    public function perluRevisi(): bool
    {
        return in_array($this->keputusan, ['minor', 'major'], true);
    }

    /** Hasil lama tanpa keputusan tidak memerlukan revisi. */
    public function revisiTuntas(): bool
    {
        return !$this->perluRevisi() || (bool) $this->revisi?->selesai();
    }

    public function keputusanLabel(): string
    {
        return self::KEPUTUSAN[$this->keputusan] ?? ucfirst((string) $this->status);
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function scopeTahap($query, string $tahap)
    {
        return $query->where('tahap', $tahap);
    }

    public function tahapLabel(): string
    {
        return match ($this->tahap) {
            'sempro' => 'Sempro',
            'semhas' => 'Semhas',
            'sidang' => 'Sidang',
            'evaluasi_publikasi' => 'Sidang Publikasi',
            default => ucfirst(str_replace('_', ' ', (string) $this->tahap)),
        };
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->newQuery()
            ->where($field ?? $this->getRouteKeyName(), $value)
            ->firstOrFail();
    }
}
