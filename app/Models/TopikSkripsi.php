<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TopikSkripsi extends Model
{
    use HasFactory;

    protected $table = 'topik_skripsi';

    protected $fillable = [
        'judul',
        'deskripsi',
        'kbk_id',
        'dosen_id',
        'kuota',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // ===== RELATIONSHIPS =====

    /**
     * Topik belongs to KBK
     */
    public function kbk(): BelongsTo
    {
        return $this->belongsTo(KBK::class, 'kbk_id');
    }

    /**
     * Topik belongs to Dosen (User)
     */
    public function dosen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }

    // ===== HELPERS =====

    /**
     * Check if kuota is unlimited
     */
    public function isUnlimited(): bool
    {
        return is_null($this->kuota);
    }

    /**
     * Get formatted kuota text
     */
    public function getKuotaTextAttribute(): string
    {
        return $this->isUnlimited() ? 'Unlimited' : $this->kuota . ' mahasiswa';
    }
}