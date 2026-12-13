<?php

namespace Tests\Feature\Admin;

use App\Models\BerkasMahasiswa;
use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\PersyaratanBerkas;
use App\Models\User;
use App\Models\UsulanSkripsi;
use App\Services\BerkasRequirementService;
use Database\Seeders\PersyaratanBerkasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MemenuhiPrasyaratTahap;
use Tests\TestCase;

class ManajemenBerkasTest extends TestCase
{
    use MemenuhiPrasyaratTahap;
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
            ->assertSee('Surat Rekomendasi Seminar Proposal');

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

    public function test_daftar_bawaan_sesuai_tabel_panduan_tanpa_baris_ganda(): void
    {
        $daftar = fn (string $tahap, string $jalur) => app(BerkasRequirementService::class)->requirementsForStage($tahap, $jalur);

        $this->seed(PersyaratanBerkasSeeder::class);

        $this->assertSame([11, 12], [$daftar('sempro', 'reguler')->count(), $daftar('sempro', 'publikasi')->count()]);
        $this->assertSame([9, 14, 17], [
            $daftar('semhas', 'reguler')->count(),
            $daftar('sidang', 'reguler')->count(),
            $daftar('evaluasi_publikasi', 'publikasi')->count(),
        ]);
        $this->assertSame(['pernyataan_komitmen'], $daftar('sempro', 'publikasi')->pluck('kode')->diff($daftar('sempro', 'reguler')->pluck('kode'))->values()->all());
        $this->assertSame(0, PersyaratanBerkas::query()->active()->where('nama', 'like', '%427%')->count());
        $this->assertSame(2, PersyaratanBerkas::query()->active()->where('nama', 'like', '%430%')->count());
    }

    public function test_berkas_opsional_boleh_kosong_saat_mendaftar(): void
    {
        Storage::fake('public');
        [, $mahasiswaUser, $mahasiswa] = $this->makeActors();
        $mahasiswa->update(['jalur' => 'publikasi']);
        $usulan = $this->createApprovedUsulan($mahasiswa, 'publikasi');
        $this->penuhiPrasyarat($usulan, 'evaluasi_publikasi', denganBerkas: false);
        $this->createPeriode('evaluasi_publikasi');

        $service = app(BerkasRequirementService::class);
        $berkas = $service->requirementsForStage('evaluasi_publikasi', 'publikasi')
            ->mapWithKeys(fn ($item) => [$item->kode => UploadedFile::fake()->create("{$item->kode}.pdf", 10, 'application/pdf')]);
        $kirim = fn (array $data) => $this->actingAs($mahasiswaUser)->post(route('mahasiswa.pendaftaran.evaluasi-publikasi.store'), $data);

        $kirim($berkas->except(['bukti_apc', 'loa'])->all())->assertSessionHasErrors('loa')->assertSessionDoesntHaveErrors('bukti_apc');
        $kirim($berkas->except('bukti_apc')->all())->assertSessionHasNoErrors()->assertSessionHas('success');

        BerkasMahasiswa::query()->update(['status' => 'approved']);
        $this->assertTrue($service->stageIsFullyApproved($usulan, 'evaluasi_publikasi'));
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
