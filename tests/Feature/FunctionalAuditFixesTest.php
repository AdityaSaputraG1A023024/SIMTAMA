<?php

namespace Tests\Feature;

use App\Models\BerkasMahasiswa;
use App\Models\JadwalPendaftaran;
use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\Pengumuman;
use App\Models\PengumumanRecipient;
use App\Models\Periode;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FunctionalAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_publikasi_cannot_submit_semhas_or_sidang(): void
    {
        $mahasiswaUser = User::factory()->create([
            'role' => 'mahasiswa',
            'email_verified_at' => now(),
        ]);

        $mahasiswa = Mahasiswa::create([
            'user_id' => $mahasiswaUser->id,
            'npm' => 'G1A021200',
            'angkatan' => '2021',
            'jalur' => 'publikasi',
            'jalur_selected_at' => now(),
        ]);

        $usulan = $this->createApprovedUsulan($mahasiswa, 'publikasi');
        $this->createPeriode('pendaftaran_semhas');
        $this->createPeriode('pendaftaran_sidang');
        $this->createApprovedBerkas($mahasiswa, $usulan, 'sempro', 'Sempro Approved');
        $this->createApprovedBerkas($mahasiswa, $usulan, 'semhas', 'Semhas Approved');

        $this->actingAs($mahasiswaUser)
            ->post(route('mahasiswa.pendaftaran.semhas.store'))
            ->assertRedirect(route('mahasiswa.pendaftaran.semhas.status'))
            ->assertSessionHas('error', 'Pendaftaran Semhas hanya tersedia untuk mahasiswa jalur reguler.');

        $this->actingAs($mahasiswaUser)
            ->post(route('mahasiswa.pendaftaran.sidang.store'))
            ->assertRedirect(route('mahasiswa.pendaftaran.sidang.status'))
            ->assertSessionHas('error', 'Pendaftaran Sidang hanya tersedia untuk mahasiswa jalur reguler.');
    }

    public function test_mahasiswa_reguler_cannot_submit_evaluasi_publikasi(): void
    {
        $mahasiswaUser = User::factory()->create([
            'role' => 'mahasiswa',
            'email_verified_at' => now(),
        ]);

        $mahasiswa = Mahasiswa::create([
            'user_id' => $mahasiswaUser->id,
            'npm' => 'G1A021201',
            'angkatan' => '2021',
            'jalur' => 'reguler',
            'jalur_selected_at' => now(),
        ]);

        $this->createApprovedUsulan($mahasiswa, 'reguler');
        $this->createPeriode('evaluasi_publikasi');

        $this->actingAs($mahasiswaUser)
            ->post(route('mahasiswa.pendaftaran.evaluasi-publikasi.store'))
            ->assertRedirect(route('mahasiswa.pendaftaran.evaluasi-publikasi.status'))
            ->assertSessionHas('error', 'Pendaftaran Sidang Publikasi hanya tersedia untuk mahasiswa jalur publikasi.');
    }

    public function test_admin_validate_all_only_approves_pending_berkas(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $mahasiswaUser = User::factory()->create([
            'role' => 'mahasiswa',
            'email_verified_at' => now(),
        ]);

        $mahasiswa = Mahasiswa::create([
            'user_id' => $mahasiswaUser->id,
            'npm' => 'G1A021202',
            'angkatan' => '2021',
            'jalur' => 'reguler',
            'jalur_selected_at' => now(),
        ]);

        $usulan = $this->createApprovedUsulan($mahasiswa, 'reguler');

        $pending = BerkasMahasiswa::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_skripsi_id' => $usulan->id,
            'jenis_berkas' => 'sempro',
            'nama_berkas' => 'Berkas Pending',
            'file_path' => 'sempro/pending.pdf',
            'file_name' => 'pending.pdf',
            'file_size' => 100,
            'status' => 'pending',
            'uploaded_at' => now(),
        ]);

        $rejected = BerkasMahasiswa::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_skripsi_id' => $usulan->id,
            'jenis_berkas' => 'sempro',
            'nama_berkas' => 'Berkas Rejected',
            'file_path' => 'sempro/rejected.pdf',
            'file_name' => 'rejected.pdf',
            'file_size' => 100,
            'status' => 'rejected',
            'catatan_admin' => 'Perlu perbaikan',
            'uploaded_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.pendaftaran.sempro.validate-all', $mahasiswa))
            ->assertRedirect();

        $this->assertDatabaseHas('berkas_mahasiswa', [
            'id' => $pending->id,
            'status' => 'approved',
        ]);

        $this->assertDatabaseHas('berkas_mahasiswa', [
            'id' => $rejected->id,
            'status' => 'rejected',
            'catatan_admin' => 'Perlu perbaikan',
        ]);

        $this->assertDatabaseMissing('jadwal_pendaftaran', [
            'mahasiswa_id' => $mahasiswa->id,
            'jenis' => 'sempro',
        ]);
    }

    public function test_public_pengumuman_is_visible_to_authenticated_user_in_inbox(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $mahasiswaUser = User::factory()->create([
            'role' => 'mahasiswa',
            'email_verified_at' => now(),
        ]);

        Mahasiswa::create([
            'user_id' => $mahasiswaUser->id,
            'npm' => 'G1A021203',
            'angkatan' => '2021',
            'jalur' => 'reguler',
            'jalur_selected_at' => now(),
        ]);

        $publicPengumuman = Pengumuman::create([
            'judul' => 'Pengumuman Umum',
            'isi' => 'Berlaku untuk semua.',
            'is_public' => true,
            'created_by' => $admin->id,
        ]);

        $privatePengumuman = Pengumuman::create([
            'judul' => 'Pengumuman Internal Dosen',
            'isi' => 'Hanya untuk dosen.',
            'is_public' => false,
            'created_by' => $admin->id,
        ]);

        PengumumanRecipient::create([
            'pengumuman_id' => $privatePengumuman->id,
            'recipient_type' => 'role',
            'recipient_value' => 'dosen',
        ]);

        $this->actingAs($mahasiswaUser)
            ->get(route('pengumuman.index'))
            ->assertOk()
            ->assertSee($publicPengumuman->judul)
            ->assertDontSee($privatePengumuman->judul);

        $this->actingAs($mahasiswaUser)
            ->get(route('pengumuman.show', $publicPengumuman))
            ->assertOk()
            ->assertSee($publicPengumuman->judul);

        $this->actingAs($mahasiswaUser)
            ->get(route('pengumuman.show', $privatePengumuman))
            ->assertForbidden();
    }

    private function createApprovedUsulan(Mahasiswa $mahasiswa, string $jalur): UsulanSkripsi
    {
        $kbk = KBK::create([
            'kode' => 'KBK-'.$mahasiswa->id,
            'nama' => 'KBK Test '.$mahasiswa->id,
        ]);

        $pembimbingUtama = User::factory()->create(['role' => 'dosen']);
        $pembimbingPendamping = User::factory()->create(['role' => 'dosen']);
        $pengujiSatu = User::factory()->create(['role' => 'dosen']);
        $pengujiDua = User::factory()->create(['role' => 'dosen']);

        return UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Usulan '.$mahasiswa->npm,
            'deskripsi' => 'Deskripsi usulan',
            'kbk_id' => $kbk->id,
            'jalur' => $jalur,
            'status' => 'approved',
            'pembimbing_utama_id' => $pembimbingUtama->id,
            'pembimbing_pendamping_id' => $pembimbingPendamping->id,
            'penguji_1_id' => $pengujiSatu->id,
            'penguji_2_id' => $pengujiDua->id,
            'submitted_at' => now()->subDays(2),
            'approved_at' => now()->subDay(),
        ]);
    }

    private function createPeriode(string $jenis): Periode
    {
        return Periode::create([
            'jenis' => $jenis,
            'is_open' => true,
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDay()->toDateString(),
        ]);
    }

    private function createApprovedBerkas(Mahasiswa $mahasiswa, UsulanSkripsi $usulan, string $jenis, string $nama): BerkasMahasiswa
    {
        return BerkasMahasiswa::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_skripsi_id' => $usulan->id,
            'jenis_berkas' => $jenis,
            'nama_berkas' => $nama,
            'file_path' => $jenis.'/approved.pdf',
            'file_name' => 'approved.pdf',
            'file_size' => 100,
            'status' => 'approved',
            'uploaded_at' => now(),
            'validated_at' => now(),
        ]);
    }
}
