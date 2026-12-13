<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Periode extends Model
{
    use HasFactory;

    protected $table = 'periode';

    protected $fillable = [
        'jenis',
        'is_open',
        'otomatis',
        'tanggal_mulai',
        'tanggal_selesai',
        'kuota',
        'catatan',
    ];

    protected $casts = [
        'is_open' => 'boolean',
        'otomatis' => 'boolean',
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'kuota' => 'integer',
    ];

    /** Jenis yang menurut panduan dibuka pada hari kerja pertama tiap bulan. */
    public const JENIS_OTOMATIS = ['pendaftaran_sempro', 'pendaftaran_semhas', 'pendaftaran_sidang', 'evaluasi_publikasi'];

    public function isCurrentlyOpen(): bool
    {
        $rentang = $this->rentang();

        return $this->is_open && $rentang !== null && today()->between($rentang[0], $rentang[1]);
    }

    public function bisaOtomatis(): bool
    {
        return in_array($this->jenis, self::JENIS_OTOMATIS, true);
    }

    /**
     * Rentang tanggal yang berlaku. Untuk periode otomatis: bulan ini, atau bulan depan bila sudah lewat.
     *
     * @return array{0: Carbon, 1: Carbon}|null
     */
    public function rentang(): ?array
    {
        if (!$this->otomatis) {
            return $this->tanggal_mulai && $this->tanggal_selesai ? [$this->tanggal_mulai, $this->tanggal_selesai] : null;
        }

        $bulanIni = self::hariKerjaPertama(today());

        return today()->lte($bulanIni[1]) ? $bulanIni : self::hariKerjaPertama(today()->startOfMonth()->addMonth());
    }

    public function rentangLabel(): string
    {
        $rentang = $this->rentang();

        return $rentang === null
            ? 'Belum diatur'
            : implode(' - ', array_map(fn (Carbon $tanggal) => $tanggal->locale('id')->translatedFormat('d M Y'), $rentang));
    }

    /**
     * Hari kerja (Senin-Jumat) pertama sampai ke-N pada bulan tersebut. Libur nasional tidak diperhitungkan.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function hariKerjaPertama(Carbon $bulan): array
    {
        $mulai = $bulan->copy()->startOfMonth();

        while ($mulai->isWeekend()) {
            $mulai->addDay();
        }

        return [$mulai, $mulai->copy()->addWeekdays(config('skripsi.hari_kerja_pendaftaran') - 1)];
    }

    /**
     * Get human-readable label for jenis
     */
    public function getJenisLabelAttribute()
    {
        return match($this->jenis) {
            'pengajuan_usulan' => 'Pengajuan Usulan',
            'pendaftaran_kompre' => 'Pendaftaran Ujian Komprehensif',
            'pendaftaran_sempro' => 'Pendaftaran Sempro',
            'pendaftaran_semhas' => 'Pendaftaran Semhas (Reguler)',
            'pendaftaran_sidang' => 'Pendaftaran Sidang (Reguler)',
            'evaluasi_publikasi' => 'Sidang Publikasi',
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
        
        // Sidang Publikasi hanya untuk Publikasi
        if ($this->jenis === 'evaluasi_publikasi') {
            return $jalur === 'publikasi';
        }
        
        // Pengajuan Usulan, Kompre, dan Sempro untuk semua jalur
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
}
