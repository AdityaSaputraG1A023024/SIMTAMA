<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KBK extends Model
{
    use HasFactory;

    protected $table = 'kbk';

    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
    ];

    public function users()
    {
        return $this->hasMany(User::class, 'kbk_id');
    }

    public function dosenDanKoordinator()
    {
        return $this->users()->whereIn('role', ['dosen', 'koordinator'])->orderBy('name');
    }
}
