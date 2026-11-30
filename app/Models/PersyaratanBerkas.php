<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PersyaratanBerkas extends Model
{
    use HasFactory;

    public const TAHAP_SEMPRO = 'sempro';
    public const TAHAP_SEMHAS = 'semhas';
    public const TAHAP_SIDANG = 'sidang';
    public const TAHAP_EVALUASI_PUBLIKASI = 'evaluasi_publikasi';

    public const TAHAP_OPTIONS = [
        self::TAHAP_SEMPRO,
        self::TAHAP_SEMHAS,
        self::TAHAP_SIDANG,
        self::TAHAP_EVALUASI_PUBLIKASI,
    ];

    protected $table = 'persyaratan_berkas';

    protected $fillable = [
        'tahap',
        'kode',
        'nama',
        'urutan',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'urutan' => 'integer',
    ];

    public function berkasMahasiswa()
    {
        return $this->hasMany(BerkasMahasiswa::class);
    }

    public function scopeTahap($query, string $tahap)
    {
        return $query->where('tahap', $tahap);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getTahapLabelAttribute(): string
    {
        return match ($this->tahap) {
            self::TAHAP_SEMPRO => 'Sempro',
            self::TAHAP_SEMHAS => 'Semhas',
            self::TAHAP_SIDANG => 'Sidang',
            self::TAHAP_EVALUASI_PUBLIKASI => 'Evaluasi Publikasi',
            default => ucfirst(str_replace('_', ' ', $this->tahap)),
        };
    }
}
