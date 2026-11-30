<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BerkasMahasiswa extends Model
{
    use HasFactory;

    protected $table = 'berkas_mahasiswa';

    protected $fillable = [
        'mahasiswa_id',
        'usulan_skripsi_id',
        'jenis_berkas',
        'nama_berkas',
        'persyaratan_berkas_id',
        'file_path',
        'file_name',
        'file_size',
        'status',
        'catatan_admin',
        'uploaded_at',
        'validated_at',
    ];

    protected $casts = [
        'uploaded_at' => 'datetime',
        'validated_at' => 'datetime',
    ];

    // Relationships
    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function usulanSkripsi()
    {
        return $this->belongsTo(UsulanSkripsi::class);
    }

    public function persyaratanBerkas()
    {
        return $this->belongsTo(PersyaratanBerkas::class);
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->newQuery()
            ->where($field ?? $this->getRouteKeyName(), $value)
            ->whereHas('usulanSkripsi', fn ($query) => $query->where('is_active', true))
            ->firstOrFail();
    }
}
