<?php

namespace Tests\Feature\Dosen;

use App\Models\BerkasMahasiswa;
use App\Models\HasilTahap;
use App\Models\JadwalPendaftaran;
use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\PenilaianTahap;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenilaianTahapSemproTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_schedule_creation_generates_four_sempro_evaluators(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $context = $this->createSemproContext();

        $this->actingAs($admin)->post(route('admin.penjadwalan.sempro.update', $context['mahasiswa']), [
            'tanggal' => '2026-05-02',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'ruang' => 'Ruang Sempro',
            'status' => JadwalPendaftaran::STATUS_DONE,
        ])->assertRedirect(route('admin.penjadwalan.sempro.index'));

        $jadwal = JadwalPendaftaran::query()->firstOrFail();
        $penilaian = PenilaianTahap::query()
            ->where('created_from_jadwal_id', $jadwal->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(4, $penilaian);
        $this->assertEqualsCanonicalizing([
            PenilaianTahap::ROLE_PEMBIMBING_UTAMA,
            PenilaianTahap::ROLE_PEMBIMBING_PENDAMPING,
            PenilaianTahap::ROLE_PENGUJI_1,
            PenilaianTahap::ROLE_PENGUJI_2,
        ], $penilaian->pluck('peran')->all());
    }

    public function test_all_four_sempro_evaluators_can_submit_their_own_assessment(): void
    {
        $context = $this->createScheduledSemproContext();

        foreach ([
            $context['pembimbing_utama'],
            $context['pembimbing_pendamping'],
            $context['penguji_1'],
            $context['penguji_2'],
        ] as $dosen) {
            $this->actingAs($dosen)
                ->put(route('dosen.penilaian-tahap.update', ['tahap' => 'sempro', 'usulan' => $context['usulan']]), [
                    'status' => 'lulus',
                    'catatan' => 'Catatan untuk ' . $dosen->name,
                ])
                ->assertRedirect();
        }

        $this->assertDatabaseCount('penilaian_tahap', 4);
        $this->assertSame(4, PenilaianTahap::query()->whereNotNull('submitted_at')->count());
    }

    public function test_penguji_satu_cannot_finalize_sempro_until_all_four_submit_and_conflict_requires_note(): void
    {
        $context = $this->createScheduledSemproContext();

        foreach ([
            [$context['pembimbing_utama'], 'lulus'],
            [$context['pembimbing_pendamping'], 'gagal'],
            [$context['penguji_2'], 'lulus'],
        ] as [$dosen, $status]) {
            $this->actingAs($dosen)
                ->put(route('dosen.penilaian-tahap.update', ['tahap' => 'sempro', 'usulan' => $context['usulan']]), [
                    'status' => $status,
                    'catatan' => 'Catatan ' . $dosen->name,
                ])
                ->assertRedirect();
        }

        $this->actingAs($context['penguji_1'])
            ->post(route('dosen.hasil-tahap.store', ['tahap' => 'sempro', 'usulan' => $context['usulan']]), [
                'status' => 'lulus',
                'catatan' => '',
            ])
            ->assertSessionHasErrors('penilaian');

        $this->actingAs($context['penguji_1'])
            ->put(route('dosen.penilaian-tahap.update', ['tahap' => 'sempro', 'usulan' => $context['usulan']]), [
                'status' => 'gagal',
                'catatan' => 'Catatan penguji 1',
            ])
            ->assertRedirect();

        $this->actingAs($context['penguji_1'])
            ->post(route('dosen.hasil-tahap.store', ['tahap' => 'sempro', 'usulan' => $context['usulan']]), [
                'status' => 'gagal',
                'catatan' => '',
            ])
            ->assertSessionHasErrors('catatan');

        $this->actingAs($context['penguji_1'])
            ->post(route('dosen.hasil-tahap.store', ['tahap' => 'sempro', 'usulan' => $context['usulan']]), [
                'status' => 'gagal',
                'catatan' => 'Keputusan akhir penguji 1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('hasil_tahap', [
            'usulan_skripsi_id' => $context['usulan']->id,
            'tahap' => 'sempro',
            'status' => 'gagal',
            'ditentukan_oleh' => $context['penguji_1']->id,
        ]);

        $this->assertSame(4, PenilaianTahap::query()->where('is_locked', true)->count());
        $this->assertSame(1, HasilTahap::query()->count());
    }

    private function createScheduledSemproContext(): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $context = $this->createSemproContext();

        $this->actingAs($admin)->post(route('admin.penjadwalan.sempro.update', $context['mahasiswa']), [
            'tanggal' => '2026-05-02',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'ruang' => 'Ruang Sempro',
            'status' => JadwalPendaftaran::STATUS_DONE,
        ])->assertRedirect();

        return $context;
    }

    private function createSemproContext(): array
    {
        $pembimbingUtama = User::factory()->create(['role' => 'dosen', 'name' => 'Pembimbing Utama']);
        $pembimbingPendamping = User::factory()->create(['role' => 'dosen', 'name' => 'Pembimbing Pendamping']);
        $penguji1 = User::factory()->create(['role' => 'dosen', 'name' => 'Penguji 1']);
        $penguji2 = User::factory()->create(['role' => 'dosen', 'name' => 'Penguji 2']);
        $mahasiswaUser = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Sempro']);

        $mahasiswa = Mahasiswa::create([
            'user_id' => $mahasiswaUser->id,
            'npm' => 'G1A021123',
            'angkatan' => '2021',
            'jalur' => 'reguler',
            'jalur_selected_at' => now(),
        ]);

        $kbk = KBK::create([
            'kode' => 'RPL77',
            'nama' => 'Rekayasa Perangkat Lunak',
            'deskripsi' => 'KBK sempro',
        ]);

        $usulan = UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Sistem Penilaian Sempro',
            'deskripsi' => 'Deskripsi usulan sempro',
            'kbk_id' => $kbk->id,
            'jalur' => 'reguler',
            'status' => 'approved',
            'submitted_at' => now()->subDays(10),
            'approved_at' => now()->subDays(7),
            'pembimbing_utama_id' => $pembimbingUtama->id,
            'pembimbing_pendamping_id' => $pembimbingPendamping->id,
            'penguji_1_id' => $penguji1->id,
            'penguji_2_id' => $penguji2->id,
        ]);

        BerkasMahasiswa::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_skripsi_id' => $usulan->id,
            'jenis_berkas' => 'sempro',
            'nama_berkas' => 'Berkas Sempro',
            'file_path' => 'sempro/test.pdf',
            'file_name' => 'test.pdf',
            'file_size' => 512,
            'status' => 'approved',
            'uploaded_at' => now(),
        ]);

        return [
            'mahasiswa' => $mahasiswa,
            'usulan' => $usulan,
            'pembimbing_utama' => $pembimbingUtama,
            'pembimbing_pendamping' => $pembimbingPendamping,
            'penguji_1' => $penguji1,
            'penguji_2' => $penguji2,
        ];
    }
}
