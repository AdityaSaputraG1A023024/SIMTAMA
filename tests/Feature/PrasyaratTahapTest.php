<?php

namespace Tests\Feature;

use App\Http\Requests\Mahasiswa\StoreEligibilityRequest;
use App\Models\BerkasMahasiswa;
use App\Models\Bimbingan;
use App\Models\HasilTahap;
use App\Models\JadwalPendaftaran;
use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Models\UsulanSkripsi;
use App\Services\PrasyaratTahapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MemenuhiPrasyaratTahap;
use Tests\TestCase;

class PrasyaratTahapTest extends TestCase
{
    use MemenuhiPrasyaratTahap;
    use RefreshDatabase;

    public static function tahapProvider(): array
    {
        return [
            'sempro' => ['sempro', 'sempro', 'reguler'],
            'semhas' => ['semhas', 'semhas', 'reguler'],
            'sidang' => ['sidang', 'sidang', 'reguler'],
            'publikasi' => ['evaluasi_publikasi', 'evaluasi-publikasi', 'publikasi'],
        ];
    }

    #[DataProvider('tahapProvider')]
    public function test_halaman_dan_filter_penjadwalan_dapat_dibuka(string $tahap, string $slug, string $jalur): void
    {
        $usulan = $this->buatUsulan($jalur);
        $this->penuhiPrasyarat($usulan, $tahap);
        $admin = User::factory()->create(['role' => 'admin']);
        $index = "admin.penjadwalan.{$slug}.index";

        $response = $this->actingAs($admin)->get(route($index))->assertOk();
        $this->assertTrue($response->viewData('mahasiswaList')->contains('id', $usulan->mahasiswa_id));

        $this->post(route("admin.penjadwalan.{$slug}.update", $usulan->mahasiswa), $this->jadwalValid())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route($index));

        $cocok = $this->get(route($index, ['date_from' => '2027-01-11', 'date_to' => '2027-01-11']))->assertOk();
        $this->assertCount(1, $cocok->viewData('mahasiswaList'));
        $lewat = $this->get(route($index, ['date_from' => '2027-01-12']))->assertOk();
        $this->assertCount(0, $lewat->viewData('mahasiswaList'));
    }

    #[DataProvider('tahapProvider')]
    public function test_berkas_pending_tidak_dapat_dijadwalkan(string $tahap, string $slug, string $jalur): void
    {
        $usulan = $this->buatUsulan($jalur);
        $this->penuhiPrasyarat($usulan, $tahap);
        BerkasMahasiswa::query()->where('jenis_berkas', $tahap)->firstOrFail()->update(['status' => 'pending']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route("admin.penjadwalan.{$slug}.update", $usulan->mahasiswa), $this->jadwalValid())
            ->assertForbidden();

        $this->assertFalse(JadwalPendaftaran::query()->where('jenis', $tahap)->exists());
    }

    #[DataProvider('tahapProvider')]
    public function test_filter_status_pendaftaran_admin(string $tahap, string $slug, string $jalur): void
    {
        $usulan = $this->buatUsulan($jalur);
        $this->penuhiPrasyarat($usulan, $tahap);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $jumlah = fn (string $status) => $this
            ->get(route("admin.pendaftaran.{$slug}.index", ['status' => $status]))
            ->assertOk()
            ->viewData('mahasiswaList')
            ->total();

        $this->assertSame([1, 0, 0], [$jumlah('approved'), $jumlah('pending'), $jumlah('rejected')]);

        $berkas = BerkasMahasiswa::query()->where('jenis_berkas', $tahap)->get();
        $berkas[0]->update(['status' => 'pending']);
        $this->assertSame([0, 1, 0], [$jumlah('approved'), $jumlah('pending'), $jumlah('rejected')]);

        $berkas[1]->update(['status' => 'rejected']);
        $this->assertSame([0, 0, 1], [$jumlah('approved'), $jumlah('pending'), $jumlah('rejected')]);
    }

    public function test_hasil_gagal_tidak_membuka_tahap_berikutnya(): void
    {
        $usulan = $this->buatUsulan();
        $this->penuhiPrasyarat($usulan, 'semhas');
        $service = app(PrasyaratTahapService::class);
        $this->assertTrue($service->siapDijadwalkan($usulan->mahasiswa, $usulan, 'semhas'));

        HasilTahap::query()->where('tahap', 'sempro')->update(['status' => 'gagal']);

        $this->assertSame(['Belum lulus Sempro.'], $service->unmet($usulan->mahasiswa, $usulan, 'semhas'));
    }

    public function test_filter_progres_koordinator_sesuai_tahap_terjauh(): void
    {
        $usulan = $this->buatUsulan();
        $kosong = Mahasiswa::create([
            'user_id' => User::factory()->create(['role' => 'mahasiswa'])->id,
            'npm' => 'G1A099998',
            'angkatan' => '2022',
        ]);
        $this->actingAs(User::factory()->create(['role' => 'koordinator']));
        $ids = fn (string $progress) => $this
            ->get(route('koordinator.mahasiswa.index', ['progress' => $progress]))
            ->assertOk()
            ->viewData('mahasiswaList')
            ->pluck('id')
            ->all();

        $this->assertSame([$kosong->id], $ids('belum_mulai'));
        $this->assertSame([$usulan->mahasiswa_id], $ids('bimbingan'));

        $usulan->update(['status' => 'submitted']);
        $this->assertSame([$usulan->mahasiswa_id], $ids('usulan'));

        $usulan->update(['status' => 'approved']);
        $this->setujuiSemuaBerkas($usulan, 'sempro');
        $this->setujuiSemuaBerkas($usulan, 'semhas');
        $this->assertSame([], $ids('sempro'));
        $this->assertSame([$usulan->mahasiswa_id], $ids('semhas'));
    }

    #[DataProvider('eligibilityRouteProvider')]
    public function test_eligibility_yang_disetujui_tidak_dapat_dikirim_ulang(string $route): void
    {
        $mahasiswa = $this->buatUsulan()->mahasiswa;
        $mahasiswa->update(['is_eligible_ta' => true, 'eligible_checked_at' => now(), 'eligibility_verified_at' => now()]);

        $jawaban = array_fill_keys(
            array_keys(StoreEligibilityRequest::QUESTIONS),
            'ya',
        );
        $this->actingAs($mahasiswa->user)
            ->post(route($route), ['declaration' => '1'] + $jawaban)
            ->assertSessionHas('warning');

        $this->assertTrue($mahasiswa->fresh()->is_eligible_ta);
    }

    public static function eligibilityRouteProvider(): array
    {
        return [['mahasiswa.eligibility.store'], ['mahasiswa.enrollment-process.check-eligibility']];
    }

    #[DataProvider('sksProvider')]
    public function test_sks_minimal_per_tahap(string $tahap, string $slug, string $jalur, int $minimal): void
    {
        $usulan = $this->buatUsulan($jalur);
        $this->penuhiPrasyarat($usulan, $tahap);
        $service = app(PrasyaratTahapService::class);

        $this->isiDataAkademik($usulan->mahasiswa, ['sks_lulus' => $minimal]);
        $this->assertSame([], $service->unmet($usulan->mahasiswa, $usulan, $tahap));

        $kurang = $minimal - 1;
        $this->isiDataAkademik($usulan->mahasiswa, ['sks_lulus' => $kurang]);
        $this->assertSame(
            ["SKS lulus baru {$kurang} dari minimal {$minimal} SKS."],
            $service->unmet($usulan->mahasiswa, $usulan, $tahap),
        );

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route("admin.penjadwalan.{$slug}.update", $usulan->mahasiswa), $this->jadwalValid())
            ->assertForbidden();
    }

    public static function sksProvider(): array
    {
        return [
            'sempro' => ['sempro', 'sempro', 'reguler', 132],
            'semhas' => ['semhas', 'semhas', 'reguler', 138],
            'sidang' => ['sidang', 'sidang', 'reguler', 138],
            'publikasi' => ['evaluasi_publikasi', 'evaluasi-publikasi', 'publikasi', 138],
        ];
    }

    public function test_sempro_memerlukan_mata_kuliah_peminatan(): void
    {
        $usulan = $this->buatUsulan();
        $this->penuhiPrasyarat($usulan, 'sempro', denganBerkas: false);
        $service = app(PrasyaratTahapService::class);
        $unmet = function (int $mk, int $sks) use ($usulan, $service) {
            $this->isiDataAkademik($usulan->mahasiswa, ['mk_peminatan' => $mk, 'sks_peminatan' => $sks]);

            return count($service->unmet($usulan->mahasiswa, $usulan, 'sempro'));
        };

        $this->assertSame([0, 1, 1], [$unmet(3, 9), $unmet(2, 9), $unmet(3, 8)]);
    }

    public function test_bimbingan_dihitung_terpisah_dan_hanya_setelah_tahap_sebelumnya(): void
    {
        $usulan = $this->buatUsulan();
        $this->isiDataAkademik($usulan->mahasiswa);
        $service = app(PrasyaratTahapService::class);
        $unmet = fn (string $tahap) => $service->unmet($usulan->mahasiswa, $usulan, $tahap);

        $this->isiBimbingan($usulan, 'PU', 10, now()->subDays(20));
        $this->isiBimbingan($usulan, 'PP', 9, now()->subDays(20));
        $this->assertSame(['Bimbingan disetujui baru PU 10/10 dan PP 9/10.'], $unmet('sempro'));

        $pending = fn () => Bimbingan::query()->latest('id')->first();
        $this->isiBimbingan($usulan, 'PP', 1, now()->subDays(20));
        $pending()->update(['status' => 'pending']);
        $this->assertCount(1, $unmet('sempro'));
        $pending()->update(['status' => 'approved']);
        $this->assertSame([], $unmet('sempro'));

        // Bimbingan sebelum dan pada hari Sempro tidak dihitung untuk Semhas.
        $this->luluskanTahap($usulan, 'sempro', now()->subDays(10));
        $this->isiBimbingan($usulan, 'PU', 10, now()->subDays(10));
        $this->assertSame(['Bimbingan disetujui sejak Sempro baru PU 0/10 dan PP 0/10.'], $unmet('semhas'));
        $this->isiBimbingan($usulan, 'PU', 10, now()->subDays(9));
        $this->isiBimbingan($usulan, 'PP', 10, now());
        $this->assertSame([], $unmet('semhas'));

        $this->actingAs($usulan->mahasiswa->user)
            ->get(route('mahasiswa.bimbingan.index'))->assertOk()->assertSee('Semhas')->assertSee('10/10');
    }

    public function test_sidang_publikasi_menunggu_tiga_bulan_sejak_sempro(): void
    {
        $usulan = $this->buatUsulan('publikasi');
        $this->penuhiPrasyarat($usulan, 'evaluasi_publikasi');
        JadwalPendaftaran::query()->where('jenis', 'sempro')->update(['tanggal' => '2026-08-31']);
        Bimbingan::query()->update(['tanggal_bimbingan' => '2026-09-15']);
        $unmet = fn () => app(PrasyaratTahapService::class)->unmet($usulan->mahasiswa, $usulan, 'evaluasi_publikasi');

        $this->travelTo('2026-11-29 23:00');
        $this->assertSame(['Sidang Publikasi baru dapat diajukan 3 bulan setelah Sempro, mulai 30 November 2026.'], $unmet());
        $this->travelTo('2026-11-30 07:00');
        $this->assertSame([], $unmet());
    }

    public function test_loa_wajib_disetujui_sebelum_sidang_publikasi(): void
    {
        $usulan = $this->buatUsulan('publikasi');
        $this->penuhiPrasyarat($usulan, 'evaluasi_publikasi');
        $service = app(PrasyaratTahapService::class);
        $this->assertTrue($service->siapDijadwalkan($usulan->mahasiswa, $usulan, 'evaluasi_publikasi'));

        BerkasMahasiswa::query()->where('nama_berkas', 'like', '%LoA%')->sole()->update(['status' => 'rejected']);
        $this->assertFalse($service->siapDijadwalkan($usulan->mahasiswa, $usulan, 'evaluasi_publikasi'));
    }

    public function test_admin_memverifikasi_data_akademik(): void
    {
        $mahasiswa = $this->buatUsulan()->mahasiswa;
        $admin = User::factory()->create(['role' => 'admin']);
        $data = [
            'sks_lulus' => 132,
            'ipk' => '3.10',
            'ada_nilai_d_e' => '0',
            'nilai_metodologi' => 'B+',
            'mk_skripsi_di_krs' => '1',
            'mk_peminatan' => 3,
            'sks_peminatan' => 9,
        ];
        $url = route('admin.mahasiswa.data-akademik', $mahasiswa);

        $this->actingAs($mahasiswa->user)->put($url, $data)->assertForbidden();
        $this->actingAs($admin)->put($url, ['ipk' => 4.5] + $data)->assertSessionHasErrors('ipk');
        $this->assertNull($mahasiswa->fresh()->dataAkademik);

        $this->put($url, $data)->assertSessionHasNoErrors();
        $this->put($url, ['sks_lulus' => 133] + $data)->assertSessionHasNoErrors();

        $tersimpan = $mahasiswa->fresh()->dataAkademik;
        $this->assertSame([133, '3.10', $admin->id], [$tersimpan->sks_lulus, $tersimpan->ipk, $tersimpan->diverifikasi_oleh]);
        $this->get(route('admin.mahasiswa.show', $mahasiswa))->assertOk()->assertSee('Data Akademik')->assertSee('133');
    }

    public function test_alur_eligibility_dan_filter_menunggu(): void
    {
        $mahasiswa = $this->buatUsulan()->mahasiswa;
        $admin = User::factory()->create(['role' => 'admin']);
        $jawaban = array_fill_keys(array_keys(StoreEligibilityRequest::QUESTIONS), 'ya') + ['declaration' => '1'];
        $menunggu = fn () => $this->actingAs($admin)
            ->get(route('admin.mahasiswa.index', ['eligibility' => 'menunggu']))
            ->assertOk()->viewData('mahasiswaList')->total();

        $this->assertSame(0, $menunggu());
        $this->actingAs($mahasiswa->user)
            ->post(route('mahasiswa.eligibility.store'), ['has_pa_recommendation' => 'tidak'] + $jawaban)
            ->assertSessionHas('success');
        $this->assertSame(1, $menunggu());

        $verifikasi = route('admin.mahasiswa.verify-eligibility', $mahasiswa);
        $this->post($verifikasi, ['is_eligible_ta' => 1])->assertSessionHasErrors('is_eligible_ta');
        $this->post($verifikasi, ['is_eligible_ta' => 0])->assertSessionHasNoErrors();

        $this->actingAs($mahasiswa->fresh()->user)->post(route('mahasiswa.eligibility.store'), $jawaban);
        $this->actingAs($admin)->post($verifikasi, ['is_eligible_ta' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($mahasiswa->fresh()->is_eligible_ta);
        $this->assertSame(0, $menunggu());
    }

    private function jadwalValid(): array
    {
        return [
            'tanggal' => '2027-01-11',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'ruang' => 'R1',
            'status' => JadwalPendaftaran::STATUS_DONE,
        ];
    }

    private function buatUsulan(string $jalur = 'reguler'): UsulanSkripsi
    {
        $mahasiswa = Mahasiswa::create([
            'user_id' => User::factory()->create(['role' => 'mahasiswa'])->id,
            'npm' => 'G1A099999',
            'angkatan' => '2022',
            'jalur' => $jalur,
            'jalur_selected_at' => now(),
        ]);
        $dosen = User::factory()->count(4)->create(['role' => 'dosen']);

        return UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Judul Uji',
            'deskripsi' => 'Deskripsi',
            'kbk_id' => KBK::create(['kode' => 'UJI', 'nama' => 'KBK Uji'])->id,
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
