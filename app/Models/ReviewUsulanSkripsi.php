<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReviewUsulanSkripsi extends Model
{
    use HasFactory;

    protected $table = 'review_usulan_skripsi';

    protected $fillable = [
        'usulan_skripsi_id',
        'reviewer_id',
        'assigned_by',
        'status_review',
        'catatan_reviewer',
        'assigned_at',
        'reviewed_at',
        'cancelled_at',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function usulanSkripsi()
    {
        return $this->belongsTo(UsulanSkripsi::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status_review', 'assigned');
    }

    public function scopeNeedsReassign($query)
    {
        return $query->where('status_review', 'rejected')
            ->orWhere('status_review', 'cancelled');
    }

    public function isAssigned()
    {
        return $this->status_review === 'assigned';
    }

    public function isApproved()
    {
        return $this->status_review === 'approved';
    }

    public function isRejected()
    {
        return $this->status_review === 'rejected';
    }

    public function isCancelled()
    {
        return $this->status_review === 'cancelled';
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->newQuery()
            ->where($field ?? $this->getRouteKeyName(), $value)
            ->whereHas('usulanSkripsi', fn ($query) => $query->where('is_active', true))
            ->firstOrFail();
    }
}
