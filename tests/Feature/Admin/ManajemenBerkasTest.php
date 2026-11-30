<?php

namespace Tests\Feature\Admin;

use App\Models\BerkasMahasiswa;
use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\PersyaratanBerkas;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManajemenBerkasTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_add_and_toggle_requirement_and_mahasiswa_form_follows_it(): void
    {
        [$admin, $mahasiswaUser, $mahasiswa] = $this->makeActors();
        $this->createApprovedUsulan($mahasiswa, 'reguler');
        $this->createPeriode('pendaftaran_sempro');

        $this->actingAs($admin)
            ->get(route('admin.manajemen-berkas.index'))
            ->assertOk()
            ->assertSee('Manajemen Berkas')
            ->assertSee('Rekomendasi Koordinator/PU/PP');

        $this->actingAs($admin)
            ->post(route('admin.manajemen-berkas.store'), [
                'tahap' => 'sempro',
                'kode' => 'surat_revisi',
                'nama' => 'Surat Revisi Tambahan',
                'deskripsi' => 'Dokumen tambahan untuk pengujian',
                'urutan' => 99,
            ])
            ->assertRedirect();

        $requirement = PersyaratanBerkas::query()
            ->where('tahap', 'sempro')
            ->where('kode', 'surat_revisi')
            ->firstOrFail();

        $this->actingAs($mahasiswaUser)
            ->get(route('mahasiswa.pendaftaran.sempro.create'))
            ->assertOk()
            ->assertSee('Surat Revisi Tambahan');

        $this->actingAs($admin)
            ->post(route('admin.manajemen-berkas.toggle', $requirement))
            ->assertRedirect();

        $this->actingAs($mahasiswaUser)
            ->get(route('mahasiswa.pendaftaran.sempro.create'))
            ->assertOk()
            ->assertDontSee('Surat Revisi Tambahan');
    }

    public function test_inactive_requirement_upload_is_kept_as_history(): void
    {
        [$admin, $mahasiswaUser, $mahasiswa] = $this->makeActors();
        $usulan = $this->createApprovedUsulan($mahasiswa, 'reguler');
        $this->createPeriode('pendaftaran_sempro');

        $requirement = PersyaratanBerkas::create([
            'tahap' => 'sempro',
            'kode' => 'surat_khusus',
            'nama' => 'Surat Khusus Lama',
            'deskripsi' => null,
            'urutan' => 77,
            'is_active' => true,
        ]);

        BerkasMahasiswa::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_skripsi_id' => $usulan->id,
            'jenis_berkas' => 'sempro',
            'persyaratan_berkas_id' => $requirement->id,
            'nama_berkas' => $requirement->nama,
            'file_path' => 'sempro/history.pdf',
            'file_name' => 'history.pdf',
            'file_size' => 100,
            'status' => 'approved',
            'uploaded_at' => now(),
            'validated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.manajemen-berkas.toggle', $requirement))
            ->assertRedirect();

        $this->actingAs($mahasiswaUser)
            ->get(route('mahasiswa.pendaftaran.sempro.status'))
            ->assertOk()
            ->assertSee('Histori Requirement Nonaktif')
            ->assertSee('Surat Khusus Lama');
    }

    private function makeActors(): array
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
            'npm' => 'G1A021300',
            'angkatan' => '2021',
            'jalur' => 'reguler',
            'jalur_selected_at' => now(),
        ]);

        return [$admin, $mahasiswaUser, $mahasiswa];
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
}
