<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Pengumuman extends Model
{
    use HasFactory;

    protected $table = 'pengumuman';

    protected $fillable = [
        'judul',
        'isi',
        'is_public',
        'file_path',
        'file_name',
        'file_size',
        'created_by',
    ];

    protected $hidden = [
        'file_path', // Hide actual path, hanya gunakan untuk backend
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true);
    }

    // ===== RELATIONSHIPS =====

    /**
     * Creator of this announcement
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Recipients of this announcement (join table)
     */
    public function recipients()
    {
        return $this->hasMany(PengumumanRecipient::class);
    }

    // ===== SCOPES =====

    /**
     * Filter pengumuman untuk user tertentu
     * - Jika user adalah admin, tampilkan semua
     * - Jika tidak, hanya tampilkan yang recipient_id-nya cocok
     * 
     * @param Builder $query
     * @param User $user
     * @return Builder
     */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query; // Admin lihat semua
        }

        $userId = $user->id;
        $userRole = $user->role;

        return $query->where(function (Builder $q) use ($userId, $userRole) {
            $q->where('is_public', true)
            // Cek berdasarkan user_id
            ->orWhereHas('recipients', function (Builder $recipientQuery) use ($userId) {
                $recipientQuery
                    ->where('recipient_type', 'user')
                    ->where('recipient_value', (string)$userId);
            })
            // Atau berdasarkan role user
            ->orWhereHas('recipients', function (Builder $recipientQuery) use ($userRole) {
                $recipientQuery
                    ->where('recipient_type', 'role')
                    ->where('recipient_value', $userRole);
            });
        });
    }

    /**
     * Get user-specific recipients dari pengumuman ini
     */
    public function getUserRecipients()
    {
        return $this->recipients()
            ->where('recipient_type', 'user')
            ->pluck('recipient_value')
            ->toArray();
    }

    /**
     * Get role-specific recipients dari pengumuman ini
     */
    public function getRoleRecipients()
    {
        return $this->recipients()
            ->where('recipient_type', 'role')
            ->pluck('recipient_value')
            ->toArray();
    }

    /**
     * Check if pengumuman ini diterima seorang user tertentu
     * 
     * @param User $user
     * @return bool
     */
    public function isReceivedBy(User $user): bool
    {
        // Admin always receive all announcements
        if ($user->isAdmin()) {
            return true;
        }

        if ($this->is_public) {
            return true;
        }

        $userId = $user->id;
        $userRole = $user->role;

        // Check jika user specific recipient
        if ($this->recipients()
            ->where('recipient_type', 'user')
            ->where('recipient_value', (string)$userId)
            ->exists()) {
            return true;
        }

        // Check jika role recipient
        if ($this->recipients()
            ->where('recipient_type', 'role')
            ->where('recipient_value', $userRole)
            ->exists()) {
            return true;
        }

        return false;
    }
    public function hasFile(): bool
    {
        return !is_null($this->file_path);
    }
}
