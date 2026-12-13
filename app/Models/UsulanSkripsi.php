<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UsulanSkripsi extends Model
{
    use HasFactory;

    protected $table = 'usulan_skripsi';

    protected $fillable = [
        'mahasiswa_id',
        'judul',
        'deskripsi',
        'kbk_id',
        'jalur',
        'file_proposal',
        'status',
        'is_active',
        'attempt_ke',
        'catatan_koordinator',
        'restart_reason_code',
        'restart_ready_at',
        'restart_started_at',
        'alasan_penolakan',
        'pembimbing_utama_id',
        'pembimbing_pendamping_id',
        'penguji_1_id',
        'penguji_2_id',
        'submitted_at',
        'approved_at',
        'selesai_at',
        'team_assigned_at',
        'team_updated_at',
        'rejected_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'selesai_at' => 'datetime',
        'team_assigned_at' => 'datetime',
        'team_updated_at' => 'datetime',
        'rejected_at' => 'datetime',
        'restart_ready_at' => 'datetime',
        'restart_started_at' => 'datetime',
        'is_active' => 'boolean',
        'attempt_ke' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (UsulanSkripsi $usulan) {
            if ($usulan->is_active !== null) {
                $usulan->attempt_ke ??= self::query()
                    ->withoutArchived()
                    ->withoutGlobalScopes()
                    ->where('mahasiswa_id', $usulan->mahasiswa_id)
                    ->max('attempt_ke') + 1;

                return;
            }

            $usulan->is_active = in_array($usulan->status, ['draft', 'submitted', 'under_review', 'approved'], true);
            $usulan->attempt_ke ??= self::query()
                ->withoutArchived()
                ->withoutGlobalScopes()
                ->where('mahasiswa_id', $usulan->mahasiswa_id)
                ->max('attempt_ke') + 1;
        });
    }

    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function kbk()
    {
        return $this->belongsTo(KBK::class);
    }

    public function pembimbingUtama()
    {
        return $this->belongsTo(User::class, 'pembimbing_utama_id');
    }

    public function pembimbingPendamping()
    {
        return $this->belongsTo(User::class, 'pembimbing_pendamping_id');
    }

    public function penguji1()
    {
        return $this->belongsTo(User::class, 'penguji_1_id');
    }

    public function penguji2()
    {
        return $this->belongsTo(User::class, 'penguji_2_id');
    }

    public function bimbingan()
    {
        return $this->hasMany(Bimbingan::class);
    }

    public function documents()
    {
        return $this->hasMany(DokumenUsulanSkripsi::class);
    }

    public function reviews()
    {
        return $this->hasMany(ReviewUsulanSkripsi::class);
    }

    public function pindahJalurRequests()
    {
        return $this->hasMany(PindahJalurRequest::class, 'usulan_lama_id');
    }

    public function resetRequests()
    {
        return $this->hasMany(ResetUsulanRequest::class, 'usulan_lama_id');
    }

    public function activeReview()
    {
        return $this->hasOne(ReviewUsulanSkripsi::class)
            ->where('status_review', 'assigned')
            ->latestOfMany('assigned_at');
    }

    public function latestReview()
    {
        return $this->hasOne(ReviewUsulanSkripsi::class)->latestOfMany('assigned_at');
    }

    public function berkas()
    {
        return $this->hasMany(BerkasMahasiswa::class);
    }

    public function penilaianTahap()
    {
        return $this->hasMany(PenilaianTahap::class);
    }

    public function jadwalPendaftaran()
    {
        return $this->hasMany(JadwalPendaftaran::class);
    }

    public function hasilTahap()
    {
        return $this->hasMany(HasilTahap::class);
    }

    public function scopeActive($query)
    {
        return $query->where($this->getTable().'.is_active', true);
    }

    public function scopeWithoutArchived($query)
    {
        return $query->where($this->getTable().'.is_active', true);
    }

    public function isDraft()
    {
        return $this->status === 'draft';
    }

    public function isRestartDraft(): bool
    {
        if (!$this->isDraft()) {
            return false;
        }

        return in_array($this->judul, ['Draft Pindah Jalur', 'Draft Usulan Baru'], true)
            && in_array($this->deskripsi, [
                'Draft usulan baru setelah pindah jalur.',
                'Draft usulan baru setelah mahasiswa memulai ulang dari awal.',
            ], true);
    }

    public function isSubmitted()
    {
        return $this->status === 'submitted';
    }

    public function isUnderReview()
    {
        return $this->status === 'under_review';
    }

    public function isApproved()
    {
        return $this->status === 'approved';
    }

    public function isRejected()
    {
        return $this->status === 'rejected';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isInactive(): bool
    {
        return !$this->is_active;
    }

    public function berkasAkhir()
    {
        return $this->hasMany(BerkasAkhir::class);
    }

    public function gantiJudul()
    {
        return $this->hasMany(GantiJudul::class)->latest('id');
    }

    public function assertActive(): void
    {
        if ($this->isInactive()) {
            abort(403, 'Data usulan yang sudah diarsipkan tidak dapat diakses atau diubah.');
        }
    }

    public function requiresManualRestart(): bool
    {
        return $this->isCancelled()
            && filled($this->restart_reason_code)
            && filled($this->restart_ready_at)
            && blank($this->restart_started_at);
    }

    public function restartReasonMessage(): ?string
    {
        return match ($this->restart_reason_code) {
            'pindah_jalur_disetujui' => 'Perubahan jalur sudah disetujui. Anda perlu memulai ulang usulan dari awal pada jalur baru.',
            'sempro_gagal' => 'Sempro dinyatakan gagal. Anda perlu memulai ulang usulan dari awal.',
            'sidang_gagal_dua_kali' => 'Sidang dinyatakan gagal dua kali. Anda perlu memulai ulang usulan dari awal.',
            'evaluasi_publikasi_gagal_dua_kali' => 'Sidang publikasi dinyatakan gagal dua kali. Anda perlu memulai ulang usulan dari awal.',
            default => null,
        };
    }

    public function hasAnyReviewerAssignment(): bool
    {
        return $this->reviews()->exists();
    }

    public function hasCompleteTeam(): bool
    {
        return filled($this->pembimbing_utama_id)
            && filled($this->pembimbing_pendamping_id)
            && filled($this->penguji_1_id)
            && filled($this->penguji_2_id);
    }

    public function pendingTableStatus(): string
    {
        return $this->hasAnyReviewerAssignment() ? 'done' : 'waiting';
    }

    public function reassignTableStatus(): string
    {
        $latestReview = $this->reviews()->latest('assigned_at')->latest('id')->first();

        if (!$latestReview) {
            return 'waiting';
        }

        return in_array($latestReview->status_review, ['rejected', 'cancelled'], true) ? 'waiting' : 'done';
    }

    public function approvedTableStatus(): string
    {
        return $this->status === 'approved' && $this->hasCompleteTeam() ? 'done' : 'waiting';
    }

    public function needsReassign()
    {
        $latestReview = $this->reviews()->latest('assigned_at')->latest('id')->first();

        return $this->status === 'under_review'
            && $latestReview
            && in_array($latestReview->status_review, ['rejected', 'cancelled'], true);
    }

    public function reassignCount(): int
    {
        return $this->reviews()
            ->whereIn('status_review', ['rejected', 'cancelled'])
            ->count();
    }

    public function hasMultipleReassigns(): bool
    {
        return $this->reassignCount() >= 2;
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->newQuery()
            ->where($field ?? $this->getRouteKeyName(), $value)
            ->where('is_active', true)
            ->firstOrFail();
    }
}
