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
}