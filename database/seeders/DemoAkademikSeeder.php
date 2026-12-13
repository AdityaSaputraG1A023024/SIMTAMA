<?php

namespace Database\Seeders;

use App\Models\BerkasMahasiswa;
use App\Models\Bimbingan;
use App\Models\HasilTahap;
use App\Models\JadwalPemberitahuan;
use App\Models\JadwalPendaftaran;
use App\Models\KomprePendaftaran;
use App\Models\PersyaratanBerkas;
use App\Models\ReviewUsulanSkripsi;
use App\Models\UsulanSkripsi;
use App\Models\User;
use App\Services\PenilaianTahapService;
use Database\Seeders\Concerns\MelengkapiPrasyarat;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DemoAkademikSeeder extends Seeder
{
    use MelengkapiPrasyarat;

    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();
        $koordinator = User::where('role', 'koordinator')->first();
        $dosen = User::where('role', 'dosen')->orderBy('id')->get()->values();
        $mahasiswaUsers = User::where('role', 'mahasiswa')->with('mahasiswa')->orderBy('id')->get()->values();

        if (!$admin || !$koordinator || $dosen->count() < 4 || $mahasiswaUsers->count() < 4) {
            $this->command?->warn('User demo belum lengkap. Skip DemoAkademikSeeder.');
            return;
        }

        Storage::disk('public')->makeDirectory('seeders/demo');

        [$dosen1, $dosen2, $dosen3, $dosen4] = [$dosen[0], $dosen[1], $dosen[2], $dosen[3]];
        $budi = $mahasiswaUsers[0]->mahasiswa;
        $ani = $mahasiswaUsers[1]->mahasiswa;
        $citra = $mahasiswaUsers[2]->mahasiswa;
        $dedi = $mahasiswaUsers[3]->mahasiswa;

        $this->pilihJalur($budi, 'reguler');
        $this->pilihJalur($ani, 'publikasi');
        $this->pilihJalur($citra, 'reguler');
        $this->pilihJalur($dedi, 'publikasi');

        $approvedUsulan = UsulanSkripsi::updateOrCreate(
            ['mahasiswa_id' => $budi->id],
            [
                'judul' => 'Sistem Monitoring Tugas Akhir Berbasis Web',
                'deskripsi' => 'Pengembangan sistem monitoring progres tugas akhir mahasiswa berbasis web yang terintegrasi dengan validasi berkas dan penjadwalan.',
                'kbk_id' => $dosen1->kbk_id,
                'jalur' => 'reguler',
                'status' => 'approved',
                'is_active' => true,
                'pembimbing_utama_id' => $dosen1->id,
                'pembimbing_pendamping_id' => $dosen2->id,
                'penguji_1_id' => $dosen3->id,
                'penguji_2_id' => $dosen4->id,
                'submitted_at' => now()->subDays(40),
                'approved_at' => now()->subDays(30),
                'team_assigned_at' => now()->subDays(29),
            ]
        );

        ReviewUsulanSkripsi::updateOrCreate(
            ['usulan_skripsi_id' => $approvedUsulan->id, 'reviewer_id' => $dosen3->id],
            [
                'assigned_by' => $koordinator->id,
                'status_review' => 'approved',
                'catatan_reviewer' => 'Topik layak dilanjutkan.',
                'assigned_at' => now()->subDays(35),
                'reviewed_at' => now()->subDays(33),
            ]
        );

        $underReviewUsulan = UsulanSkripsi::updateOrCreate(
            ['mahasiswa_id' => $citra->id],
            [
                'judul' => 'Analisis Sentimen Ulasan Layanan Akademik',
                'deskripsi' => 'Klasifikasi sentimen ulasan mahasiswa terhadap layanan akademik menggunakan pendekatan machine learning.',
                'kbk_id' => $dosen3->kbk_id ?? $dosen1->kbk_id,
                'jalur' => 'reguler',
                'status' => 'under_review',
                'is_active' => true,
                'submitted_at' => now()->subDays(6),
            ]
        );

        ReviewUsulanSkripsi::updateOrCreate(
            ['usulan_skripsi_id' => $underReviewUsulan->id, 'reviewer_id' => $dosen2->id],
            [
                'assigned_by' => $koordinator->id,
                'status_review' => 'assigned',
                'assigned_at' => now()->subDays(4),
            ]
        );

        UsulanSkripsi::updateOrCreate(
            ['mahasiswa_id' => $dedi->id],
            [
                'judul' => 'Aplikasi Penjadwalan Otomatis Seminar Mahasiswa',
                'deskripsi' => 'Rancang bangun aplikasi penjadwalan seminar mahasiswa dengan pengaturan ruang dan penguji.',
                'kbk_id' => $dosen4->kbk_id ?? $dosen1->kbk_id,
                'jalur' => 'publikasi',
                'status' => 'rejected',
                'is_active' => false,
                'submitted_at' => now()->subDays(12),
                'rejected_at' => now()->subDays(10),
                'alasan_penolakan' => 'Ruang lingkup penelitian masih terlalu luas.',
            ]
        );

        UsulanSkripsi::updateOrCreate(
            ['mahasiswa_id' => $ani->id],
            [
                'judul' => 'Dashboard Visualisasi Capaian Akademik Mahasiswa',
                'deskripsi' => 'Pengembangan dashboard visualisasi untuk memantau capaian akademik mahasiswa dan progres tugas akhir.',
                'kbk_id' => $dosen1->kbk_id,
                'jalur' => 'publikasi',
                'status' => 'approved',
                'is_active' => true,
                'pembimbing_utama_id' => $dosen1->id,
                'pembimbing_pendamping_id' => $dosen3->id,
                'penguji_1_id' => $dosen2->id,
                'penguji_2_id' => $dosen4->id,
                'submitted_at' => now()->subMonths(8),
                'approved_at' => now()->subMonths(7),
                'team_assigned_at' => now()->subMonths(7),
            ]
        );

        $this->lengkapiDataAkademik($budi);
        $this->lengkapiBimbingan($approvedUsulan, now()->subDays(1));
        $this->seedBimbingan($approvedUsulan, $budi->id, $dosen1->id, $dosen2->id);
        $this->seedSempro($approvedUsulan, $budi->id, [$dosen1, $dosen2, $dosen3, $dosen4], $admin);
        $this->seedEvaluasiPublikasi($ani->id, $admin);

        // Tugas penilaian biasanya dibuat saat admin menyimpan jadwal.
        JadwalPendaftaran::where('status', JadwalPendaftaran::STATUS_DONE)
            ->whereIn('mahasiswa_id', [$budi->id, $ani->id])
            ->get()
            ->each(fn (JadwalPendaftaran $jadwal) => app(PenilaianTahapService::class)->createAssignmentsFromJadwal($jadwal));
    }

    private function seedBimbingan(UsulanSkripsi $usulan, int $mahasiswaId, int $puId, int $ppId): void
    {
        Bimbingan::updateOrCreate(
            ['usulan_skripsi_id' => $usulan->id, 'topik' => 'Pembahasan bab 1 dan 2'],
            [
                'mahasiswa_id' => $mahasiswaId,
                'dosen_id' => $puId,
                'jenis_pembimbing' => 'PU',
                'tanggal_bimbingan' => now()->subDays(18)->toDateString(),
                'hasil_bimbingan' => 'Perbaiki latar belakang dan rumusan masalah.',
                'status' => 'approved',
                'catatan_dosen' => 'Sudah cukup baik untuk dilanjutkan.',
                'verified_at' => now()->subDays(17),
            ]
        );

        Bimbingan::updateOrCreate(
            ['usulan_skripsi_id' => $usulan->id, 'topik' => 'Revisi metodologi penelitian'],
            [
                'mahasiswa_id' => $mahasiswaId,
                'dosen_id' => $ppId,
                'jenis_pembimbing' => 'PP',
                'tanggal_bimbingan' => now()->subDays(9)->toDateString(),
                'hasil_bimbingan' => 'Tambahkan skenario pengujian dan definisi metrik.',
                'status' => 'pending',
            ]
        );
    }

    private function seedSempro(UsulanSkripsi $usulan, int $mahasiswaId, array $dosenTim, User $admin): void
    {
        $semproNames = PersyaratanBerkasSeeder::namesForStage('sempro');

        foreach ($semproNames as $index => $name) {
            $filePath = $this->storeDummyPdf("seeders/demo/sempro-{$mahasiswaId}-".($index + 1).".pdf", $name);
            $this->upsertBerkasDemo($mahasiswaId, $usulan, 'sempro', $name, $filePath, 'approved', now()->subDays(24), now()->subDays(22), 'Lengkap');
        }

        $semproJadwal = JadwalPendaftaran::updateOrCreate(
            [
                'mahasiswa_id' => $mahasiswaId,
                'usulan_skripsi_id' => $usulan->id,
                'jenis' => 'sempro',
            ],
            [
                'status' => 'done',
                'tanggal' => now()->addDays(4)->toDateString(),
                'jam_mulai' => now()->setTime(8, 0),
                'jam_selesai' => now()->setTime(10, 0),
                'ruang' => 'Ruang Seminar 1',
                'pembimbing_utama' => $dosenTim[0]->name,
                'pembimbing_pendamping' => $dosenTim[1]->name,
                'penguji_1' => $dosenTim[2]->name,
                'penguji_2' => $dosenTim[3]->name,
                'scheduled_at' => now()->subDays(20),
            ]
        );

        DB::table('jadwal_pendaftaran_log')->updateOrInsert(
            ['jadwal_pendaftaran_id' => $semproJadwal->id, 'changed_by' => $admin->id],
            [
                'old_tanggal' => null,
                'old_jam_mulai' => null,
                'old_jam_selesai' => null,
                'old_ruang' => null,
                'new_tanggal' => now()->addDays(4)->toDateString(),
                'new_jam_mulai' => '08:00:00',
                'new_jam_selesai' => '10:00:00',
                'new_ruang' => 'Ruang Seminar 1',
                'created_at' => now(),
            ]
        );

        $notifyUserIds = [
            $usulan->mahasiswa->user_id,
            $usulan->pembimbing_utama_id,
            $usulan->pembimbing_pendamping_id,
            $usulan->penguji_1_id,
            $usulan->penguji_2_id,
        ];

        foreach (array_unique(array_filter($notifyUserIds)) as $userId) {
            JadwalPemberitahuan::updateOrCreate(
                ['user_id' => $userId, 'jadwal_pendaftaran_id' => $semproJadwal->id],
                ['jenis' => 'new', 'read_at' => null]
            );
        }
    }

    private function seedEvaluasiPublikasi(int $mahasiswaId, User $admin): void
    {
        $usulan = UsulanSkripsi::where('mahasiswa_id', $mahasiswaId)->first();

        if (!$usulan) {
            return;
        }

        $this->seedSyaratSidangPublikasi($usulan);

        $jadwal = JadwalPendaftaran::updateOrCreate(
            [
                'mahasiswa_id' => $mahasiswaId,
                'usulan_skripsi_id' => $usulan->id,
                'jenis' => 'evaluasi_publikasi',
            ],
            [
                'status' => 'done',
                'tanggal' => now()->addDays(10)->toDateString(),
                'jam_mulai' => now()->setTime(10, 0),
                'jam_selesai' => now()->setTime(12, 0),
                'ruang' => 'Ruang Sidang 2',
                'pembimbing_utama' => $usulan->pembimbingUtama?->name,
                'pembimbing_pendamping' => $usulan->pembimbingPendamping?->name,
                'penguji_1' => $usulan->penguji1?->name,
                'penguji_2' => $usulan->penguji2?->name,
                'scheduled_at' => now()->subDays(5),
            ]
        );

        DB::table('jadwal_pendaftaran_log')->updateOrInsert(
            ['jadwal_pendaftaran_id' => $jadwal->id, 'changed_by' => $admin->id],
            [
                'old_tanggal' => null,
                'old_jam_mulai' => null,
                'old_jam_selesai' => null,
                'old_ruang' => null,
                'new_tanggal' => now()->addDays(10)->toDateString(),
                'new_jam_mulai' => '10:00:00',
                'new_jam_selesai' => '12:00:00',
                'new_ruang' => 'Ruang Sidang 2',
                'created_at' => now(),
            ]
        );

        $berkasNames = PersyaratanBerkasSeeder::namesForStage('evaluasi_publikasi');

        foreach ($berkasNames as $index => $name) {
            $filePath = $this->storeDummyPdf("seeders/demo/evaluasi-publikasi-{$mahasiswaId}-".($index + 1).".pdf", $name);
            $this->upsertBerkasDemo(
                $mahasiswaId,
                $usulan,
                'evaluasi_publikasi',
                $name,
                $filePath,
                'approved',
                now()->subDays(7),
                now()->subDays(6),
                'Valid untuk sidang publikasi'
            );
        }
    }

    /** Lulus Sempro 4 bulan lalu, lulus Kompre, dan bimbingan lengkap sesudah Sempro. */
    private function seedSyaratSidangPublikasi(UsulanSkripsi $usulan): void
    {
        $sempro = now()->subMonths(4);

        JadwalPendaftaran::updateOrCreate(
            ['mahasiswa_id' => $usulan->mahasiswa_id, 'usulan_skripsi_id' => $usulan->id, 'jenis' => 'sempro'],
            [
                'status' => JadwalPendaftaran::STATUS_SCHEDULED,
                'status_penilaian' => JadwalPendaftaran::PENILAIAN_SELESAI,
                'tanggal' => $sempro->toDateString(),
                'jam_mulai' => '08:00',
                'jam_selesai' => '10:00',
                'ruang' => 'Ruang Seminar 1',
                'scheduled_at' => $sempro->copy()->subDays(7),
            ],
        );

        // Tanpa keputusan revisi, supaya sidang langsung terbuka.
        HasilTahap::updateOrCreate(
            ['usulan_skripsi_id' => $usulan->id, 'tahap' => 'sempro', 'percobaan_ke' => 1],
            ['status' => 'lulus', 'ditentukan_oleh' => $usulan->penguji_1_id, 'catatan' => 'Data contoh.'],
        );

        $usulan->mahasiswa->kompre()->updateOrCreate(['percobaan' => 1], [
            'judul' => $usulan->judul,
            'kbk_id' => $usulan->kbk_id,
            'file_formulir' => 'seeders/demo/formulir-kompre.pdf',
            'file_transkrip' => 'seeders/demo/transkrip-kompre.pdf',
            'status' => KomprePendaftaran::STATUS_SELESAI,
            'nilai_klaster_1' => 82,
            'nilai_klaster_2' => 78,
            'nilai_akhir' => 80,
            'hasil' => KomprePendaftaran::HASIL_LULUS,
        ]);

        $this->lengkapiDataAkademik($usulan->mahasiswa);
        $this->lengkapiBimbingan($usulan, now()->subDays(15));
    }

    private function upsertBerkasDemo(
        int $mahasiswaId,
        UsulanSkripsi $usulan,
        string $jenisBerkas,
        string $namaBerkas,
        string $filePath,
        string $status,
        ?\DateTimeInterface $uploadedAt,
        ?\DateTimeInterface $validatedAt,
        ?string $catatanAdmin
    ): void {
        $requirement = PersyaratanBerkas::query()
            ->where('tahap', $jenisBerkas)
            ->where('nama', $namaBerkas)
            ->first();

        BerkasMahasiswa::updateOrCreate(
            [
                'mahasiswa_id' => $mahasiswaId,
                'usulan_skripsi_id' => $usulan->id,
                'jenis_berkas' => $jenisBerkas,
                'nama_berkas' => $namaBerkas,
            ],
            [
                'persyaratan_berkas_id' => $requirement?->id,
                'file_path' => $filePath,
                'file_name' => basename($filePath),
                'file_size' => Storage::disk('public')->size($filePath),
                'status' => $status,
                'uploaded_at' => $uploadedAt,
                'validated_at' => $validatedAt,
                'catatan_admin' => $catatanAdmin,
            ]
        );
    }

    private function storeDummyPdf(string $path, string $label): string
    {
        $safeLabel = str_replace(['(', ')'], ['[', ']'], $label);
        $content = <<<PDF
%PDF-1.4
1 0 obj
<< /Type /Catalog /Pages 2 0 R >>
endobj
2 0 obj
<< /Type /Pages /Count 1 /Kids [3 0 R] >>
endobj
3 0 obj
<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 144] /Contents 4 0 R >>
endobj
4 0 obj
<< /Length 44 >>
stream
BT
/F1 12 Tf
20 100 Td
($safeLabel) Tj
ET
endstream
endobj
xref
0 5
0000000000 65535 f 
0000000010 00000 n 
0000000060 00000 n 
0000000117 00000 n 
0000000203 00000 n 
trailer
<< /Root 1 0 R /Size 5 >>
startxref
297
%%EOF
PDF;

        Storage::disk('public')->put($path, $content);

        return $path;
    }
}
