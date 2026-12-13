<?php

namespace App\Services;

use App\Models\KomprePendaftaran;
use App\Models\Mahasiswa;
use App\Models\Periode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Aturan Ujian Komprehensif (Panduan subbab 2.3). */
class KompreService
{
    /** Formulir dan transkrip berisi data pribadi, jadi disimpan di disk privat. */
    public const DISK = 'local';

    /**
     * Syarat akademik yang belum terpenuhi untuk mendaftar Kompre.
     *
     * @return string[]
     */
    public function unmet(Mahasiswa $mahasiswa): array
    {
        $alasan = [];

        if (! $mahasiswa->isEligibleForTa()) {
            $alasan[] = 'Eligibility Tugas Akhir belum disetujui admin.';
        }

        $data = $mahasiswa->dataAkademik;

        if (! $data) {
            return [...$alasan, 'Data akademik belum diverifikasi admin.'];
        }

        $sksMinimal = config('skripsi.sks_minimal.kompre');
        $ipkMinimal = config('skripsi.kompre.ipk_minimal');
        $metodologiMinimal = config('skripsi.kompre.nilai_metodologi_minimal');
        $urutanNilai = array_flip(config('skripsi.nilai_huruf'));

        if ($data->sks_lulus < $sksMinimal) {
            $alasan[] = "SKS lulus baru {$data->sks_lulus} dari minimal {$sksMinimal} SKS.";
        }

        if ((float) $data->ipk < $ipkMinimal) {
            $alasan[] = 'IPK '.number_format((float) $data->ipk, 2, ',').' di bawah minimal '.number_format($ipkMinimal, 2, ',').'.';
        }

        if ($data->ada_nilai_d_e) {
            $alasan[] = 'Masih ada nilai D atau E.';
        }

        if (! $data->nilai_metodologi || $urutanNilai[$data->nilai_metodologi] > $urutanNilai[$metodologiMinimal]) {
            $alasan[] = "Metodologi Penelitian belum lulus dengan nilai minimal {$metodologiMinimal}.";
        }

        if (! $data->mk_skripsi_di_krs) {
            $alasan[] = 'Mata Kuliah Skripsi belum ada di KRS.';
        }

        return $alasan;
    }

    /** Alasan mahasiswa belum bisa mengirim formulir Kompre, atau null bila boleh. */
    public function alasanBlokir(Mahasiswa $mahasiswa): ?string
    {
        $terakhir = $this->terakhir($mahasiswa);
        $unmet = $this->unmet($mahasiswa);

        return match (true) {
            (bool) $terakhir?->isLulus() => 'Anda sudah lulus Ujian Komprehensif.',
            $terakhir && ! $terakhir->hasil && $terakhir->status !== KomprePendaftaran::STATUS_DITOLAK => 'Pendaftaran Kompre Anda sedang diproses.',
            $unmet !== [] => implode(' ', $unmet),
            $terakhir?->hasil && ! $terakhir->ulang_cakupan => 'Menunggu admin menentukan klaster yang diulang.',
            $terakhir?->hasil && today()->lt($terakhir->tanggal->copy()->addMonthNoOverflow()->startOfMonth()) => 'Ujian perbaikan dapat didaftarkan mulai bulan berikutnya.',
            ! Periode::byJenis('pendaftaran_kompre')?->isCurrentlyOpen() => 'Periode pendaftaran Kompre belum dibuka.',
            default => null,
        };
    }

    public function terakhir(Mahasiswa $mahasiswa): ?KomprePendaftaran
    {
        return $mahasiswa->kompre()->orderByDesc('percobaan')->first();
    }

    /** @param array{judul: string, kbk_id: int, formulir: UploadedFile, transkrip: UploadedFile} $data */
    public function daftar(Mahasiswa $mahasiswa, array $data): KomprePendaftaran
    {
        $disk = Storage::disk(self::DISK);
        $berkas = [];

        try {
            foreach (['formulir', 'transkrip'] as $jenis) {
                $berkas["file_{$jenis}"] = $data[$jenis]->store("kompre/{$mahasiswa->id}", self::DISK)
                    ?: throw new \RuntimeException("Gagal menyimpan {$jenis} Kompre.");
            }

            [$kompre, $lama] = DB::transaction(function () use ($mahasiswa, $data, $berkas) {
                Mahasiswa::query()->whereKey($mahasiswa->id)->lockForUpdate()->first();
                $alasan = $this->alasanBlokir($mahasiswa);
                abort_if($alasan !== null, 403, (string) $alasan);

                $terakhir = $this->terakhir($mahasiswa);
                $isi = [
                    'judul' => $data['judul'],
                    'kbk_id' => $data['kbk_id'],
                    'status' => KomprePendaftaran::STATUS_DIAJUKAN,
                    'catatan_admin' => null,
                    ...$berkas,
                ];

                if ($terakhir?->status === KomprePendaftaran::STATUS_DITOLAK) {
                    $lama = [$terakhir->file_formulir, $terakhir->file_transkrip];
                    $terakhir->update($isi);

                    return [$terakhir, $lama];
                }

                $cakupan = $terakhir?->ulang_cakupan ?? KomprePendaftaran::CAKUPAN_KEDUANYA;

                return [$mahasiswa->kompre()->create([
                    ...$isi,
                    'percobaan' => ($terakhir?->percobaan ?? 0) + 1,
                    'cakupan' => $cakupan,
                    // Nilai klaster yang tidak diulang dibawa dari percobaan sebelumnya.
                    'nilai_klaster_1' => $cakupan === KomprePendaftaran::CAKUPAN_KLASTER_2 ? $terakhir->nilai_klaster_1 : null,
                    'nilai_klaster_2' => $cakupan === KomprePendaftaran::CAKUPAN_KLASTER_1 ? $terakhir->nilai_klaster_2 : null,
                ]), []];
            });
        } catch (Throwable $exception) {
            $disk->delete(array_values($berkas));
            throw $exception;
        }

        $disk->delete($lama);

        return $kompre;
    }

    /** Menyimpan nilai satu klaster dan menetapkan hasil begitu kedua nilai tersedia. */
    public function simpanNilai(KomprePendaftaran $kompre, int $klaster, float|string $nilai, ?string $catatan = null): void
    {
        DB::transaction(function () use ($kompre, $klaster, $nilai, $catatan) {
            $kompre = KomprePendaftaran::query()->whereKey($kompre->id)->lockForUpdate()->firstOrFail();
            abort_unless($kompre->status === KomprePendaftaran::STATUS_DIJADWALKAN, 403, 'Nilai hanya dapat diisi setelah ujian dijadwalkan dan sebelum hasil ditetapkan.');
            abort_if(today()->lt($kompre->tanggal), 403, 'Nilai baru dapat diisi mulai hari ujian.');
            abort_unless($kompre->mengujiKlaster($klaster), 403, "Klaster {$klaster} tidak diujikan pada percobaan ini.");

            $kompre->fill(["nilai_klaster_{$klaster}" => $nilai]);
            if ($klaster === 2) {
                $kompre->catatan_penguji = $catatan;
            }

            if ($kompre->nilai_klaster_1 !== null && $kompre->nilai_klaster_2 !== null) {
                $nilaiAkhir = round(((float) $kompre->nilai_klaster_1 + (float) $kompre->nilai_klaster_2) / 2, 3);
                $kompre->fill([
                    'nilai_akhir' => $nilaiAkhir,
                    'hasil' => $nilaiAkhir >= config('skripsi.kompre.nilai_lulus')
                        ? KomprePendaftaran::HASIL_LULUS
                        : KomprePendaftaran::HASIL_BELUM_LULUS,
                    'status' => KomprePendaftaran::STATUS_SELESAI,
                ]);
            }

            $kompre->save();
        });
    }
}
