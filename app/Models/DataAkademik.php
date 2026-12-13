<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Ringkasan transkrip, KHS, dan KRS yang sudah diperiksa admin. */
class DataAkademik extends Model
{
    protected $table = 'data_akademik';

    protected $fillable = [
        'mahasiswa_id',
        'sks_lulus',
        'ipk',
        'ada_nilai_d_e',
        'nilai_metodologi',
        'mk_skripsi_di_krs',
        'mk_peminatan',
        'sks_peminatan',
        'diverifikasi_oleh',
        'diverifikasi_at',
    ];

    protected $casts = [
        'sks_lulus' => 'integer',
        'ipk' => 'decimal:2',
        'ada_nilai_d_e' => 'boolean',
        'mk_skripsi_di_krs' => 'boolean',
        'mk_peminatan' => 'integer',
        'sks_peminatan' => 'integer',
        'diverifikasi_at' => 'datetime',
    ];

    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function verifikator()
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }
}
