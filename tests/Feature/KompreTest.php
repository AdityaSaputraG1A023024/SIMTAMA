<?php

namespace Tests\Feature;

use App\Models\JadwalPendaftaran;
use App\Models\KBK;
use App\Models\KomprePendaftaran;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\User;
use App\Models\UsulanSkripsi;
use App\Services\KompreService;
use App\Services\PrasyaratTahapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MemenuhiPrasyaratTahap;
use Tests\TestCase;

class KompreTest extends TestCase
{
    use MemenuhiPrasyaratTahap;
    use RefreshDatabase;

    private User $admin;

    private User $penguji;

    private Mahasiswa $mahasiswa;

    private KBK $kbk;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(KompreService::DISK);
        $this->travelTo('2026-12-10 08:00');

        $this->kbk = KBK::create(['kode' => 'UJI', 'nama' => 'KBK Uji']);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->penguji = User::factory()->create(['role' => 'dosen', 'kbk_id' => $this->kbk->id, 'is_active' => true]);
        $this->mahasiswa = Mahasiswa::create([
            'user_id' => User::factory()->create(['role' => 'mahasiswa'])->id,
            'npm' => 'G1A099990',
            'angkatan' => '2022',
            'is_eligible_ta' => true,
        ]);
        $this->isiDataAkademik($this->mahasiswa, ['sks_lulus' => 120, 'ipk' => 2.75, 'nilai_metodologi' => 'C']);
        Periode::byJenis('pendaftaran_kompre')->update([
            'is_open' => true,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-03-31',
        ]);
    }

    public static function syaratProvider(): array
    {
        return [
            'SKS' => [['sks_lulus' => 119], 'SKS lulus baru 119'],
            'IPK' => [['ipk' => 2.74], 'IPK 2,74'],
            'nilai D/E' => [['ada_nilai_d_e' => true], 'nilai D atau E'],
            'Metodologi D' => [['nilai_metodologi' => 'D'], 'Metodologi Penelitian'],
            'Metodologi kosong' => [['nilai_metodologi' => null], 'Metodologi Penelitian'],
            'KRS' => [['mk_skripsi_di_krs' => false], 'KRS'],
        ];
    }

    #[DataProvider('syaratProvider')]
    public function test_syarat_pendaftaran(array $ubahan, string $pesan): void
    {
        $service = app(KompreService::class);
        $this->assertNull($service->alasanBlokir($this->mahasiswa));

        $this->isiDataAkademik($this->mahasiswa, $ubahan);
        $this->assertStringContainsString($pesan, $service->alasanBlokir($this->mahasiswa));
        $this->daftar()->assertSessionHas('warning');
        $this->assertDatabaseCount('kompre_pendaftaran', 0);
    }

    public static function nilaiProvider(): array
    {
        return [
            'tepat 70' => ['80', '60', '70.000', 'lulus'],
            '69,99' => ['69.99', '69.99', '69.990', 'belum_lulus'],
            '69,995 tidak dibulatkan' => ['69.99', '70', '69.995', 'belum_lulus'],
        ];
    }

    #[DataProvider('nilaiProvider')]
    public function test_alur_penuh_dan_batas_kelulusan(string $klaster1, string $klaster2, string $akhir, string $hasil): void
    {
        $kompre = $this->daftarDanJadwalkan('2026-12-15');

        $this->actingAs($this->admin)->post(route('admin.kompre.nilai', $kompre), ['nilai_klaster_1' => $klaster1])->assertForbidden();
        $this->travelTo('2026-12-15 13:00');
        $this->post(route('admin.kompre.nilai', $kompre), ['nilai_klaster_1' => $klaster1])->assertSessionHasNoErrors();
        $this->assertNull($kompre->fresh()->hasil);

        $this->actingAs(User::factory()->create(['role' => 'dosen']))
            ->post(route('dosen.kompre.nilai', $kompre), ['nilai_klaster_2' => '100'])->assertForbidden();
        $this->actingAs($this->penguji)->get(route('dosen.kompre.index'))->assertOk()->assertSee('Simpan Nilai');
        $this->post(route('dosen.kompre.nilai', $kompre), ['nilai_klaster_2' => $klaster2])->assertSessionHasNoErrors();

        $kompre->refresh();
        $this->assertSame([$akhir, $hasil], [$kompre->nilai_akhir, $kompre->hasil]);
        $this->assertSame($hasil === 'lulus', $this->mahasiswa->hasPassedKompre());
        $this->post(route('dosen.kompre.nilai', $kompre), ['nilai_klaster_2' => '100'])->assertForbidden();

        $this->actingAs($this->admin)->get(route('admin.kompre.index'))->assertOk()->assertSee($akhir);
        $this->get(route('admin.kompre.show', $kompre))->assertOk();
        $this->actingAs($this->mahasiswa->user)->get(route('mahasiswa.kompre.index'))->assertOk()->assertSee($akhir);
    }

    public function test_perbaikan_satu_klaster_membawa_nilai_lain_dan_menunggu_bulan_berikutnya(): void
    {
        $kompre = $this->daftarDanJadwalkan('2026-12-15');
        $this->travelTo('2026-12-15 13:00');
        $service = app(KompreService::class);
        $service->simpanNilai($kompre, 1, '50');
        $service->simpanNilai($kompre, 2, '80');

        $this->assertStringContainsString('Menunggu admin', $service->alasanBlokir($this->mahasiswa));
        $this->actingAs($this->admin)->post(route('admin.kompre.perbaikan', $kompre), ['ulang_cakupan' => 'klaster_1'])->assertSessionHasNoErrors();

        $this->travelTo('2026-12-31 10:00');
        $this->daftar()->assertSessionHas('warning');
        $this->travelTo('2027-01-01 10:00');
        $this->daftar()->assertSessionHas('success');

        $ulang = $service->terakhir($this->mahasiswa);
        $this->assertSame([2, 'klaster_1', null, '80.00'], [$ulang->percobaan, $ulang->cakupan, $ulang->nilai_klaster_1, $ulang->nilai_klaster_2]);

        // Klaster 1 saja tidak memerlukan penguji lisan.
        $this->actingAs($this->admin)->post(route('admin.kompre.periksa', $ulang), ['keputusan' => 'diterima']);
        $this->post(route('admin.kompre.jadwal', $ulang), $this->jadwal('2027-01-01', null))->assertSessionHasNoErrors();
        $this->post(route('admin.kompre.nilai', $ulang), ['nilai_klaster_1' => '60'])->assertSessionHasNoErrors();
        $this->assertTrue($this->mahasiswa->hasPassedKompre());
    }

    public function test_pendaftaran_dikembalikan_lalu_dikirim_ulang(): void
    {
        $this->daftar()->assertSessionHas('success');
        $kompre = KomprePendaftaran::sole();
        $berkasLama = $kompre->file_formulir;
        $this->daftar()->assertSessionHas('warning');

        $this->actingAs($this->admin)->post(route('admin.kompre.periksa', $kompre), ['keputusan' => 'ditolak'])->assertSessionHasErrors('catatan_admin');
        $this->post(route('admin.kompre.periksa', $kompre), ['keputusan' => 'ditolak', 'catatan_admin' => 'Transkrip buram']);
        $this->actingAs($this->mahasiswa->user)->get(route('mahasiswa.kompre.index'))->assertSee('Transkrip buram');

        $this->daftar()->assertSessionHas('success');
        $this->assertSame('diajukan', KomprePendaftaran::sole()->status);
        Storage::disk(KompreService::DISK)->assertMissing($berkasLama);
    }

    public function test_dokumen_hanya_dibuka_pihak_terkait(): void
    {
        $kompre = $this->daftarDanJadwalkan('2026-12-15');
        $url = route('kompre.dokumen', [$kompre, 'transkrip']);

        foreach ([$this->admin, $this->penguji, $this->mahasiswa->user] as $user) {
            $this->actingAs($user)->get($url)->assertOk();
        }
        foreach (['dosen', 'mahasiswa'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get($url)->assertForbidden();
        }
    }

    public function test_penguji_harus_dari_kbk_dan_tidak_bentrok(): void
    {
        $usulan = $this->buatUsulan('reguler');
        $usulan->update(['pembimbing_utama_id' => $this->penguji->id]);
        $seminar = JadwalPendaftaran::create([
            'mahasiswa_id' => $usulan->mahasiswa_id,
            'usulan_skripsi_id' => $usulan->id,
            'jenis' => 'sempro',
            'status' => JadwalPendaftaran::STATUS_DONE,
            'tanggal' => '2026-12-15',
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
        ]);

        $this->daftar();
        $kompre = KomprePendaftaran::sole();
        $this->actingAs($this->admin)->post(route('admin.kompre.periksa', $kompre), ['keputusan' => 'diterima']);
        $url = route('admin.kompre.jadwal', $kompre);

        $this->post($url, $this->jadwal('2026-12-15', User::factory()->create(['role' => 'dosen'])->id))->assertSessionHasErrors('penguji_id');
        $this->post($url, $this->jadwal('2026-12-15', $this->penguji->id))->assertSessionHasErrors('jam_mulai');

        $seminar->update(['jam_mulai' => '11:00']);
        $this->post($url, $this->jadwal('2026-12-15', $this->penguji->id))->assertSessionHasNoErrors();

        $this->penuhiPrasyarat($usulan, 'sempro');
        $this->post(route('admin.penjadwalan.sempro.update', $usulan->mahasiswa), [
            'tanggal' => '2026-12-15', 'jam_mulai' => '10:30', 'jam_selesai' => '12:00', 'status' => 'done',
        ])->assertSessionHasErrors('jam_mulai');
    }

    #[DataProvider('jalurProvider')]
    public function test_kompre_menjadi_syarat_sidang_dan_bertahan_setelah_usulan_diganti(string $jalur, string $tahap): void
    {
        $usulan = $this->buatUsulan($jalur);
        $this->penuhiPrasyarat($usulan, $tahap);
        $service = app(PrasyaratTahapService::class);
        $this->assertSame([], $service->unmet($usulan->mahasiswa, $usulan, $tahap));

        $usulan->update(['is_active' => false, 'status' => 'cancelled']);
        $baru = $usulan->replicate()->fill(['is_active' => true, 'status' => 'approved']);
        $baru->save();
        $this->isiBimbingan($baru, 'PU');
        $this->isiBimbingan($baru, 'PP');
        $this->assertNotContains('Belum lulus Ujian Komprehensif.', $service->unmet($baru->mahasiswa, $baru, $tahap));

        KomprePendaftaran::query()->delete();
        $this->assertContains('Belum lulus Ujian Komprehensif.', $service->unmet($baru->mahasiswa, $baru, $tahap));
        $this->assertSame([], $service->unmet($baru->mahasiswa, $baru, 'sempro'));
    }

    public static function jalurProvider(): array
    {
        return [['reguler', 'sidang'], ['publikasi', 'evaluasi_publikasi']];
    }

    private function daftar()
    {
        return $this->actingAs($this->mahasiswa->user->fresh())->post(route('mahasiswa.kompre.store'), [
            'judul' => 'Tema Uji',
            'kbk_id' => $this->kbk->id,
            'formulir' => UploadedFile::fake()->create('formulir.pdf', 20, 'application/pdf'),
            'transkrip' => UploadedFile::fake()->create('transkrip.pdf', 20, 'application/pdf'),
        ]);
    }

    private function daftarDanJadwalkan(string $tanggal): KomprePendaftaran
    {
        $this->daftar()->assertSessionHas('success');
        $kompre = KomprePendaftaran::sole();
        $this->actingAs($this->admin)->post(route('admin.kompre.periksa', $kompre), ['keputusan' => 'diterima'])->assertSessionHasNoErrors();
        $this->post(route('admin.kompre.jadwal', $kompre), $this->jadwal($tanggal, $this->penguji->id))->assertSessionHasNoErrors();

        return $kompre->fresh();
    }

    private function jadwal(string $tanggal, ?int $pengujiId): array
    {
        return ['tanggal' => $tanggal, 'jam_mulai' => '09:00', 'jam_selesai' => '11:00', 'ruang' => 'Lab 1', 'penguji_id' => $pengujiId];
    }

    private function buatUsulan(string $jalur): UsulanSkripsi
    {
        $mahasiswa = Mahasiswa::create([
            'user_id' => User::factory()->create(['role' => 'mahasiswa'])->id,
            'npm' => 'G1A099991',
            'angkatan' => '2022',
            'jalur' => $jalur,
        ]);
        $dosen = User::factory()->count(4)->create(['role' => 'dosen']);

        return UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Judul Uji',
            'deskripsi' => 'Deskripsi',
            'kbk_id' => $this->kbk->id,
            'jalur' => $jalur,
            'status' => 'approved',
            'is_active' => true,
            'submitted_at' => now()->subYear(),
            'approved_at' => now()->subYear(),
            'pembimbing_utama_id' => $dosen[0]->id,
            'pembimbing_pendamping_id' => $dosen[1]->id,
            'penguji_1_id' => $dosen[2]->id,
            'penguji_2_id' => $dosen[3]->id,
        ]);
    }
}
