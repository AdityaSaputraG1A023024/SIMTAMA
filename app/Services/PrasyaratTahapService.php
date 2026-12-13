<?php

namespace App\Services;

use App\Models\Bimbingan;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\PersyaratanBerkas;
use App\Models\UsulanSkripsi;
use App\Support\ActiveThesis;

/**
 * Satu-satunya sumber aturan "boleh atau tidak" untuk mendaftar dan menjadwalkan sebuah tahap.
 */
class PrasyaratTahapService
{
    private const JALUR_TAHAP = [
        PersyaratanBerkas::TAHAP_SEMHAS => 'reguler',
        PersyaratanBerkas::TAHAP_SIDANG => 'reguler',
        PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI => 'publikasi',
    ];

    /** Tahap yang harus lulus lebih dulu (Panduan Tabel 2.2). */
    private const TAHAP_SEBELUMNYA = [
        PersyaratanBerkas::TAHAP_SEMPRO => [],
        PersyaratanBerkas::TAHAP_SEMHAS => [PersyaratanBerkas::TAHAP_SEMPRO],
        PersyaratanBerkas::TAHAP_SIDANG => [PersyaratanBerkas::TAHAP_SEMPRO, PersyaratanBerkas::TAHAP_SEMHAS],
        PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI => [PersyaratanBerkas::TAHAP_SEMPRO],
    ];

    public function __construct(
        private readonly BerkasRequirementService $berkasRequirementService,
    ) {}

    /**
     * Prasyarat akademik yang belum terpenuhi, di luar periode dan berkas.
     *
     * @return string[]
     */
    public function unmet(Mahasiswa $mahasiswa, ?UsulanSkripsi $usulan, string $tahap): array
    {
        $label = $this->label($tahap);
        $jalur = self::JALUR_TAHAP[$tahap] ?? null;

        if ($jalur !== null && $mahasiswa->jalur !== $jalur) {
            return ["Pendaftaran {$label} hanya tersedia untuk mahasiswa jalur {$jalur}."];
        }

        if (! $usulan || ! $usulan->isApproved() || ! $usulan->hasCompleteTeam()) {
            return ["Pendaftaran {$label} hanya tersedia jika usulan sudah disetujui dan tim dosen sudah ditetapkan."];
        }

        $alasan = [];

        foreach (self::TAHAP_SEBELUMNYA[$tahap] as $sebelumnya) {
            if (! ActiveThesis::hasPassedStage($usulan, $sebelumnya)) {
                $alasan[] = "Belum lulus {$this->label($sebelumnya)}.";
            } elseif (! ActiveThesis::latestStageResult($usulan, $sebelumnya)->revisiTuntas()) {
                $alasan[] = "Revisi {$this->label($sebelumnya)} belum disetujui semua pembimbing dan penguji.";
            }
        }

        $tahapSidang = [PersyaratanBerkas::TAHAP_SIDANG, PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI];
        if (in_array($tahap, $tahapSidang, true) && ! $mahasiswa->hasPassedKompre()) {
            $alasan[] = 'Belum lulus Ujian Komprehensif.';
        }

        if ($tahap === PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI && ActiveThesis::hasPassedStage($usulan, PersyaratanBerkas::TAHAP_SEMPRO)) {
            $alasan = [...$alasan, ...$this->kekuranganJedaPublikasi($usulan)];
        }

        return [
            ...$alasan,
            ...$this->kekuranganBimbingan($usulan, $tahap),
            ...$this->kekuranganAkademik($mahasiswa, $tahap),
        ];
    }

    /** Tahap pertama yang belum lulus sesuai jalur, atau null bila semua sudah lulus. */
    public function tahapBerikutnya(UsulanSkripsi $usulan): ?string
    {
        return collect(self::urutanTahap($usulan->jalur))
            ->first(fn (string $tahap) => ! ActiveThesis::hasPassedStage($usulan, $tahap));
    }

    /** @return string[] */
    public static function urutanTahap(?string $jalur): array
    {
        return $jalur === 'publikasi'
            ? [PersyaratanBerkas::TAHAP_SEMPRO, PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI]
            : [PersyaratanBerkas::TAHAP_SEMPRO, PersyaratanBerkas::TAHAP_SEMHAS, PersyaratanBerkas::TAHAP_SIDANG];
    }

    /**
     * Bimbingan yang disetujui untuk sebuah tahap, dihitung sesudah pelaksanaan tahap sebelumnya.
     *
     * @return array{PU: int, PP: int}
     */
    public function hitungBimbingan(UsulanSkripsi $usulan, string $tahap): array
    {
        $sebelumnya = collect(self::TAHAP_SEBELUMNYA[$tahap])->last();
        $sejak = $sebelumnya ? ActiveThesis::tanggalPelaksanaan($usulan, $sebelumnya) : null;

        if ($sebelumnya && ! $sejak) {
            return ['PU' => 0, 'PP' => 0];
        }

        $jumlah = Bimbingan::query()
            ->approved()
            ->where('usulan_skripsi_id', $usulan->id)
            ->whereDate('tanggal_bimbingan', '<=', today())
            ->when($sejak, fn ($query) => $query->whereDate('tanggal_bimbingan', '>', $sejak))
            ->selectRaw('jenis_pembimbing, COUNT(*) as jumlah')
            ->groupBy('jenis_pembimbing')
            ->pluck('jumlah', 'jenis_pembimbing');

        return ['PU' => (int) $jumlah->get('PU', 0), 'PP' => (int) $jumlah->get('PP', 0)];
    }

    /** @return string[] */
    private function kekuranganBimbingan(UsulanSkripsi $usulan, string $tahap): array
    {
        $sebelumnya = collect(self::TAHAP_SEBELUMNYA[$tahap])->last();

        if ($sebelumnya && ! ActiveThesis::hasPassedStage($usulan, $sebelumnya)) {
            return []; // Alasan "belum lulus" sudah cukup; hitungan baru dimulai setelahnya.
        }

        if ($sebelumnya && ! ActiveThesis::tanggalPelaksanaan($usulan, $sebelumnya)) {
            return ["Tanggal pelaksanaan {$this->label($sebelumnya)} belum tercatat di jadwal."];
        }

        $minimal = config('skripsi.bimbingan_minimal');
        $jumlah = $this->hitungBimbingan($usulan, $tahap);

        if (min($jumlah) >= $minimal) {
            return [];
        }

        $rentang = $sebelumnya ? " sejak {$this->label($sebelumnya)}" : '';

        return ["Bimbingan disetujui{$rentang} baru PU {$jumlah['PU']}/{$minimal} dan PP {$jumlah['PP']}/{$minimal}."];
    }

    /** @return string[] */
    private function kekuranganJedaPublikasi(UsulanSkripsi $usulan): array
    {
        $sempro = ActiveThesis::tanggalPelaksanaan($usulan, PersyaratanBerkas::TAHAP_SEMPRO);

        if (! $sempro) {
            return []; // Dilaporkan oleh kekuranganBimbingan().
        }

        $bulan = config('skripsi.jeda_sidang_publikasi_bulan');
        $palingCepat = $sempro->copy()->addMonthsNoOverflow($bulan);

        return today()->lt($palingCepat)
            ? ["Sidang Publikasi baru dapat diajukan {$bulan} bulan setelah Sempro, mulai {$palingCepat->locale('id')->translatedFormat('d F Y')}."]
            : [];
    }

    /**
     * Syarat SKS dan mata kuliah peminatan dari data yang diverifikasi admin.
     *
     * @return string[]
     */
    private function kekuranganAkademik(Mahasiswa $mahasiswa, string $tahap): array
    {
        $data = $mahasiswa->dataAkademik;

        if (! $data) {
            return ['Data akademik belum diverifikasi admin.'];
        }

        $alasan = [];
        $sksMinimal = config("skripsi.sks_minimal.{$tahap}");

        if ($data->sks_lulus < $sksMinimal) {
            $alasan[] = "SKS lulus baru {$data->sks_lulus} dari minimal {$sksMinimal} SKS.";
        }

        if ($tahap === PersyaratanBerkas::TAHAP_SEMPRO) {
            $mk = config('skripsi.peminatan.mk_minimal');
            $sks = config('skripsi.peminatan.sks_minimal');

            if ($data->mk_peminatan < $mk || $data->sks_peminatan < $sks) {
                $alasan[] = "Mata kuliah peminatan baru {$data->mk_peminatan} MK ({$data->sks_peminatan} SKS) dari minimal {$mk} MK ({$sks} SKS).";
            }
        }

        return $alasan;
    }

    /** Alasan mahasiswa belum bisa mengirim berkas, atau null bila boleh. */
    public function alasanBlokirPendaftaran(
        Mahasiswa $mahasiswa,
        ?UsulanSkripsi $usulan,
        ?Periode $periode,
        array $stageData,
        string $tahap,
    ): ?string {
        $label = $this->label($tahap);
        $unmet = $this->unmet($mahasiswa, $usulan, $tahap);

        return match (true) {
            $usulan && ActiveThesis::hasPassedStage($usulan, $tahap) => "Anda sudah lulus {$label}.",
            $unmet !== [] => implode(' ', $unmet),
            ! $periode || ! $periode->isCurrentlyOpen() => "Periode pendaftaran {$label} belum dibuka.",
            $stageData['requirements']->isEmpty() => "Belum ada persyaratan berkas aktif untuk {$label}.",
            $stageData['has_pending'] => "Masih ada berkas {$label} yang sedang diproses. Ajukan ulang hanya setelah semua berkas divalidasi.",
            $stageData['missing']->isEmpty() && $stageData['rejected']->isEmpty() => "Semua berkas {$label} aktif sudah disetujui.",
            default => null,
        };
    }

    /** Alasan tahap belum bisa dijadwalkan admin, atau null bila siap. */
    public function alasanBelumSiapDijadwalkan(Mahasiswa $mahasiswa, ?UsulanSkripsi $usulan, string $tahap): ?string
    {
        $unmet = $this->unmet($mahasiswa, $usulan, $tahap);

        if ($unmet !== []) {
            return implode(' ', $unmet);
        }

        return $this->berkasRequirementService->stageIsFullyApproved($usulan, $tahap)
            ? null
            : "Seluruh berkas {$this->label($tahap)} harus disetujui sebelum penjadwalan.";
    }

    public function siapDijadwalkan(Mahasiswa $mahasiswa, ?UsulanSkripsi $usulan, string $tahap): bool
    {
        return $this->alasanBelumSiapDijadwalkan($mahasiswa, $usulan, $tahap) === null;
    }

    public function label(string $tahap): string
    {
        return $this->berkasRequirementService->stageLabels()[$tahap] ?? $tahap;
    }
}
