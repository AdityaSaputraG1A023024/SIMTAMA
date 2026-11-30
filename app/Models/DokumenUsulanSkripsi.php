<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DokumenUsulanSkripsi extends Model
{
    use HasFactory;

    protected $table = 'dokumen_usulan_skripsi';

    protected $fillable = [
        'usulan_skripsi_id',
        'jenis_berkas',
        'file_path',
        'file_name',
        'file_size',
    ];

    public function usulanSkripsi()
    {
        return $this->belongsTo(UsulanSkripsi::class);
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->newQuery()
            ->where($field ?? $this->getRouteKeyName(), $value)
            ->whereHas('usulanSkripsi', fn ($query) => $query->where('is_active', true))
            ->firstOrFail();
    }
}
