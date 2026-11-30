<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PenilaianTahap extends Model
{
    use HasFactory;

    public const TAHAP_OPTIONS = ['sempro', 'semhas', 'sidang', 'evaluasi_publikasi'];
    public const ROLE_PEMBIMBING_UTAMA = 'pembimbing_utama';
    public const ROLE_PEMBIMBING_PENDAMPING = 'pembimbing_pendamping';
    public const ROLE_PENGUJI_1 = 'penguji_1';
    public const ROLE_PENGUJI_2 = 'penguji_2';

    protected $table = 'penilaian_tahap';

    protected $fillable = [
        'usulan_skripsi_id',
        'created_from_jadwal_id',
        'tahap',
        'dosen_id',
        'peran',
        'status',
        'catatan',
        'submitted_at',
        'is_locked',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'is_locked' => 'boolean',
    ];

    public function usulanSkripsi()
    {
        return $this->belongsTo(UsulanSkripsi::class);
    }

    public function dosen()
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }

    public function jadwal()
    {
        return $this->belongsTo(JadwalPendaftaran::class, 'created_from_jadwal_id');
    }

    public function scopeTahap($query, string $tahap)
    {
        return $query->where('tahap', $tahap);
    }

    public static function roleOptions(): array
    {
        return [
            self::ROLE_PEMBIMBING_UTAMA => 'Pembimbing Utama',
            self::ROLE_PEMBIMBING_PENDAMPING => 'Pembimbing Pendamping',
            self::ROLE_PENGUJI_1 => 'Penguji 1',
            self::ROLE_PENGUJI_2 => 'Penguji 2',
        ];
    }

    public static function roleOrder(): array
    {
        return [
            self::ROLE_PEMBIMBING_UTAMA => 1,
            self::ROLE_PEMBIMBING_PENDAMPING => 2,
            self::ROLE_PENGUJI_2 => 3,
            self::ROLE_PENGUJI_1 => 4,
        ];
    }

    public function isFinalDecisionMaker(): bool
    {
        return $this->peran === self::ROLE_PENGUJI_1;
    }

    public function isSubmitted(): bool
    {
        return filled($this->submitted_at);
    }

    public function isLocked(): bool
    {
        return (bool) $this->is_locked;
    }

    public function peranLabel(): string
    {
        return self::roleOptions()[$this->peran] ?? ucfirst(str_replace('_', ' ', (string) $this->peran));
    }

    public function tahapLabel(): string
    {
        return match ($this->tahap) {
            'sempro' => 'Sempro',
            'semhas' => 'Semhas',
            'sidang' => 'Sidang',
            'evaluasi_publikasi' => 'Evaluasi Publikasi',
            default => ucfirst(str_replace('_', ' ', (string) $this->tahap)),
        };
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->newQuery()
            ->where($field ?? $this->getRouteKeyName(), $value)
            ->whereHas('usulanSkripsi', fn ($query) => $query->where('is_active', true))
            ->firstOrFail();
    }
}
