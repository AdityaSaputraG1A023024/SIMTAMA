<?php

namespace Database\Seeders;

use App\Models\BerkasMahasiswa;
use App\Models\Bimbingan;
use App\Models\HasilTahap;
use App\Models\JadwalPendaftaran;
use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\PenilaianTahap;
use App\Models\PersyaratanBerkas;
use App\Models\UsulanSkripsi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ScenarioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Resolve deterministic master data
        $dosenList = User::where('role', 'dosen')->orderBy('id')->limit(4)->get();
        $mahasiswaList = User::where('role', 'mahasiswa')->with('mahasiswa')->orderBy('id')->limit(4)->get();
        $admin = User::where('role', 'admin')->first();

        // Validate data exists
        if ($dosenList->count() < 4 || $mahasiswaList->count() < 4 || !$admin) {
            $this->command?->warn('❌ Insufficient master data for ScenarioSeeder. Need 4 dosen, 4 mahasiswa, and 1 admin.');
            return;
        }

        // Extract deterministic references
        [$dosen1, $dosen2, $dosen3, $dosen4] = [$dosenList[0], $dosenList[1], $dosenList[2], $dosenList[3]];
        [$mhs1, $mhs2, $mhs3, $mhs4] = [
            $mahasiswaList[0]->mahasiswa,
            $mahasiswaList[1]->mahasiswa,
            $mahasiswaList[2]->mahasiswa,
            $mahasiswaList[3]->mahasiswa,
        ];

        // Resolve one KBK per scenario (reuse dosen KBK or default to first)
        $kbkList = KBK::orderBy('id')->limit(4)->get();
        [$kbk1, $kbk2, $kbk3, $kbk4] = [
            $kbkList[0] ?? KBK::first(),
            $kbkList[1] ?? KBK::first(),
            $kbkList[2] ?? KBK::first(),
            $kbkList[3] ?? KBK::first(),
        ];

        // Seed four deterministic scenarios
        $this->seedFailedSemproResetScenario($mhs1, $dosen1, $dosen2, $dosen3, $dosen4, $kbk1, $admin);
        $this->seedReadyForValidationScenario($mhs2, $kbk2);
        $this->seedReadyForSchedulingScenario($mhs3, $dosen1, $dosen2, $dosen3, $dosen4, $kbk3);
        $this->seedFailedSidangTwiceResetScenario($mhs4, $dosen1, $dosen2, $dosen3, $dosen4, $kbk4, $admin);

        $this->command?->info('✅ ScenarioSeeder completed successfully.');
    }

    /**
     * Scenario 1: Failed Sempro Reset
     * Old usulan cancelled with sempro_gagal, inactive.
     * New usulan draft, active.
     * Old usulan has full team, sempro berkas, jadwal, and penilaian.
     * New usulan is skeleton.
     */
    private function seedFailedSemproResetScenario(
        Mahasiswa $mahasiswa,
        User $dosen1,
        User $dosen2,
        User $dosen3,
        User $dosen4,
        KBK $kbk,
        User $admin
    ): void {
        DB::transaction(function () use ($mahasiswa, $dosen1, $dosen2, $dosen3, $dosen4, $kbk, $admin) {
            $this->deactivateExistingUsulan($mahasiswa);

            // Create old cancelled usulan with sempro_gagal restart reason
            $oldUsulan = $this->createUsulan(
                mahasiswa: $mahasiswa,
                judul: 'Sistem Informasi Manajemen Proyek [FAILED SEMPRO]',
                kbk: $kbk,
                status: 'cancelled',
                isActive: false,
                restartReasonCode: 'sempro_gagal',
                restartReadyAt: now(),
                pembimbingUtama: $dosen1,
                pembimbingPendamping: $dosen2,
                penguji1: $dosen3,
                penguji2: $dosen4,
                submittedAt: now()->subDays(50),
                approvedAt: now()->subDays(40),
                teamAssignedAt: now()->subDays(39)
            );

            // Create sempro berkas (approved)
            $berkasNames = PersyaratanBerkasSeeder::namesForStage('sempro');

            foreach ($berkasNames as $index => $name) {
                $this->createBerkas(
                    mahasiswa: $mahasiswa,
                    usulan: $oldUsulan,
                    jenisBerkas: 'sempro',
                    namaBerkas: $name,
                    status: 'approved',
                    uploadedAt: now()->subDays(30),
                    validatedAt: now()->subDays(28)
                );
            }

            // Create sempro jadwal with completed status
            $semproJadwal = $this->createJadwal(
                mahasiswa: $mahasiswa,
                usulan: $oldUsulan,
                jenis: 'sempro',
                status: 'done',
                tanggal: now()->subDays(15),
                jamMulai: '08:00:00',
                jamSelesai: '10:00:00',
                ruang: 'Ruang Seminar 1',
                pembimbingUtamaName: $dosen1->name,
                pembimbingPendampingName: $dosen2->name,
                penguji1Name: $dosen3->name,
                penguji2Name: $dosen4->name,
                scheduledAt: now()->subDays(18)
            );

            // Create penilaian_tahap records representing failed sempro outcome
            // Pembimbing Utama: gagal
            $this->createPenilaian(
                usulan: $oldUsulan,
                jadwal: $semproJadwal,
                tahap: 'sempro',
                dosen: $dosen1,
                peran: 'pembimbing_utama',
                status: 'gagal',
                submittedAt: now()->subDays(14)
            );

            // Pembimbing Pendamping: gagal
            $this->createPenilaian(
                usulan: $oldUsulan,
                jadwal: $semproJadwal,
                tahap: 'sempro',
                dosen: $dosen2,
                peran: 'pembimbing_pendamping',
                status: 'gagal',
                submittedAt: now()->subDays(14)
            );

            // Penguji 1: gagal (decision maker)
            $this->createPenilaian(
                usulan: $oldUsulan,
                jadwal: $semproJadwal,
                tahap: 'sempro',
                dosen: $dosen3,
                peran: 'penguji_1',
                status: 'gagal',
                submittedAt: now()->subDays(13)
            );

            // Penguji 2: gagal
            $this->createPenilaian(
                usulan: $oldUsulan,
                jadwal: $semproJadwal,
                tahap: 'sempro',
                dosen: $dosen4,
                peran: 'penguji_2',
                status: 'gagal',
                submittedAt: now()->subDays(13)
            );

            // Create HasilTahap record marking failed sempro
            HasilTahap::updateOrCreate(
                [
                    'usulan_skripsi_id' => $oldUsulan->id,
                    'tahap' => 'sempro',
                    'percobaan_ke' => 1,
                ],
                [
                    'status' => 'gagal',
                    'ditentukan_oleh' => $dosen3->id,
                    'catatan' => 'Sempro dinyatakan gagal oleh tim penguji.',
                ]
            );

            // Create minimal bimbingan for old usulan
            $this->createBimbingan(
                usulan: $oldUsulan,
                mahasiswa: $mahasiswa,
                dosen: $dosen1,
                jenisPembimbing: 'PU',
                topik: 'Diskusi awal usulan',
                tanggalBimbingan: now()->subDays(45),
                hasilBimbingan: 'Sempro akan dilaksanakan minggu depan.',
                status: 'approved'
            );

            // Create new draft usulan (skeleton, only active usulan)
            $this->createUsulan(
                mahasiswa: $mahasiswa,
                judul: 'Sistem Informasi Manajemen Proyek [RESUBMISSION]',
                kbk: $kbk,
                status: 'draft',
                isActive: true
            );

            // Assert only new usulan is active
            $this->assertSingleActiveUsulan($mahasiswa);
        });
    }

    /**
     * Scenario 2: Ready for Validation
     * Active usulan with submitted status.
     * Attached pending berkas records.
     * No jadwal, no penilaian, no bimbingan.
     */
    private function seedReadyForValidationScenario(Mahasiswa $mahasiswa, KBK $kbk): void
    {
        DB::transaction(function () use ($mahasiswa, $kbk) {
            $this->deactivateExistingUsulan($mahasiswa);

            // Create active submitted usulan
            $usulan = $this->createUsulan(
                mahasiswa: $mahasiswa,
                judul: 'Aplikasi E-Learning Adaptif dengan Machine Learning',
                kbk: $kbk,
                status: 'submitted',
                isActive: true,
                submittedAt: now()->subDays(3)
            );

            // Create pending berkas records for sempro stage
            $berkasNames = PersyaratanBerkasSeeder::namesForStage('sempro');

            foreach ($berkasNames as $name) {
                $this->createBerkas(
                    mahasiswa: $mahasiswa,
                    usulan: $usulan,
                    jenisBerkas: 'sempro',
                    namaBerkas: $name,
                    status: 'pending',
                    uploadedAt: now()->subDays(2)
                );
            }

            // Assert only this usulan is active
            $this->assertSingleActiveUsulan($mahasiswa);
        });
    }

    /**
     * Scenario 3: Ready for Scheduling
     * Active approved usulan with full team assigned.
     * Attached approved sempro berkas.
     * No jadwal created yet.
     * Optional: minimal bimbingan pointing to active usulan.
     */
    private function seedReadyForSchedulingScenario(
        Mahasiswa $mahasiswa,
        User $dosen1,
        User $dosen2,
        User $dosen3,
        User $dosen4,
        KBK $kbk
    ): void {
        DB::transaction(function () use ($mahasiswa, $dosen1, $dosen2, $dosen3, $dosen4, $kbk) {
            $this->deactivateExistingUsulan($mahasiswa);

            // Create approved usulan with full team
            $usulan = $this->createUsulan(
                mahasiswa: $mahasiswa,
                judul: 'Sistem Keamanan Biometrik Terintegrasi IoT',
                kbk: $kbk,
                status: 'approved',
                isActive: true,
                pembimbingUtama: $dosen1,
                pembimbingPendamping: $dosen2,
                penguji1: $dosen3,
                penguji2: $dosen4,
                submittedAt: now()->subDays(20),
                approvedAt: now()->subDays(10),
                teamAssignedAt: now()->subDays(9)
            );

            // Create approved sempro berkas
            $berkasNames = PersyaratanBerkasSeeder::namesForStage('sempro');

            foreach ($berkasNames as $name) {
                $this->createBerkas(
                    mahasiswa: $mahasiswa,
                    usulan: $usulan,
                    jenisBerkas: 'sempro',
                    namaBerkas: $name,
                    status: 'approved',
                    uploadedAt: now()->subDays(12),
                    validatedAt: now()->subDays(11)
                );
            }

            // Optional: add minimal bimbingan for UI coverage
            $this->createBimbingan(
                usulan: $usulan,
                mahasiswa: $mahasiswa,
                dosen: $dosen1,
                jenisPembimbing: 'PU',
                topik: 'Perbaikan proposal berdasarkan masukan dosen PA',
                tanggalBimbingan: now()->subDays(11),
                hasilBimbingan: 'Proposal sudah siap untuk sempro. Tim sudah ditugaskan.',
                status: 'approved'
            );

            // Assert only this usulan is active
            $this->assertSingleActiveUsulan($mahasiswa);
        });
    }

    /**
     * Scenario 4: Sidang Failed Twice Reset
     * Old usulan cancelled with sidang_gagal_dua_kali, inactive.
     * Old usulan has sidang jadwal(s) and sidang penilaian records.
     * HasilTahap records showing two failed attempts.
     * New usulan draft, active, skeleton.
     */
    private function seedFailedSidangTwiceResetScenario(
        Mahasiswa $mahasiswa,
        User $dosen1,
        User $dosen2,
        User $dosen3,
        User $dosen4,
        KBK $kbk,
        User $admin
    ): void {
        DB::transaction(function () use ($mahasiswa, $dosen1, $dosen2, $dosen3, $dosen4, $kbk, $admin) {
            $this->deactivateExistingUsulan($mahasiswa);

            // Create old cancelled usulan with sidang_gagal_dua_kali
            $oldUsulan = $this->createUsulan(
                mahasiswa: $mahasiswa,
                judul: 'Platform Kolaborasi Penelitian Akademik [FAILED SIDANG]',
                kbk: $kbk,
                status: 'cancelled',
                isActive: false,
                restartReasonCode: 'sidang_gagal_dua_kali',
                restartReadyAt: now(),
                pembimbingUtama: $dosen1,
                pembimbingPendamping: $dosen2,
                penguji1: $dosen3,
                penguji2: $dosen4,
                submittedAt: now()->subDays(100),
                approvedAt: now()->subDays(90),
                teamAssignedAt: now()->subDays(89)
            );

            // Create sidang berkas for old usulan
            $sidangBerkasNames = PersyaratanBerkasSeeder::namesForStage('sidang');

            foreach ($sidangBerkasNames as $name) {
                $this->createBerkas(
                    mahasiswa: $mahasiswa,
                    usulan: $oldUsulan,
                    jenisBerkas: 'sidang',
                    namaBerkas: $name,
                    status: 'approved',
                    uploadedAt: now()->subDays(60),
                    validatedAt: now()->subDays(58)
                );
            }

            // Create sidang jadwal for old usulan
            $sidangJadwal = $this->createJadwal(
                mahasiswa: $mahasiswa,
                usulan: $oldUsulan,
                jenis: 'sidang',
                status: 'done',
                tanggal: now()->subDays(30),
                jamMulai: '09:00:00',
                jamSelesai: '11:00:00',
                ruang: 'Ruang Sidang Utama',
                pembimbingUtamaName: $dosen1->name,
                pembimbingPendampingName: $dosen2->name,
                penguji1Name: $dosen3->name,
                penguji2Name: $dosen4->name,
                scheduledAt: now()->subDays(35)
            );

            // Create penilaian_tahap records for first sidang attempt (failed)
            $this->createPenilaian(
                usulan: $oldUsulan,
                jadwal: $sidangJadwal,
                tahap: 'sidang',
                dosen: $dosen1,
                peran: 'pembimbing_utama',
                status: 'gagal',
                submittedAt: now()->subDays(29)
            );

            $this->createPenilaian(
                usulan: $oldUsulan,
                jadwal: $sidangJadwal,
                tahap: 'sidang',
                dosen: $dosen2,
                peran: 'pembimbing_pendamping',
                status: 'gagal',
                submittedAt: now()->subDays(29)
            );

            $this->createPenilaian(
                usulan: $oldUsulan,
                jadwal: $sidangJadwal,
                tahap: 'sidang',
                dosen: $dosen3,
                peran: 'penguji_1',
                status: 'gagal',
                submittedAt: now()->subDays(28)
            );

            $this->createPenilaian(
                usulan: $oldUsulan,
                jadwal: $sidangJadwal,
                tahap: 'sidang',
                dosen: $dosen4,
                peran: 'penguji_2',
                status: 'gagal',
                submittedAt: now()->subDays(28)
            );

            // Create HasilTahap records for two failed attempts
            HasilTahap::updateOrCreate(
                [
                    'usulan_skripsi_id' => $oldUsulan->id,
                    'tahap' => 'sidang',
                    'percobaan_ke' => 1,
                ],
                [
                    'status' => 'gagal',
                    'ditentukan_oleh' => $dosen3->id,
                    'catatan' => 'Sidang pertama dinyatakan gagal. Perlu revisi besar-besaran.',
                ]
            );

            HasilTahap::updateOrCreate(
                [
                    'usulan_skripsi_id' => $oldUsulan->id,
                    'tahap' => 'sidang',
                    'percobaan_ke' => 2,
                ],
                [
                    'status' => 'gagal',
                    'ditentukan_oleh' => $dosen3->id,
                    'catatan' => 'Sidang kedua masih belum memenuhi standar. Harus dimulai ulang.',
                ]
            );

            // Create minimal bimbingan for old usulan
            $this->createBimbingan(
                usulan: $oldUsulan,
                mahasiswa: $mahasiswa,
                dosen: $dosen1,
                jenisPembimbing: 'PU',
                topik: 'Diskusi hasil sidang',
                tanggalBimbingan: now()->subDays(25),
                hasilBimbingan: 'Revisi skripsi berdasarkan masukan sidang.',
                status: 'approved'
            );

            // Create new draft usulan (skeleton)
            $this->createUsulan(
                mahasiswa: $mahasiswa,
                judul: 'Platform Kolaborasi Penelitian Akademik [RESUBMISSION]',
                kbk: $kbk,
                status: 'draft',
                isActive: true
            );

            // Assert only new usulan is active
            $this->assertSingleActiveUsulan($mahasiswa);
        });
    }

    /**
     * Helper: Create usulan with deterministic lookup
     */
    private function createUsulan(
        Mahasiswa $mahasiswa,
        string $judul,
        KBK $kbk,
        string $status = 'draft',
        bool $isActive = true,
        ?string $restartReasonCode = null,
        ?\DateTimeInterface $restartReadyAt = null,
        ?User $pembimbingUtama = null,
        ?User $pembimbingPendamping = null,
        ?User $penguji1 = null,
        ?User $penguji2 = null,
        ?\DateTimeInterface $submittedAt = null,
        ?\DateTimeInterface $approvedAt = null,
        ?\DateTimeInterface $teamAssignedAt = null,
    ): UsulanSkripsi {
        return UsulanSkripsi::updateOrCreate(
            [
                'mahasiswa_id' => $mahasiswa->id,
                'judul' => $judul,
            ],
            [
                'deskripsi' => 'Auto-generated scenario seeder description for testing.',
                'kbk_id' => $kbk->id,
                'jalur' => 'reguler',
                'status' => $status,
                'is_active' => $isActive,
                'restart_reason_code' => $restartReasonCode,
                'restart_ready_at' => $restartReadyAt,
                'pembimbing_utama_id' => $pembimbingUtama?->id,
                'pembimbing_pendamping_id' => $pembimbingPendamping?->id,
                'penguji_1_id' => $penguji1?->id,
                'penguji_2_id' => $penguji2?->id,
                'submitted_at' => $submittedAt,
                'approved_at' => $approvedAt,
                'team_assigned_at' => $teamAssignedAt,
            ]
        );
    }

    /**
     * Helper: Create berkas with deterministic lookup
     */
    private function createBerkas(
        Mahasiswa $mahasiswa,
        UsulanSkripsi $usulan,
        string $jenisBerkas,
        string $namaBerkas,
        string $status = 'pending',
        ?\DateTimeInterface $uploadedAt = null,
        ?\DateTimeInterface $validatedAt = null,
    ): BerkasMahasiswa {
        $requirement = PersyaratanBerkas::query()
            ->where('tahap', $jenisBerkas)
            ->where('nama', $namaBerkas)
            ->first();

        return BerkasMahasiswa::updateOrCreate(
            [
                'mahasiswa_id' => $mahasiswa->id,
                'usulan_skripsi_id' => $usulan->id,
                'jenis_berkas' => $jenisBerkas,
                'nama_berkas' => $namaBerkas,
            ],
            [
                'persyaratan_berkas_id' => $requirement?->id,
                'file_path' => "seeders/scenario/{$usulan->id}/{$jenisBerkas}-{$namaBerkas}.pdf",
                'file_name' => "{$namaBerkas}.pdf",
                'file_size' => 1024 * 100, // 100KB dummy
                'status' => $status,
                'uploaded_at' => $uploadedAt ?? now(),
                'validated_at' => $validatedAt,
            ]
        );
    }

    /**
     * Helper: Create jadwal pendaftaran with deterministic lookup
     */
    private function createJadwal(
        Mahasiswa $mahasiswa,
        UsulanSkripsi $usulan,
        string $jenis,
        string $status = 'pending',
        ?\DateTimeInterface $tanggal = null,
        ?string $jamMulai = null,
        ?string $jamSelesai = null,
        ?string $ruang = null,
        ?string $pembimbingUtamaName = null,
        ?string $pembimbingPendampingName = null,
        ?string $penguji1Name = null,
        ?string $penguji2Name = null,
        ?\DateTimeInterface $scheduledAt = null,
    ): JadwalPendaftaran {
        return JadwalPendaftaran::updateOrCreate(
            [
                'mahasiswa_id' => $mahasiswa->id,
                'usulan_skripsi_id' => $usulan->id,
                'jenis' => $jenis,
            ],
            [
                'status' => $status,
                'tanggal' => $tanggal ?? now()->addDays(7),
                'jam_mulai' => $jamMulai ? now()->setTimeFromTimeString($jamMulai) : now()->setTime(8, 0),
                'jam_selesai' => $jamSelesai ? now()->setTimeFromTimeString($jamSelesai) : now()->setTime(10, 0),
                'ruang' => $ruang ?? 'TBA',
                'pembimbing_utama' => $pembimbingUtamaName,
                'pembimbing_pendamping' => $pembimbingPendampingName,
                'penguji_1' => $penguji1Name,
                'penguji_2' => $penguji2Name,
                'scheduled_at' => $scheduledAt,
                'status_penilaian' => 'belum_dinilai',
            ]
        );
    }

    /**
     * Helper: Create penilaian tahap with deterministic lookup
     */
    private function createPenilaian(
        UsulanSkripsi $usulan,
        ?JadwalPendaftaran $jadwal,
        string $tahap,
        User $dosen,
        string $peran,
        ?string $status = null,
        ?\DateTimeInterface $submittedAt = null,
        ?string $catatan = null,
    ): PenilaianTahap {
        return PenilaianTahap::updateOrCreate(
            [
                'usulan_skripsi_id' => $usulan->id,
                'tahap' => $tahap,
                'dosen_id' => $dosen->id,
            ],
            [
                'created_from_jadwal_id' => $jadwal?->id,
                'peran' => $peran,
                'status' => $status,
                'submitted_at' => $submittedAt,
                'catatan' => $catatan ?? 'Auto-seeded penilaian for scenario testing.',
                'is_locked' => false,
            ]
        );
    }

    /**
     * Helper: Create bimbingan with deterministic lookup
     */
    private function createBimbingan(
        UsulanSkripsi $usulan,
        Mahasiswa $mahasiswa,
        User $dosen,
        string $jenisPembimbing,
        string $topik,
        ?\DateTimeInterface $tanggalBimbingan = null,
        ?string $hasilBimbingan = null,
        string $status = 'pending',
    ): Bimbingan {
        return Bimbingan::updateOrCreate(
            [
                'usulan_skripsi_id' => $usulan->id,
                'dosen_id' => $dosen->id,
                'topik' => $topik,
            ],
            [
                'mahasiswa_id' => $mahasiswa->id,
                'jenis_pembimbing' => $jenisPembimbing,
                'tanggal_bimbingan' => $tanggalBimbingan ?? now(),
                'hasil_bimbingan' => $hasilBimbingan ?? 'Bimbingan rutin.',
                'status' => $status,
            ]
        );
    }

    /**
     * Helper: Assert single active usulan per mahasiswa
     * Ensures data integrity after seeding.
     */
    private function assertSingleActiveUsulan(Mahasiswa $mahasiswa): void
    {
        $activeCount = UsulanSkripsi::where('mahasiswa_id', $mahasiswa->id)
            ->where('is_active', true)
            ->count();

        if ($activeCount !== 1) {
            throw new \RuntimeException(
                "Assertion failed: Mahasiswa {$mahasiswa->id} has {$activeCount} active usulan, expected 1."
            );
        }
    }

    /**
     * Scenario data should always end with exactly one active usulan.
     * This keeps the seeder stable even if demo seeders already created active rows.
     */
    private function deactivateExistingUsulan(Mahasiswa $mahasiswa): void
    {
        UsulanSkripsi::where('mahasiswa_id', $mahasiswa->id)
            ->where('is_active', true)
            ->update(['is_active' => false]);
    }
}
