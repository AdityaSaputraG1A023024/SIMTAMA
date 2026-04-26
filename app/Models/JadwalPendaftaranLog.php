<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JadwalPendaftaranLog extends Model
{
    use HasFactory;

    protected $table = 'jadwal_pendaftaran_log';

    protected $fillable = [
        'jadwal_pendaftaran_id',
        'changed_by',
        'old_status',
        'new_status',
        'old_tanggal',
        'old_jam_mulai',
        'old_jam_selesai',
        'old_ruang',
        'new_tanggal',
        'new_jam_mulai',
        'new_jam_selesai',
        'new_ruang',
    ];

    protected $casts = [
        'old_tanggal' => 'date',
        'old_jam_mulai' => 'datetime:H:i',
        'old_jam_selesai' => 'datetime:H:i',
        'new_tanggal' => 'date',
        'new_jam_mulai' => 'datetime:H:i',
        'new_jam_selesai' => 'datetime:H:i',
    ];

    public function jadwal()
    {
        return $this->belongsTo(JadwalPendaftaran::class, 'jadwal_pendaftaran_id');
    }
}
