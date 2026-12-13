<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JadwalPendaftaran extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_DONE = 'done';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_SCHEDULED = 'scheduled';
    public const PENILAIAN_BELUM_DINILAI = 'belum_dinilai';
    public const PENILAIAN_SEDANG_DINILAI = 'sedang_dinilai';
    public const PENILAIAN_SELESAI = 'selesai';

    protected $table = 'jadwal_pendaftaran';

    protected $fillable = [
        'mahasiswa_id',
        'usulan_skripsi_id',
        'jenis',
        'attempt_ke',
        'status',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'ruang',
        'pembimbing_utama',
        'pembimbing_pendamping',
        'penguji_1',
        'penguji_2',
        'scheduled_at',
        'status_penilaian',
    ];

    protected $casts = [
        'attempt_ke' => 'integer',
        'tanggal' => 'date',
        'jam_mulai' => 'datetime:H:i',
        'jam_selesai' => 'datetime:H:i',
        'scheduled_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(fn (self $jadwal) => $jadwal->attempt_ke ??= 1);
    }

    public static function penilaianStatusOptions(): array
    {
        return [
            self::PENILAIAN_BELUM_DINILAI => 'Belum Dinilai',
            self::PENILAIAN_SEDANG_DINILAI => 'Sedang Dinilai',
            self::PENILAIAN_SELESAI => 'Selesai',
        ];
    }

    public function penilaianStatusLabel(): string
    {
        return self::penilaianStatusOptions()[$this->status_penilaian] ?? ucfirst(str_replace('_', ' ', (string) $this->status_penilaian));
    }

    public function penilaianStatusBadgeClass(): string
    {
        return match ($this->status_penilaian) {
            self::PENILAIAN_BELUM_DINILAI => 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset bg-rose-100 text-rose-700 ring-rose-200',
            self::PENILAIAN_SEDANG_DINILAI => 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset bg-amber-100 text-amber-700 ring-amber-200',
            self::PENILAIAN_SELESAI => 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset bg-emerald-100 text-emerald-700 ring-emerald-200',
            default => 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset bg-slate-100 text-slate-700 ring-slate-200',
        };
    }

    public static function statusOptions(): array
    {
        return [
            self::STATUS_PENDING => 'Pending',
            self::STATUS_DONE => 'Dijadwalkan',
            self::STATUS_CANCELLED => 'Dibatalkan',
            self::STATUS_SCHEDULED => 'Selesai',
        ];
    }

    public static function userVisibleStatuses(): array
    {
        return [
            self::STATUS_DONE,
            self::STATUS_SCHEDULED,
            self::STATUS_CANCELLED,
        ];
    }

    public static function assessableStatuses(): array
    {
        return [
            self::STATUS_DONE,
            self::STATUS_SCHEDULED,
        ];
    }

    public function statusLabel(): string
    {
        return self::statusOptions()[$this->status] ?? ucfirst((string) $this->status);
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_DONE => 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset bg-blue-100 text-blue-700 ring-blue-200',
            self::STATUS_CANCELLED => 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset bg-red-100 text-red-700 ring-red-200',
            self::STATUS_SCHEDULED => 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset bg-green-100 text-green-700 ring-green-200',
            default => 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset bg-slate-100 text-slate-700 ring-slate-200',
        };
    }

    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function usulanSkripsi()
    {
        return $this->belongsTo(UsulanSkripsi::class);
    }

    public function notifications()
    {
        return $this->hasMany(JadwalPemberitahuan::class, 'jadwal_pendaftaran_id');
    }

    public function logs()
    {
        return $this->hasMany(JadwalPendaftaranLog::class, 'jadwal_pendaftaran_id');
    }

    public function penilaianTahap()
    {
        return $this->hasMany(PenilaianTahap::class, 'created_from_jadwal_id');
    }

    public function pelaksanaan()
    {
        return $this->hasOne(PelaksanaanSeminar::class);
    }

    /** Sempro/Semhas yang harinya sudah tiba, sehingga catatan pelaksanaannya bisa diisi. */
    public function bisaDicatatPelaksanaannya(): bool
    {
        return in_array($this->jenis, PelaksanaanSeminar::TAHAP, true)
            && in_array($this->status, self::assessableStatuses(), true)
            && $this->tanggal !== null
            && $this->tanggal->lte(today());
    }

    public function jenisLabel(): string
    {
        return match ($this->jenis) {
            'sempro' => 'Sempro',
            'semhas' => 'Semhas',
            'sidang' => 'Sidang',
            'evaluasi_publikasi' => 'Sidang Publikasi',
            default => ucfirst(str_replace('_', ' ', $this->jenis ?? 'jadwal')),
        };
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->newQuery()
            ->where($field ?? $this->getRouteKeyName(), $value)
            ->whereHas('usulanSkripsi', fn ($query) => $query->where('is_active', true))
            ->firstOrFail();
    }
}
