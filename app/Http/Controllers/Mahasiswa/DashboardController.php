<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\BerkasMahasiswa;
use App\Models\JadwalPendaftaran;
use App\Models\Mahasiswa;
use App\Models\ResetUsulanRequest;
use App\Models\User;
use App\Models\UsulanSkripsi;
use App\Support\ActiveThesis;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        /** @var User $user */
        $user = auth()->user();
        /** @var Mahasiswa $mahasiswa */
        $mahasiswa = $user->mahasiswa;

        /** @var UsulanSkripsi|null $usulanAktif */
        $usulanAktif = ActiveThesis::activeUsulan($mahasiswa, ['kbk', 'pembimbingUtama', 'pembimbingPendamping']);

        $totalBimbingan = 0;
        $bimbinganApproved = 0;

        if ($usulanAktif && $usulanAktif->isApproved()) {
            $totalBimbingan = $usulanAktif->bimbingan()->count();
            $bimbinganApproved = $usulanAktif->bimbingan()->approved()->count();
        }

        $upcomingJadwal = JadwalPendaftaran::query()
            ->when($usulanAktif, fn ($query) => $query->where('usulan_skripsi_id', $usulanAktif->id), fn ($query) => $query->whereRaw('1 = 0'))
            ->where('status', JadwalPendaftaran::STATUS_DONE)
            ->whereDate('tanggal', '>=', Carbon::today())
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get();

        /** @var JadwalPendaftaran|null $nextJadwal */
        $nextJadwal = $upcomingJadwal->first();
        $nextJadwalDate = $nextJadwal ? $nextJadwal->tanggal : null;
        $nextJadwalHelper = $nextJadwalDate
            ? Carbon::parse((string) $nextJadwalDate)->locale('id')->translatedFormat('d M Y')
            : 'Belum tersedia';

        /** @var Model $berkasSummary */
        $berkasSummary = BerkasMahasiswa::query()
            ->when($usulanAktif, fn ($query) => $query->where('usulan_skripsi_id', $usulanAktif->id), fn ($query) => $query->whereRaw('1 = 0'))
            ->selectRaw("SUM(CASE WHEN jenis_berkas = 'sempro' THEN 1 ELSE 0 END) as sempro_count")
            ->selectRaw("SUM(CASE WHEN jenis_berkas = 'semhas' THEN 1 ELSE 0 END) as semhas_count")
            ->selectRaw("SUM(CASE WHEN jenis_berkas = 'sidang' THEN 1 ELSE 0 END) as sidang_count")
            ->selectRaw("SUM(CASE WHEN jenis_berkas = 'evaluasi_publikasi' THEN 1 ELSE 0 END) as evaluasi_count")
            ->first();

        $dashboardCards = [
            [
                'label' => 'Status Usulan',
                'value' => $this->resolveUsulanLabel($usulanAktif ? $usulanAktif->status : null),
                'helper' => $usulanAktif ? $usulanAktif->updated_at->diffForHumans() : 'Belum ada usulan',
                'tone' => $this->resolveStatusTone($usulanAktif ? $usulanAktif->status : null),
            ],
            [
                'label' => 'Bimbingan Tervalidasi',
                'value' => (string) $bimbinganApproved,
                'helper' => "{$totalBimbingan} catatan",
                'tone' => 'approved',
            ],
            [
                'label' => 'Jadwal Mendatang',
                'value' => (string) $upcomingJadwal->count(),
                'helper' => $nextJadwalHelper,
                'tone' => $upcomingJadwal->isNotEmpty() ? 'info' : 'draft',
            ],
        ];

        $progressSteps = $this->buildProgressSteps($mahasiswa, $usulanAktif, $bimbinganApproved, $upcomingJadwal->count(), $berkasSummary);
        $nextAction = $this->buildNextAction($mahasiswa, $usulanAktif);

        return view('mahasiswa.dashboard', compact(
            'user',
            'mahasiswa',
            'usulanAktif',
            'totalBimbingan',
            'bimbinganApproved',
            'upcomingJadwal',
            'dashboardCards',
            'progressSteps',
            'nextAction'
        ));
    }

    private function resolveUsulanLabel(?string $status): string
    {
        return match ($status) {
            'approved' => 'Disetujui',
            'submitted', 'under_review' => 'Sedang Direview',
            'rejected' => 'Perlu Revisi',
            'cancelled' => 'Dibatalkan',
            'draft' => 'Draft',
            default => 'Belum Ada',
        };
    }

    private function resolveStatusTone(?string $status): string
    {
        return match ($status) {
            'approved' => 'approved',
            'submitted', 'under_review' => 'under_review',
            'rejected' => 'danger',
            'cancelled' => 'danger',
            default => 'draft',
        };
    }

    private function buildProgressSteps(
        Mahasiswa $mahasiswa,
        ?UsulanSkripsi $usulanAktif,
        int $bimbinganApproved,
        int $upcomingJadwalCount,
        Model $berkasSummary
    ): array
    {
        $eligibilityDone = $mahasiswa->isEligibleForTa();
        $jalurDone = $mahasiswa->hasSelectedJalur();
        $usulanStatus = $usulanAktif ? $usulanAktif->status : null;
        $usulanApproved = $usulanAktif ? $usulanAktif->isApproved() : false;
        $jalurPublikasi = $mahasiswa->isJalurPublikasi();

        $semproReady = ($berkasSummary?->sempro_count ?? 0) > 0;
        $semhasReady = ($berkasSummary?->semhas_count ?? 0) > 0;
        $sidangReady = ($berkasSummary?->sidang_count ?? 0) > 0;
        $evaluasiReady = ($berkasSummary?->evaluasi_count ?? 0) > 0;

        return [
            [
                'title' => 'Cek Eligibility',
                'description' => $eligibilityDone
                    ? 'Kelayakan Tugas Akhir sudah diverifikasi admin.'
                    : ($mahasiswa->eligible_checked_at && !$mahasiswa->eligibility_verified_at
                        ? 'Pernyataan sudah dikirim dan menunggu verifikasi admin.'
                        : 'Kirim pernyataan kelayakan untuk diperiksa admin.'),
                'state' => $eligibilityDone ? 'done' : 'current',
            ],
            [
                'title' => 'Pilih Jalur',
                'description' => $jalurDone
                    ? 'Jalur sudah dipilih.'
                    : 'Pilih jalur skripsi.',
                'state' => $jalurDone ? 'done' : ($eligibilityDone ? 'current' : 'blocked'),
            ],
            [
                'title' => 'Usulan Skripsi',
                'description' => match ($usulanStatus) {
                    'approved' => 'Usulan disetujui.',
                    'submitted', 'under_review' => 'Sedang direview.',
                    'rejected' => 'Perlu revisi.',
                    'cancelled' => 'Usulan lama dibatalkan.',
                    'draft' => 'Lengkapi draft usulan baru.',
                    default => 'Ajukan usulan.',
                },
                'state' => match ($usulanStatus) {
                    'approved' => 'done',
                    'submitted', 'under_review' => 'current',
                    'rejected' => 'warning',
                    'draft' => 'current',
                    default => $jalurDone ? 'upcoming' : 'blocked',
                },
            ],
            [
                'title' => 'Bimbingan',
                'description' => $usulanApproved
                    ? ($bimbinganApproved > 0
                        ? "{$bimbinganApproved} bimbingan tervalidasi."
                        : 'Mulai bimbingan.')
                    : 'Menunggu usulan disetujui.',
                'state' => $usulanApproved
                    ? ($bimbinganApproved > 0 ? 'done' : 'current')
                    : 'upcoming',
            ],
            [
                'title' => 'Sempro',
                'description' => $semproReady
                    ? 'Berkas sudah diajukan.'
                    : 'Belum diajukan.',
                'state' => $semproReady ? 'done' : ($usulanApproved ? 'current' : 'upcoming'),
            ],
            [
                'title' => 'Semhas',
                'description' => $semhasReady
                    ? 'Berkas sudah diajukan.'
                    : 'Belum diajukan.',
                'state' => $semhasReady ? 'done' : 'upcoming',
            ],
            [
                'title' => $jalurPublikasi ? 'Evaluasi Publikasi' : 'Sidang',
                'description' => $jalurPublikasi
                    ? ($evaluasiReady
                        ? 'Berkas sudah diajukan.'
                        : 'Belum diajukan.')
                    : ($sidangReady
                        ? 'Berkas sudah diajukan.'
                        : 'Belum diajukan.'),
                'state' => ($jalurPublikasi ? $evaluasiReady : $sidangReady) ? 'done' : 'upcoming',
            ],
            [
                'title' => $upcomingJadwalCount > 0 ? 'Jadwal Sudah Terbit' : 'Jadwal Belum Tersedia',
                'description' => $upcomingJadwalCount > 0
                    ? "{$upcomingJadwalCount} jadwal tersedia."
                    : 'Menunggu penjadwalan.',
                'state' => $upcomingJadwalCount > 0 ? 'current' : 'upcoming',
            ],
        ];
    }

    private function buildNextAction(Mahasiswa $mahasiswa, ?UsulanSkripsi $usulanAktif): array
    {
        if (! $mahasiswa->isEligibleForTa()) {
            return [
                'label' => $mahasiswa->eligible_checked_at && !$mahasiswa->eligibility_verified_at
                    ? 'Pantau Verifikasi Eligibility'
                    : 'Kirim Pernyataan Eligibility',
                'route' => route('mahasiswa.enrollment-process.show'),
                'helper' => $mahasiswa->eligible_checked_at && !$mahasiswa->eligibility_verified_at
                    ? 'Pernyataan Anda sedang diperiksa admin.'
                    : 'Admin akan memeriksa data akademik sebelum Anda memilih jalur.',
            ];
        }

        if (! $mahasiswa->hasSelectedJalur()) {
            return [
                'label' => 'Pilih Jalur Skripsi',
                'route' => route('mahasiswa.jalur.pilih'),
                'helper' => 'Pilih jalur terlebih dahulu.',
            ];
        }

        if (! $usulanAktif) {
            $restartableUsulan = $mahasiswa->usulanSkripsi()
                ->where('status', 'cancelled')
                ->whereNotNull('restart_reason_code')
                ->whereNotNull('restart_ready_at')
                ->whereNull('restart_started_at')
                ->latest('restart_ready_at')
                ->latest('id')
                ->first();

            if ($restartableUsulan) {
                $approvedResetRequest = ResetUsulanRequest::query()
                    ->where('mahasiswa_id', $mahasiswa->id)
                    ->where('usulan_lama_id', $restartableUsulan->id)
                    ->where('status', 'disetujui')
                    ->exists();

                return [
                    'label' => $approvedResetRequest ? 'Konfirmasi Reset Usulan' : 'Pantau Status Reset',
                    'route' => route('mahasiswa.usulan.index'),
                    'helper' => $approvedResetRequest
                        ? 'Reset sudah disetujui. Klik OK, lanjutkan untuk membuat draft baru.'
                        : ($restartableUsulan->restartReasonMessage() ?? 'Pantau proses reset usulan Anda.'),
                ];
            }

            return [
                'label' => 'Ajukan Usulan Skripsi',
                'route' => route('mahasiswa.usulan.create'),
                'helper' => 'Lengkapi judul dan KBK.',
            ];
        }

        if ($usulanAktif->status === 'rejected') {
            return [
                'label' => 'Perbarui Usulan',
                'route' => route('mahasiswa.usulan.index'),
                'helper' => 'Cek catatan lalu ajukan ulang.',
            ];
        }

        if ($usulanAktif->status === 'draft') {
            return [
                'label' => 'Ajukan Usulan Skripsi',
                'route' => route('mahasiswa.usulan.create'),
                'helper' => 'Lengkapi draft jalur baru Anda.',
            ];
        }

        if ($usulanAktif->isApproved()) {
            return [
                'label' => 'Lanjutkan Bimbingan',
                'route' => route('mahasiswa.bimbingan.index'),
                'helper' => 'Catat progres terbaru.',
            ];
        }

        return [
            'label' => 'Pantau Status Usulan',
            'route' => route('mahasiswa.usulan.index'),
            'helper' => 'Pantau status terbaru.',
        ];
    }
}
