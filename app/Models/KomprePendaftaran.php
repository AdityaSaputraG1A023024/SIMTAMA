<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu percobaan Ujian Komprehensif. Terikat ke mahasiswa, bukan usulan, agar kelulusan tetap berlaku. */
class KomprePendaftaran extends Model
{
    public const STATUS_DIAJUKAN = 'diajukan';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_DITERIMA = 'diterima';

    public const STATUS_DIJADWALKAN = 'dijadwalkan';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_OPTIONS = [
        self::STATUS_DIAJUKAN => 'Menunggu pemeriksaan',
        self::STATUS_DITOLAK => 'Perlu diperbaiki',
        self::STATUS_DITERIMA => 'Menunggu jadwal',
        self::STATUS_DIJADWALKAN => 'Dijadwalkan',
        self::STATUS_SELESAI => 'Selesai',
    ];

    public const CAKUPAN_KEDUANYA = 'keduanya';

    public const CAKUPAN_KLASTER_1 = 'klaster_1';

    public const CAKUPAN_KLASTER_2 = 'klaster_2';

    public const CAKUPAN_OPTIONS = [
        self::CAKUPAN_KEDUANYA => 'Kedua klaster',
        self::CAKUPAN_KLASTER_1 => 'Klaster 1 (tertulis)',
        self::CAKUPAN_KLASTER_2 => 'Klaster 2 (lisan)',
    ];

    public const HASIL_LULUS = 'lulus';

    public const HASIL_BELUM_LULUS = 'belum_lulus';

    protected $table = 'kompre_pendaftaran';

    protected $fillable = [
        'mahasiswa_id',
        'percobaan',
        'cakupan',
        'judul',
        'kbk_id',
        'file_formulir',
        'file_transkrip',
        'status',
        'catatan_admin',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'ruang',
        'penguji_id',
        'nilai_klaster_1',
        'nilai_klaster_2',
        'catatan_penguji',
        'nilai_akhir',
        'hasil',
        'ulang_cakupan',
    ];

    protected $casts = [
        'percobaan' => 'integer',
        'tanggal' => 'date',
        'jam_mulai' => 'datetime:H:i',
        'jam_selesai' => 'datetime:H:i',
        'nilai_klaster_1' => 'decimal:2',
        'nilai_klaster_2' => 'decimal:2',
        'nilai_akhir' => 'decimal:3',
    ];

    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function kbk()
    {
        return $this->belongsTo(KBK::class);
    }

    public function penguji()
    {
        return $this->belongsTo(User::class, 'penguji_id');
    }

    public function mengujiKlaster(int $klaster): bool
    {
        return in_array($this->cakupan, [self::CAKUPAN_KEDUANYA, "klaster_{$klaster}"], true);
    }

    public function isLulus(): bool
    {
        return $this->hasil === self::HASIL_LULUS;
    }

    public function statusLabel(): string
    {
        return match ($this->hasil) {
            self::HASIL_LULUS => 'Lulus',
            self::HASIL_BELUM_LULUS => 'Belum lulus',
            default => self::STATUS_OPTIONS[$this->status] ?? $this->status,
        };
    }

    public function statusClass(): string
    {
        return match (true) {
            $this->isLulus() => 'status-approved',
            $this->hasil === self::HASIL_BELUM_LULUS, $this->status === self::STATUS_DITOLAK => 'status-rejected',
            $this->status === self::STATUS_DIJADWALKAN => 'status-info',
            default => 'status-pending',
        };
    }

    public function cakupanLabel(): string
    {
        return self::CAKUPAN_OPTIONS[$this->cakupan] ?? $this->cakupan;
    }

    public function jadwalLabel(): string
    {
        return $this->tanggal
            ? $this->tanggal->locale('id')->translatedFormat('l, d F Y')." pukul {$this->jam_mulai->format('H:i')}–{$this->jam_selesai->format('H:i')}, {$this->ruang}"
            : '-';
    }
}
