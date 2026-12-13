<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Berkas administrasi akhir setelah lulus sidang (Panduan Tabel 2.15, 2.16, dan 3.6). */
class BerkasAkhir extends Model
{
    public const MENUNGGU = 'menunggu';

    public const DISETUJUI = 'disetujui';

    public const DITOLAK = 'ditolak';

    private const UMUM = [
        'naskah_akhir' => ['label' => 'Naskah akhir skripsi', 'wajib' => true],
        'halaman_pengesahan' => ['label' => 'Halaman pengesahan bertanda tangan', 'wajib' => true],
    ];

    /** Tabel 3.6. Berkas bersyarat tidak wajib di sistem; admin menilai apakah syaratnya berlaku. */
    private const PUBLIKASI = [
        'artikel' => ['label' => 'Artikel yang dipublikasikan atau diterima', 'wajib' => true],
        'korespondensi' => ['label' => 'Bukti korespondensi dengan jurnal atau prosiding', 'wajib' => true],
        'loa' => ['label' => 'Letter of Acceptance (LoA)', 'wajib' => true],
        'log_bimbingan' => ['label' => 'Log bimbingan PU dan PP', 'wajib' => true],
        'sertifikat_pemakalah' => ['label' => 'Sertifikat pemakalah', 'wajib' => false, 'syarat' => 'Wajib untuk prosiding konferensi.'],
        'bukti_apc' => ['label' => 'Bukti pembayaran APC', 'wajib' => false, 'syarat' => 'Wajib bila jurnal atau prosiding mengenakan biaya.'],
        'peringkat_jurnal' => ['label' => 'Sertifikat Sinta atau peringkat kuartil Scimago', 'wajib' => false, 'syarat' => 'Wajib untuk publikasi di jurnal.'],
    ];

    protected $table = 'berkas_akhir';

    protected $fillable = ['jenis', 'file_path', 'file_name', 'status', 'catatan'];

    /** @return array<string, array{label: string, wajib: bool, syarat?: string}> */
    public static function daftar(?string $jalur): array
    {
        return $jalur === 'publikasi' ? [...self::UMUM, ...self::PUBLIKASI] : self::UMUM;
    }

    public function usulanSkripsi(): BelongsTo
    {
        return $this->belongsTo(UsulanSkripsi::class);
    }

    public function label(): string
    {
        return self::daftar('publikasi')[$this->jenis]['label'] ?? $this->jenis;
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            self::DISETUJUI => 'status-approved',
            self::DITOLAK => 'status-rejected',
            default => 'status-pending',
        };
    }
}
