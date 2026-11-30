<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HasilTahap extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $table = 'hasil_tahap';

    protected $fillable = [
        'usulan_skripsi_id',
        'tahap',
        'status',
        'percobaan_ke',
        'ditentukan_oleh',
        'catatan',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function usulanSkripsi()
    {
        return $this->belongsTo(UsulanSkripsi::class);
    }

    public function penentu()
    {
        return $this->belongsTo(User::class, 'ditentukan_oleh');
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
            'evaluasi_publikasi' => 'Evaluasi Publikasi',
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
