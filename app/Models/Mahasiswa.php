<?php

namespace App\Models;

use App\Support\ActiveThesis;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Mahasiswa extends Model
{
    use HasFactory;

    protected $table = 'mahasiswa';

    protected $fillable = [
        'user_id',
        'npm',
        'angkatan',
        'jalur',
        'jalur_selected_at',
        'is_eligible_ta',
        'eligible_checked_at',
        'eligibility_answers',
        'eligibility_verified_at',
        'eligibility_verified_by',
        'dosen_pa_id',
        'alamat',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'jalur_selected_at' => 'datetime',
        'is_eligible_ta' => 'boolean',
        'eligible_checked_at' => 'datetime',
        'eligibility_answers' => 'array',
        'eligibility_verified_at' => 'datetime',
    ];

    public function hasCheckedEligibility(): bool
    {
        return ! is_null($this->eligible_checked_at);
    }

    public function isEligibleForTa(): bool
    {
        return (bool) $this->is_eligible_ta;
    }

    public function hasSelectedJalur()
    {
        return !is_null($this->jalur);
    }

    public function isJalurReguler()
    {
        return $this->jalur === 'reguler';
    }

    public function isJalurPublikasi()
    {
        return $this->jalur === 'publikasi';
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function dosenPA()
    {
        return $this->belongsTo(User::class, 'dosen_pa_id');
    }

    public function usulanSkripsi()
    {
        return $this->hasMany(UsulanSkripsi::class);
    }

    public function pindahJalurRequests()
    {
        return $this->hasMany(PindahJalurRequest::class);
    }

    public function resetUsulanRequests()
    {
        return $this->hasMany(ResetUsulanRequest::class);
    }

    public function bimbingan()
    {
        return $this->hasMany(Bimbingan::class);
    }

    public function berkas()
    {
        return $this->hasMany(BerkasMahasiswa::class);
    }

    public function dataAkademik()
    {
        return $this->hasOne(DataAkademik::class);
    }

    public function kompre()
    {
        return $this->hasMany(KomprePendaftaran::class);
    }

    /** Kelulusan Kompre tetap berlaku setelah usulan direset atau jalur dipindah. */
    public function hasPassedKompre(): bool
    {
        return $this->kompre()->where('hasil', KomprePendaftaran::HASIL_LULUS)->exists();
    }

    /** Pernyataan eligibility sudah dikirim tetapi belum diputuskan admin. */
    public function scopeMenungguVerifikasiEligibility($query)
    {
        return $query->whereNotNull('eligible_checked_at')->whereNull('eligibility_verified_at');
    }

    public function jadwalPendaftaran()
    {
        return $this->hasMany(JadwalPendaftaran::class);
    }

    /** Menyaring berdasarkan status gabungan berkas sebuah tahap pada usulan aktif. */
    public function scopeBerkasTahapStatus($query, string $tahap, string $status)
    {
        $berkas = fn (?string $statusBerkas) => fn ($builder) => $builder
            ->where('jenis_berkas', $tahap)
            ->when($statusBerkas, fn ($inner) => $inner->where('berkas_mahasiswa.status', $statusBerkas))
            ->whereHas('usulanSkripsi', fn ($usulan) => $usulan->where('is_active', true));

        return match ($status) {
            'rejected' => $query->whereHas('berkas', $berkas('rejected')),
            'pending' => $query->whereHas('berkas', $berkas('pending'))->whereDoesntHave('berkas', $berkas('rejected')),
            'approved' => $query->whereHas('berkas', $berkas(null))
                ->whereDoesntHave('berkas', $berkas('pending'))
                ->whereDoesntHave('berkas', $berkas('rejected')),
            default => $query,
        };
    }

    public function activeUsulan()
    {
        return $this->usulanSkripsi()->active();
    }

    public function activeUsulanRelation()
    {
        return $this->hasOne(UsulanSkripsi::class)
            ->where('is_active', true)
            ->latestOfMany('id');
    }

    public function latestActiveUsulan()
    {
        return ActiveThesis::activeUsulan($this);
    }

    public function usulanAktif()
    {
        return $this->latestActiveUsulan();
    }

    public function latestApprovedUsulanWithTeam()
    {
        return ActiveThesis::approvedActiveUsulanWithTeam($this);
    }

    public function latestApprovedUsulanWithTeamRelation()
    {
        return $this->hasOne(UsulanSkripsi::class)
            ->where('is_active', true)
            ->where('status', 'approved')
            ->whereNotNull('pembimbing_utama_id')
            ->whereNotNull('pembimbing_pendamping_id')
            ->whereNotNull('penguji_1_id')
            ->whereNotNull('penguji_2_id')
            ->latestOfMany('approved_at');
    }

    public function activeApprovedUsulanWithTeamRelation()
    {
        return $this->latestApprovedUsulanWithTeamRelation();
    }

    public function activeUsulanOrFail(): UsulanSkripsi
    {
        $usulan = $this->latestActiveUsulan();
        abort_unless($usulan, 404);

        return $usulan;
    }
}
