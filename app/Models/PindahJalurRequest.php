<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PindahJalurRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'mahasiswa_id',
        'usulan_lama_id',
        'jalur_lama',
        'jalur_baru',
        'alasan',
        'status',
        'disetujui_oleh',
    ];

    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function usulanLama()
    {
        return $this->belongsTo(UsulanSkripsi::class, 'usulan_lama_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Pending',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            default => ucfirst((string) $this->status),
        };
    }
}
