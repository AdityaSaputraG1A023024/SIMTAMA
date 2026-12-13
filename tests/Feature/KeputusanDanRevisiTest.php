<?php

namespace Tests\Feature;

use App\Models\HasilTahap;
use App\Models\JadwalPendaftaran;
use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\RevisiTahap;
use App\Models\User;
use App\Models\UsulanSkripsi;
use App\Services\BerkasRequirementService;
use App\Services\PenilaianTahapService;
use App\Services\PrasyaratTahapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MemenuhiPrasyaratTahap;
use Tests\TestCase;

class KeputusanDanRevisiTest extends TestCase
{
    use MemenuhiPrasyaratTahap;
    use RefreshDatabase;

    private const PERAN = ['pembimbingUtama', 'pembimbingPendamping', 'penguji1', 'penguji2'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_sempro_ulang_tidak_membatalkan_usulan_dan_mahasiswa_mendaftar_kembali(): void
    {
        $usulan = $this->usulan();
        $this->penuhiPrasyarat($usulan, 'sempro');
        $hasil = $this->finalkan($usulan, 'sempro', 'ulang', '2026-08-31');

        $this->assertSame(['gagal', 'ulang', 1], [$hasil->status, $hasil->keputusan, $hasil->percobaan_ke]);
        $this->assertSame('2027-02-28', $hasil->batas_waktu->toDateString());
        $usulan->refresh();
        $this->assertTrue($usulan->is_active);
        $this->assertSame('approved', $usulan->status);

        // Berkas lama tidak bisa langsung dijadwalkan lagi.
        $this->assertFalse(app(PrasyaratTahapService::class)->siapDijadwalkan($usulan->mahasiswa, $usulan, 'sempro'));

        Periode::updateOrCreate(['jenis' => 'pendaftaran_sempro'], ['is_open' => true, 'tanggal_mulai' => today()->subDay(), 'tanggal_selesai' => today()->addDay()]);
        $berkas = app(BerkasRequirementService::class)->resolveStageData($usulan, 'sempro')['requirements']
            ->mapWithKeys(fn ($item) => [$item->kode => UploadedFile::fake()->create("{$item->kode}.pdf", 10, 'application/pdf')])
            ->all();
        $this->actingAs($usulan->mahasiswa->user)
            ->post(route('mahasiswa.pendaftaran.sempro.store'), $berkas)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->actingAs($this->admin())->post(route('admin.pendaftaran.sempro.validate-all', $usulan->mahasiswa))->assertRedirect();

        $this->assertSame([1, 2], JadwalPendaftaran::query()->where('jenis', 'sempro')->orderBy('attempt_ke')->pluck('attempt_ke')->all());
        $this->get(route('admin.penjadwalan.sempro.edit', $usulan->mahasiswa))->assertOk()->assertSee('Percobaan ke-2');

        // Tidak ada batas dua percobaan.
        $this->finalkan($usulan, 'sempro', 'ulang');
        $this->setujuiSemuaBerkas($usulan, 'sempro');
        $this->assertSame('lulus', $this->finalkan($usulan, 'sempro', 'minor')->status);
        $this->assertSame(3, HasilTahap::query()->where('tahap', 'sempro')->count());
        $this->assertTrue($usulan->fresh()->is_active);
    }

    public function test_tahap_berikutnya_terkunci_sampai_revisi_disetujui_keempat_dosen(): void
    {
        $usulan = $this->usulan();
        $this->penuhiPrasyarat($usulan, 'semhas');
        $hasil = HasilTahap::query()->where('tahap', 'sempro')->sole();
        $hasil->update(['keputusan' => 'minor', 'batas_waktu' => now()->addMonth()]);
        $terkunci = fn () => app(PrasyaratTahapService::class)->unmet($usulan->mahasiswa, $usulan->fresh(), 'semhas');

        $this->assertSame(['Revisi Sempro belum disetujui semua pembimbing dan penguji.'], $terkunci());

        $revisi = $this->unggah($hasil);
        $this->assertCount(4, $revisi->persetujuan);

        foreach (['pembimbingUtama', 'pembimbingPendamping', 'penguji1'] as $peran) {
            $this->putuskan($revisi, $usulan->{$peran}, 'disetujui')->assertSessionHasNoErrors();
        }
        $this->assertNotSame([], $terkunci());

        $this->putuskan($revisi, $usulan->penguji2, 'disetujui')->assertSessionHasNoErrors();
        $this->assertSame([], $terkunci());
    }

    public function test_revisi_dikembalikan_hanya_diperiksa_ulang_oleh_dosen_yang_mengembalikan(): void
    {
        $usulan = $this->usulan();
        $hasil = $this->luluskanTahap($usulan, 'sempro');
        $hasil->update(['keputusan' => 'major']);
        $revisi = $this->unggah($hasil);
        $lama = $revisi->file_path;

        // Tidak bisa mengganti berkas yang sedang diperiksa.
        $this->actingAs($usulan->mahasiswa->user)
            ->post(route('mahasiswa.revisi.store', $hasil), ['file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])
            ->assertForbidden();

        $this->putuskan($revisi, $usulan->pembimbingUtama, 'disetujui');
        $this->putuskan($revisi, $usulan->penguji1, 'dikembalikan')->assertSessionHasErrors('catatan', null, "revisi{$revisi->id}");
        $this->putuskan($revisi, $usulan->penguji1, 'dikembalikan', 'Perbaiki bab 3')->assertSessionHasNoErrors();

        $this->actingAs($usulan->mahasiswa->user)->get(route('mahasiswa.hasil-tahap.show', $hasil))
            ->assertOk()->assertSee('Perbaiki bab 3')->assertSee('Unggah Perbaikan');

        $revisi = $this->unggah($hasil);
        $status = $revisi->persetujuan()->pluck('status', 'peran');
        $this->assertSame('disetujui', $status['pembimbing_utama']);
        $this->assertSame('menunggu', $status['penguji_1']);
        Storage::disk('local')->assertMissing($lama);
        Storage::disk('local')->assertExists($revisi->file_path);
    }

    public function test_dokumen_dan_persetujuan_revisi_hanya_untuk_pihak_terkait(): void
    {
        $usulan = $this->usulan();
        $hasil = $this->luluskanTahap($usulan, 'sempro');
        $hasil->update(['keputusan' => 'minor']);
        $revisi = $this->unggah($hasil);
        $dosenLain = User::factory()->create(['role' => 'dosen']);

        $this->actingAs($dosenLain)->get(route('revisi.dokumen', $revisi))->assertForbidden();
        $this->putuskan($revisi, $dosenLain, 'disetujui')->assertForbidden();
        $this->actingAs($dosenLain)->get(route('dosen.revisi.index'))->assertOk()->assertDontSee($usulan->judul);

        $this->actingAs($usulan->penguji2)->get(route('revisi.dokumen', $revisi))->assertOk();
        $this->get(route('dosen.revisi.index'))->assertOk()->assertSee($usulan->judul);
        $this->putuskan($revisi, $usulan->penguji2, 'disetujui');
        $this->get(route('dosen.revisi.index'))->assertDontSee($usulan->judul);
        $this->get(route('dosen.revisi.index', ['semua' => 1]))->assertSee($usulan->judul);

        // Penggantian penguji memindahkan hak persetujuan yang masih menunggu.
        $usulan->update(['penguji_1_id' => $dosenLain->id]);
        $this->putuskan($revisi, $dosenLain, 'disetujui')->assertSessionHasNoErrors()->assertRedirect();

        $this->actingAs($this->admin())->get(route('admin.monitoring-tahap.show', $hasil))->assertOk()->assertSee('revisi.pdf');
    }

    public function test_tahap_yang_sudah_lulus_tidak_bisa_didaftarkan_lagi(): void
    {
        $usulan = $this->usulan();
        $this->penuhiPrasyarat($usulan, 'semhas');

        $this->actingAs($usulan->mahasiswa->user)->get(route('mahasiswa.pendaftaran.sempro.status'))
            ->assertOk()->assertSee('Anda sudah lulus Sempro.');
    }

    private function finalkan(UsulanSkripsi $usulan, string $tahap, string $keputusan, string $tanggal = '2026-09-01'): HasilTahap
    {
        $service = app(PenilaianTahapService::class);
        $jadwal = $service->jadwalPercobaan($usulan, $tahap);
        $jadwal->update(['status' => JadwalPendaftaran::STATUS_DONE, 'tanggal' => $tanggal, 'jam_mulai' => '09:00', 'jam_selesai' => '11:00']);
        $service->createAssignmentsFromJadwal($jadwal);

        foreach (self::PERAN as $peran) {
            $service->submitPenilaian($usulan, $tahap, $usulan->{$peran}, ['status' => 'lulus', 'catatan' => 'Catatan']);
        }

        return $service->finalize($usulan, $tahap, $usulan->penguji1, ['keputusan' => $keputusan]);
    }

    private function unggah(HasilTahap $hasil): RevisiTahap
    {
        $this->actingAs($hasil->usulanSkripsi->mahasiswa->user)
            ->post(route('mahasiswa.revisi.store', $hasil), ['file' => UploadedFile::fake()->create('revisi.pdf', 10, 'application/pdf')])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        return RevisiTahap::query()->where('hasil_tahap_id', $hasil->id)->sole();
    }

    private function putuskan(RevisiTahap $revisi, User $dosen, string $status, ?string $catatan = null)
    {
        return $this->actingAs($dosen)->post(route('dosen.revisi.update', $revisi), ['status' => $status, 'catatan' => $catatan]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function usulan(): UsulanSkripsi
    {
        $dosen = User::factory()->count(4)->create(['role' => 'dosen']);
        $mahasiswa = Mahasiswa::create([
            'user_id' => User::factory()->create(['role' => 'mahasiswa'])->id,
            'npm' => 'G1A022001',
            'angkatan' => '2022',
            'jalur' => 'reguler',
            'jalur_selected_at' => now(),
        ]);

        return UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Sistem Revisi',
            'deskripsi' => 'Deskripsi',
            'kbk_id' => KBK::create(['kode' => 'RV1', 'nama' => 'KBK Revisi'])->id,
            'jalur' => 'reguler',
            'status' => 'approved',
            'submitted_at' => now()->subYear(),
            'approved_at' => now()->subYear(),
            'pembimbing_utama_id' => $dosen[0]->id,
            'pembimbing_pendamping_id' => $dosen[1]->id,
            'penguji_1_id' => $dosen[2]->id,
            'penguji_2_id' => $dosen[3]->id,
        ]);
    }
}
