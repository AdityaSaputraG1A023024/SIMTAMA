<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JadwalPendaftaran extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_DONE = 'done';
    public const STATUS_RESCHEDULED = 'rescheduled';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_SCHEDULED = 'scheduled';

    protected $table = 'jadwal_pendaftaran';

    protected $fillable = [
        'mahasiswa_id',
        'usulan_skripsi_id',
        'jenis',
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
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jam_mulai' => 'datetime:H:i',
        'jam_selesai' => 'datetime:H:i',
        'scheduled_at' => 'datetime',
    ];

    public static function statusOptions(): array
    {
        return [
            self::STATUS_PENDING => 'Pending',
            self::STATUS_DONE => 'Dijadwalkan',
            self::STATUS_RESCHEDULED => 'Dijadwal Ulang',
            self::STATUS_CANCELLED => 'Dibatalkan',
            self::STATUS_SCHEDULED => 'Selesai',
        ];
    }

    public static function userVisibleStatuses(): array
    {
        return [
            self::STATUS_DONE,
            self::STATUS_RESCHEDULED,
            self::STATUS_CANCELLED,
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
            self::STATUS_RESCHEDULED => 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset bg-amber-100 text-amber-700 ring-amber-200',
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

    public function jenisLabel(): string
    {
        return match ($this->jenis) {
            'sempro' => 'Sempro',
            'semhas' => 'Semhas',
            'sidang' => 'Sidang',
            'evaluasi_publikasi' => 'Evaluasi Publikasi',
            default => ucfirst(str_replace('_', ' ', $this->jenis ?? 'jadwal')),
        };
    }
}
