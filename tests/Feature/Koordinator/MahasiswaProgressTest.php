<?php

namespace Tests\Feature\Koordinator;

use App\Models\BerkasMahasiswa;
use App\Models\Bimbingan;
use App\Models\JadwalPendaftaran;
use App\Models\KBK;
use App\Models\Mahasiswa;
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

        JadwalPendaftaran::create([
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
    }
}
