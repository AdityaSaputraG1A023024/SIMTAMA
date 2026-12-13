<?php

namespace Tests\Feature\Koordinator;

use App\Models\BerkasMahasiswa;
use App\Models\Bimbingan;
use App\Models\JadwalPendaftaran;
use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\PenilaianTahap;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MahasiswaProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_koordinator_can_view_mahasiswa_progress_list(): void
    {
        $koordinator = User::factory()->create(['role' => 'koordinator']);
        $mahasiswaUser = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => 'Mahasiswa Progress',
            'email' => 'progress@example.com',
        ]);

        Mahasiswa::create([
            'user_id' => $mahasiswaUser->id,
            'npm' => 'G1A021001',
            'angkatan' => '2021',
            'jalur' => 'reguler',
            'jalur_selected_at' => now(),
        ]);

        $response = $this->actingAs($koordinator)->get(route('koordinator.mahasiswa.index'));

        $response->assertOk();
        $response->assertSee('Mahasiswa Progress');
        $response->assertSee('G1A021001');
    }

    public function test_koordinator_can_view_mahasiswa_progress_detail(): void
    {
        $koordinator = User::factory()->create(['role' => 'koordinator']);
        $dosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Pembimbing']);
        $mahasiswaUser = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => 'Mahasiswa Detail',
        ]);

        $mahasiswa = Mahasiswa::create([
            'user_id' => $mahasiswaUser->id,
            'npm' => 'G1A021002',
            'angkatan' => '2021',
            'jalur' => 'reguler',
            'jalur_selected_at' => now(),
            'dosen_pa_id' => $dosen->id,
        ]);

        $kbk = KBK::create([
            'kode' => 'RPL',
            'nama' => 'Rekayasa Perangkat Lunak',
            'deskripsi' => 'KBK RPL',
        ]);

        $usulan = UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Sistem Monitoring Progress',
            'deskripsi' => 'Deskripsi usulan.',
            'kbk_id' => $kbk->id,
            'jalur' => 'reguler',
            'status' => 'approved',
            'submitted_at' => now()->subDays(10),
            'approved_at' => now()->subDays(5),
            'pembimbing_utama_id' => $dosen->id,
        ]);

        Bimbingan::create([
            'usulan_skripsi_id' => $usulan->id,
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosen->id,
            'jenis_pembimbing' => 'PU',
            'tanggal_bimbingan' => now()->subDays(2),
            'topik' => 'Perbaikan bab 1',
            'hasil_bimbingan' => 'Revisi latar belakang',
            'file_lampiran' => 'bimbingan/test.pdf',
            'status' => 'approved',
        ]);

        BerkasMahasiswa::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_skripsi_id' => $usulan->id,
            'jenis_berkas' => 'sempro',
            'nama_berkas' => 'Bukti Sempro',
            'file_path' => 'sempro/test.pdf',
            'file_name' => 'test.pdf',
            'file_size' => 100,
            'status' => 'approved',
            'uploaded_at' => now()->subDay(),
        ]);

        $jadwalSempro = JadwalPendaftaran::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_skripsi_id' => $usulan->id,
            'jenis' => 'sempro',
            'status' => 'done',
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => now()->setTime(9, 0),
            'jam_selesai' => now()->setTime(11, 0),
            'ruang' => 'Ruang 1',
            'scheduled_at' => now(),
        ]);

        $response = $this->actingAs($koordinator)->get(route('koordinator.mahasiswa.show', $mahasiswa));

        $response->assertOk();
        $response->assertSee('Mahasiswa Detail');
        $response->assertSee('Sistem Monitoring Progress');
        $response->assertSee('Perbaikan bab 1');
        $response->assertSee('Seminar Proposal');
        $response->assertSee('Lihat Detail Penilaian Tahap');
    }

    public function test_koordinator_tahap_detail_only_shows_stages_for_publikasi_path(): void
    {
        $koordinator = User::factory()->create(['role' => 'koordinator']);
        $dosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Publikasi']);
        $mahasiswaUser = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => 'Mahasiswa Publikasi',
        ]);

        $mahasiswa = Mahasiswa::create([
            'user_id' => $mahasiswaUser->id,
            'npm' => 'G1A021003',
            'angkatan' => '2021',
            'jalur' => 'publikasi',
            'jalur_selected_at' => now(),
        ]);

        $kbk = KBK::create([
            'kode' => 'PUB',
            'nama' => 'Publikasi',
            'deskripsi' => 'KBK Publikasi',
        ]);

        $usulan = UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Sistem Publikasi Ilmiah',
            'deskripsi' => 'Deskripsi usulan publikasi.',
            'kbk_id' => $kbk->id,
            'jalur' => 'publikasi',
            'status' => 'approved',
            'submitted_at' => now()->subDays(8),
            'approved_at' => now()->subDays(4),
            'pembimbing_utama_id' => $dosen->id,
            'pembimbing_pendamping_id' => User::factory()->create(['role' => 'dosen'])->id,
            'penguji_1_id' => User::factory()->create(['role' => 'dosen'])->id,
            'penguji_2_id' => User::factory()->create(['role' => 'dosen'])->id,
        ]);

        $jadwalSempro = JadwalPendaftaran::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_skripsi_id' => $usulan->id,
            'jenis' => 'sempro',
            'status' => 'done',
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => now()->setTime(9, 0),
            'jam_selesai' => now()->setTime(11, 0),
            'ruang' => 'Ruang 1',
            'scheduled_at' => now(),
        ]);

        JadwalPendaftaran::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_skripsi_id' => $usulan->id,
            'jenis' => 'evaluasi_publikasi',
            'status' => 'done',
            'tanggal' => now()->addDays(2)->toDateString(),
            'jam_mulai' => now()->setTime(13, 0),
            'jam_selesai' => now()->setTime(15, 0),
            'ruang' => 'Ruang 2',
            'scheduled_at' => now(),
        ]);

        PenilaianTahap::create([
            'usulan_skripsi_id' => $usulan->id,
            'created_from_jadwal_id' => $jadwalSempro->id,
            'tahap' => 'sempro',
            'dosen_id' => $dosen->id,
            'peran' => PenilaianTahap::ROLE_PEMBIMBING_UTAMA,
            'catatan' => 'Catatan sempro.',
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($koordinator)->get(route('koordinator.tahap.show', $usulan));

        $response->assertOk();
        $response->assertSee('Sempro');
        $response->assertSee('Sidang Publikasi');
        $response->assertDontSee('Semhas');
        $this->assertDoesNotMatchRegularExpression('/>\s*Sidang\s*</', $response->getContent());
        $response->assertSee('Kembali ke Data Akademik');
    }
}
