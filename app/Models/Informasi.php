<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Informasi extends Model
{
    protected $table = 'informasi';

    protected $fillable = [
        'judul',
        'isi',
        'kategori',
        'file',
        'created_by'
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get file name from path
     */
    public function getFileName()
    {
        return basename($this->file ?? '');
    }

    /**
     * Get file size in KB
     */
    public function getFileSize()
    {
        if (!$this->file) {
            return 0;
        }

        try {
            $path = storage_path('app/public/' . $this->file);
            if (file_exists($path)) {
                return filesize($path) / 1024;
            }
        } catch (\Exception $e) {
            return 0;
        }

        return 0;
    }

    /**
     * Check if file exists
     */
    public function hasFile()
    {
        if (!$this->file) {
            return false;
        }

        return file_exists(storage_path('app/public/' . $this->file));
    }
}