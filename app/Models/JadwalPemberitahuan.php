<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JadwalPemberitahuan extends Model
{
    use HasFactory;

    protected $table = 'jadwal_pemberitahuan';

    protected $fillable = [
        'user_id',
        'jadwal_pendaftaran_id',
        'jenis',
        'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function jadwal()
    {
        return $this->belongsTo(JadwalPendaftaran::class, 'jadwal_pendaftaran_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
