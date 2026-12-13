<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /** Urut dari terendah. */
    public const JABATAN_AKADEMIK = [
        'asisten_ahli' => 'Asisten Ahli',
        'lektor' => 'Lektor',
        'lektor_kepala' => 'Lektor Kepala',
        'guru_besar' => 'Guru Besar',
    ];

    protected $fillable = [
        'username',
        'name',
        'email',
        'phone',
        'role',
        'kbk_id',
        'jabatan_akademik',
        'pendidikan_terakhir',
        'homebase_informatika',
        'password',
        'avatar',
        'is_active',
        'profile_completed',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'homebase_informatika' => 'boolean',
            'profile_completed' => 'boolean',
        ];
    }

    // Relationships
    public function mahasiswa()
    {
        return $this->hasOne(Mahasiswa::class);
    }

    public function kbk()
    {
        return $this->belongsTo(KBK::class, 'kbk_id');
    }

    public function assignedUsulanReviews()
    {
        return $this->hasMany(ReviewUsulanSkripsi::class, 'reviewer_id');
    }

    public function coordinatedUsulanReviews()
    {
        return $this->hasMany(ReviewUsulanSkripsi::class, 'assigned_by');
    }

    public function pembimbingUtamaUsulan()
    {
        return $this->hasMany(UsulanSkripsi::class, 'pembimbing_utama_id');
    }

    public function pembimbingPendampingUsulan()
    {
        return $this->hasMany(UsulanSkripsi::class, 'pembimbing_pendamping_id');
    }

    public function pengujiSatuUsulan()
    {
        return $this->hasMany(UsulanSkripsi::class, 'penguji_1_id');
    }

    public function pengujiDuaUsulan()
    {
        return $this->hasMany(UsulanSkripsi::class, 'penguji_2_id');
    }

    public function bimbinganDosen()
    {
        return $this->hasMany(Bimbingan::class, 'dosen_id');
    }

    public function jadwalNotifications()
    {
        return $this->hasMany(JadwalPemberitahuan::class, 'user_id');
    }

    public function penilaianTahap()
    {
        return $this->hasMany(PenilaianTahap::class, 'dosen_id');
    }

    public function hasilTahapDiputuskan()
    {
        return $this->hasMany(HasilTahap::class, 'ditentukan_oleh');
    }

    public function scopeDosenOnly($query)
    {
        return $query->where('role', 'dosen');
    }

    public function scopeDosenDanKoordinator($query)
    {
        return $query->whereIn('role', ['dosen', 'koordinator']);
    }

    // Helper methods untuk check role
    public function isMahasiswa()
    {
        return $this->role === 'mahasiswa';
    }

    public function isDosen()
    {
        return in_array($this->role, ['dosen', 'koordinator'], true);
    }

    public function isKoordinator()
    {
        return $this->role === 'koordinator';
    }

    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    /**
     * Alasan dosen tidak memenuhi syarat sebuah peran tim (Panduan subbab 2.7), atau null bila memenuhi.
     *
     * @param string $kolomPeran Kolom tim pada usulan, misalnya pembimbing_utama_id.
     */
    public function alasanTidakLayak(string $kolomPeran): ?string
    {
        if (!$this->jabatan_akademik) {
            return 'jabatan akademik belum diisi admin';
        }

        if (!in_array($kolomPeran, ['pembimbing_utama_id', 'penguji_1_id'], true)) {
            return null;
        }

        return match (true) {
            !$this->homebase_informatika => 'bukan homebase Informatika',
            $this->jabatan_akademik === 'asisten_ahli' && $this->pendidikan_terakhir !== 'S3' => 'harus minimal Lektor, atau Asisten Ahli bergelar S3',
            default => null,
        };
    }

    public function kualifikasiLabel(): string
    {
        return collect([
            self::JABATAN_AKADEMIK[$this->jabatan_akademik] ?? 'Jabatan belum diisi',
            $this->pendidikan_terakhir,
            $this->homebase_informatika ? null : 'luar homebase',
        ])->filter()->implode(', ');
    }

    public function hasAvatar(): bool
    {
        return filled($this->avatar) && Storage::disk('public')->exists($this->avatar);
    }

    public function avatarUrl(): ?string
    {
        if (!$this->hasAvatar()) {
            return null;
        }

        return asset('storage/' . $this->avatar);
    }

    public function avatarInitials(): string
    {
        $name = trim((string) $this->name);

        if ($name === '') {
            return 'US';
        }

        $parts = preg_split('/\s+/', $name) ?: [];
        $initials = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= strtoupper(substr($part, 0, 1));
        }

        return $initials !== '' ? $initials : strtoupper(substr($name, 0, 2));
    }
}
