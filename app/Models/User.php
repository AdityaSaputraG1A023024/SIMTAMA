<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'username',
        'name',
        'email',
        'phone',
        'role',
        'kbk_id',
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
