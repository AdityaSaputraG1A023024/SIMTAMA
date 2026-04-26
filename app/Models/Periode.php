<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Periode extends Model
{
    use HasFactory;

    protected $table = 'periode';

    protected $fillable = [
        'jenis',
        'is_open',
        'tanggal_mulai',
        'tanggal_selesai',
        'kuota',
        'catatan',
    ];

    protected $casts = [
        'is_open' => 'boolean',
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'kuota' => 'integer',
    ];

    /**
     * Check if periode is currently open and within date range
     */
    public function isCurrentlyOpen()
    {
        if (!$this->is_open) {
            return false;
        }
        
        if (!$this->tanggal_mulai || !$this->tanggal_selesai) {
            return false;
        }
        
        return Carbon::today()->between($this->tanggal_mulai, $this->tanggal_selesai);
    }

    /**
     * Get human-readable label for jenis
     */
    public function getJenisLabelAttribute()
    {
        return match($this->jenis) {
            'pengajuan_usulan' => 'Pengajuan Usulan',
            'pendaftaran_sempro' => 'Pendaftaran Sempro',
            'pendaftaran_semhas' => 'Pendaftaran Semhas (Reguler)',
            'pendaftaran_sidang' => 'Pendaftaran Sidang (Reguler)',
            'evaluasi_publikasi' => 'Evaluasi Publikasi',
            default => ucfirst(str_replace('_', ' ', $this->jenis)),
        };
    }

    /**
     * Get periode info for mahasiswa (considering jalur)
     */
    public function isAvailableForJalur($jalur)
    {
        // Semhas dan Sidang hanya untuk Reguler
        if (in_array($this->jenis, ['pendaftaran_semhas', 'pendaftaran_sidang'])) {
            return $jalur === 'reguler';
        }
        
        // Evaluasi Publikasi hanya untuk Publikasi
        if ($this->jenis === 'evaluasi_publikasi') {
            return $jalur === 'publikasi';
        }
        
        // Pengajuan Usulan dan Sempro untuk semua jalur
        return true;
    }

    /**
     * Find periode by jenis
     */
    public static function byJenis($jenis)
    {
        return self::where('jenis', $jenis)->first();
    }

    /**
     * Scope: Only open periods
     */
    public function scopeOpen($query)
    {
        return $query->where('is_open', true);
    }

    /**
     * Scope: Currently active (open + within date range)
     */
    public function scopeActive($query)
    {
        return $query->where('is_open', true)
            ->whereDate('tanggal_mulai', '<=', Carbon::today())
            ->whereDate('tanggal_selesai', '>=', Carbon::today());
    }
}