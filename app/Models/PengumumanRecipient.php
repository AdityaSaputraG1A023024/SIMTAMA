<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengumumanRecipient extends Model
{
    use HasFactory;

    protected $table = 'pengumuman_recipients';

    protected $fillable = [
        'pengumuman_id',
        'recipient_type',
        'recipient_value',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    // ===== RELATIONSHIPS =====

    /**
     * Pengumuman yang mempunyai recipient ini
     */
    public function pengumuman()
    {
        return $this->belongsTo(Pengumuman::class);
    }
}
