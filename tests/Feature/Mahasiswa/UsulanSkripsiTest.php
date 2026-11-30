<?php

namespace Tests\Feature\Mahasiswa;

use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UsulanSkripsiTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_can_submit_usulan_when_requirements_are_met(): void
    {
        Storage::fake('public');

        [$user, $mahasiswa] = $this->createMahasiswaWithJalur();
        $kbk = KBK::create([
            'kode' => 'RPL',
            'nama' => 'Rekayasa Perangkat Lunak',
            'deskripsi' => 'RPL',
            'is_active' => true,
            'urutan' => 1,
        ]);
        $this->createActivePeriode();

        $response = $this->actingAs($user)->post(route('mahasiswa.usulan.store'), [
            'judul' => 'Rancang Bangun Sistem Informasi Akademik',
            'deskripsi' => 'Deskripsi singkat usulan skripsi mahasiswa.',
            'kbk_id' => $kbk->id,
            'proposal_pdf' => UploadedFile::fake()->create('proposal.pdf', 200, 'application/pdf'),
            'transkrip_pdf' => UploadedFile::fake()->create('transkrip.pdf', 200, 'application/pdf'),
            'krs_pdf' => UploadedFile::fake()->create('krs.pdf', 200, 'application/pdf'),
        ]);

        $response->assertRedirect(route('mahasiswa.usulan.index'));

        $this->assertDatabaseHas('usulan_skripsi', [
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Rancang Bangun Sistem Informasi Akademik',
            'status' => 'submitted',
        ]);

        $usulan = UsulanSkripsi::first();

        $this->assertDatabaseCount('dokumen_usulan_skripsi', 3);
        Storage::disk('public')->assertExists($usulan->file_proposal);
    }

    public function test_mahasiswa_cannot_submit_when_periode_is_inactive(): void
    {
        Storage::fake('public');

        [$user] = $this->createMahasiswaWithJalur();
        $kbk = KBK::create([
            'kode' => 'AI',
            'nama' => 'Artificial Intelligence',
            'deskripsi' => 'AI',
            'is_active' => true,
            'urutan' => 1,
        ]);
        Periode::create([
            'jenis' => 'pengajuan_usulan',
            'is_open' => false,
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDay()->toDateString(),
        ]);

        $response = $this->actingAs($user)->post(route('mahasiswa.usulan.store'), [
            'judul' => 'Judul',
            'deskripsi' => 'Deskripsi',
            'kbk_id' => $kbk->id,
            'proposal_pdf' => UploadedFile::fake()->create('proposal.pdf', 200, 'application/pdf'),
            'transkrip_pdf' => UploadedFile::fake()->create('transkrip.pdf', 200, 'application/pdf'),
            'krs_pdf' => UploadedFile::fake()->create('krs.pdf', 200, 'application/pdf'),
        ]);

        $response->assertRedirect(route('mahasiswa.usulan.create'));
        $this->assertDatabaseCount('usulan_skripsi', 0);
    }

    public function test_mahasiswa_can_resubmit_after_rejection_as_new_record(): void
    {
        Storage::fake('public');

        [$user, $mahasiswa] = $this->createMahasiswaWithJalur();
        $kbk = KBK::create([
            'kode' => 'NET',
            'nama' => 'Networking',
            'deskripsi' => 'NET',
            'is_active' => true,
            'urutan' => 1,
        ]);
        $this->createActivePeriode();

        UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Usulan Lama',
            'deskripsi' => 'Ditolak sebelumnya.',
            'kbk_id' => $kbk->id,
            'jalur' => 'reguler',
            'status' => 'rejected',
            'alasan_penolakan' => 'Perlu perbaikan fokus penelitian.',
            'submitted_at' => now()->subDays(4),
            'rejected_at' => now()->subDays(2),
        ]);

        $response = $this->actingAs($user)->post(route('mahasiswa.usulan.store'), [
            'judul' => 'Usulan Baru',
            'deskripsi' => 'Usulan yang diperbarui.',
            'kbk_id' => $kbk->id,
            'proposal_pdf' => UploadedFile::fake()->create('proposal.pdf', 200, 'application/pdf'),
            'transkrip_pdf' => UploadedFile::fake()->create('transkrip.pdf', 200, 'application/pdf'),
            'krs_pdf' => UploadedFile::fake()->create('krs.pdf', 200, 'application/pdf'),
        ]);

        $response->assertRedirect(route('mahasiswa.usulan.index'));
        $this->assertDatabaseCount('usulan_skripsi', 2);
        $this->assertDatabaseHas('usulan_skripsi', [
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Usulan Baru',
            'status' => 'submitted',
        ]);
    }

    public function test_status_page_shows_approved_assignments_and_rejection_reason(): void
    {
        [$user, $mahasiswa] = $this->createMahasiswaWithJalur();
        $kbk = KBK::create([
            'kode' => 'MM',
            'nama' => 'Multimedia',
            'deskripsi' => 'MM',
            'is_active' => true,
            'urutan' => 1,
        ]);
        $this->createActivePeriode();

        $pembimbingUtama = User::factory()->create(['role' => 'dosen']);
        $pembimbingPendamping = User::factory()->create(['role' => 'dosen']);
        $penguji1 = User::factory()->create(['role' => 'dosen']);
        $penguji2 = User::factory()->create(['role' => 'dosen']);

        UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Usulan Rejected',
            'deskripsi' => 'Deskripsi lama.',
            'kbk_id' => $kbk->id,
            'jalur' => 'reguler',
            'status' => 'rejected',
            'alasan_penolakan' => 'Abstrak belum cukup jelas.',
            'submitted_at' => now()->subDays(3),
            'rejected_at' => now()->subDays(2),
        ]);

        UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Usulan Approved',
            'deskripsi' => 'Deskripsi baru.',
            'kbk_id' => $kbk->id,
            'jalur' => 'reguler',
            'status' => 'approved',
            'pembimbing_utama_id' => $pembimbingUtama->id,
            'pembimbing_pendamping_id' => $pembimbingPendamping->id,
            'penguji_1_id' => $penguji1->id,
            'penguji_2_id' => $penguji2->id,
            'submitted_at' => now()->subDay(),
            'approved_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('mahasiswa.usulan.index'));

        $response->assertOk();
        $response->assertSee('Abstrak belum cukup jelas.');
        $response->assertSee($pembimbingUtama->name);
        $response->assertSee($pembimbingPendamping->name);
        $response->assertSee($penguji1->name);
        $response->assertSee($penguji2->name);
    }

    public function test_create_page_shows_generic_banner_for_regular_draft(): void
    {
        [$user, $mahasiswa] = $this->createMahasiswaWithJalur();
        $kbk = KBK::create([
            'kode' => 'RPL',
            'nama' => 'Rekayasa Perangkat Lunak',
            'deskripsi' => 'RPL',
            'is_active' => true,
            'urutan' => 1,
        ]);
        $this->createActivePeriode();

        UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Draft Topik Sistem Informasi',
            'deskripsi' => 'Draft awal usulan yang belum selesai dilengkapi.',
            'kbk_id' => $kbk->id,
            'jalur' => 'reguler',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($user)->get(route('mahasiswa.usulan.create'));

        $response->assertOk();
        $response->assertSee('Draft Usulan Tersedia');
        $response->assertDontSee('Draft Jalur Baru Siap Dilanjutkan');
        $response->assertSee('Draft Topik Sistem Informasi');
        $response->assertSee('Draft awal usulan yang belum selesai dilengkapi.');
    }

    public function test_create_page_shows_restart_banner_for_restart_draft(): void
    {
        [$user, $mahasiswa] = $this->createMahasiswaWithJalur();
        $this->createActivePeriode();

        UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Draft Pindah Jalur',
            'deskripsi' => 'Draft usulan baru setelah pindah jalur.',
            'kbk_id' => null,
            'jalur' => 'reguler',
            'status' => 'draft',
            'attempt_ke' => 2,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('mahasiswa.usulan.create'));

        $response->assertOk();
        $response->assertSee('Draft Jalur Baru Siap Dilanjutkan');
        $response->assertDontSee('Draft Usulan Tersedia');
        $response->assertDontSee('value="Draft Pindah Jalur"', false);
        $response->assertDontSee('Draft usulan baru setelah pindah jalur.');
    }

    private function createMahasiswaWithJalur(): array
    {
        $user = User::factory()->create([
            'role' => 'mahasiswa',
            'email_verified_at' => now(),
        ]);

        $mahasiswa = Mahasiswa::create([
            'user_id' => $user->id,
            'npm' => 'C1A021999' . $user->id,
            'angkatan' => '2021',
            'jalur' => 'reguler',
            'jalur_selected_at' => now(),
        ]);

        return [$user, $mahasiswa];
    }

    private function createActivePeriode(): void
    {
        Periode::create([
            'jenis' => 'pengajuan_usulan',
            'is_open' => true,
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDay()->toDateString(),
            'kuota' => 10,
            'catatan' => 'Periode aktif',
        ]);
    }
}
