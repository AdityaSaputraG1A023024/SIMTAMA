<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Services\PrasyaratTahapService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoAkademikSeeder;
use Database\Seeders\ScenarioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScenarioSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_scenario_seeder_creates_four_scenarios(): void
    {
        $this->seedScenarioData();

        // Get 4 mahasiswa used by scenarios
        $mahasiswaList = Mahasiswa::orderBy('id')->limit(4)->get();
        $this->assertCount(4, $mahasiswaList);

        // Check each mahasiswa has exactly one active usulan
        foreach ($mahasiswaList as $mhs) {
            $activeCount = $mhs->usulanSkripsi()->where('is_active', true)->count();
            $this->assertEquals(1, $activeCount, "Mahasiswa {$mhs->id} should have exactly 1 active usulan");
        }
    }

    public function test_scenario_1_failed_sempro_reset(): void
    {
        $this->seedScenarioData();
        $mhs1 = Mahasiswa::orderBy('id')->first();

        // Check old cancelled usulan exists
        $oldUsulan = $mhs1->usulanSkripsi()->where('status', 'cancelled')->first();
        $this->assertNotNull($oldUsulan);
        $this->assertEquals('sempro_gagal', $oldUsulan->restart_reason_code);
        $this->assertFalse($oldUsulan->is_active);
        $this->assertNotNull($oldUsulan->restart_ready_at);

        // Check full team is assigned to old usulan
        $this->assertNotNull($oldUsulan->pembimbing_utama_id);
        $this->assertNotNull($oldUsulan->pembimbing_pendamping_id);
        $this->assertNotNull($oldUsulan->penguji_1_id);
        $this->assertNotNull($oldUsulan->penguji_2_id);

        // Check sempro berkas attached to old usulan
        $semproBerkas = $oldUsulan->berkas()->where('jenis_berkas', 'sempro')->count();
        $this->assertGreaterThan(0, $semproBerkas);

        // Check sempro jadwal exists
        $semproJadwal = $oldUsulan->jadwalPendaftaran()->where('jenis', 'sempro')->first();
        $this->assertNotNull($semproJadwal);

        // Check penilaian_tahap records for sempro (failed)
        $penilaian = $oldUsulan->penilaianTahap()->where('tahap', 'sempro')->get();
        $this->assertCount(4, $penilaian, "Should have 4 penilaian records for failed sempro");
        foreach ($penilaian as $p) {
            $this->assertEquals('gagal', $p->status);
        }

        // Check HasilTahap marks failed sempro
        $hasil = $oldUsulan->hasilTahap()->where('tahap', 'sempro')->first();
        $this->assertNotNull($hasil);
        $this->assertEquals('gagal', $hasil->status);

        // Check new active draft usulan exists
        $newUsulan = $mhs1->usulanSkripsi()->where('status', 'draft')->where('is_active', true)->first();
        $this->assertNotNull($newUsulan);
        $this->assertTrue($newUsulan->is_active);
    }

    public function test_scenario_2_ready_for_validation(): void
    {
        $this->seedScenarioData();
        $mhs2 = Mahasiswa::orderBy('id')->skip(1)->first();

        $usulan = $mhs2->usulanSkripsi()->where('is_active', true)->first();
        $this->assertNotNull($usulan);
        $this->assertEquals('submitted', $usulan->status);
        $this->assertTrue($usulan->is_active);

        // Check pending berkas
        $berkas = $usulan->berkas()->where('status', 'pending')->count();
        $this->assertGreaterThan(0, $berkas);

        // No jadwal or penilaian
        $jadwal = $usulan->jadwalPendaftaran()->count();
        $penilaian = $usulan->penilaianTahap()->count();
        $this->assertEquals(0, $jadwal);
        $this->assertEquals(0, $penilaian);
    }

    public function test_scenario_3_ready_for_scheduling(): void
    {
        $this->seedScenarioData();
        $mhs3 = Mahasiswa::orderBy('id')->skip(2)->first();

        $usulan = $mhs3->usulanSkripsi()->where('is_active', true)->first();
        $this->assertNotNull($usulan);
        $this->assertEquals('approved', $usulan->status);
        $this->assertTrue($usulan->is_active);

        // Check full team assigned
        $this->assertNotNull($usulan->pembimbing_utama_id);
        $this->assertNotNull($usulan->pembimbing_pendamping_id);
        $this->assertNotNull($usulan->penguji_1_id);
        $this->assertNotNull($usulan->penguji_2_id);

        // Check approved sempro berkas
        $semproBerkas = $usulan->berkas()
            ->where('jenis_berkas', 'sempro')
            ->where('status', 'approved')
            ->count();
        $this->assertGreaterThan(0, $semproBerkas);

        $this->assertNull(app(PrasyaratTahapService::class)->alasanBelumSiapDijadwalkan($mhs3, $usulan, 'sempro'));

        // No jadwal created yet
        $jadwal = $usulan->jadwalPendaftaran()->count();
        $this->assertEquals(0, $jadwal);
    }

    public function test_scenario_4_sidang_failed_twice_reset(): void
    {
        $this->seedScenarioData();
        $mhs4 = Mahasiswa::orderBy('id')->skip(3)->first();

        // Check old cancelled usulan
        $oldUsulan = $mhs4->usulanSkripsi()->where('status', 'cancelled')->first();
        $this->assertNotNull($oldUsulan);
        $this->assertEquals('sidang_gagal_dua_kali', $oldUsulan->restart_reason_code);
        $this->assertFalse($oldUsulan->is_active);

        // Check full team on old usulan
        $this->assertNotNull($oldUsulan->pembimbing_utama_id);
        $this->assertNotNull($oldUsulan->pembimbing_pendamping_id);
        $this->assertNotNull($oldUsulan->penguji_1_id);
        $this->assertNotNull($oldUsulan->penguji_2_id);

        // Check sidang berkas
        $sidangBerkas = $oldUsulan->berkas()->where('jenis_berkas', 'sidang')->count();
        $this->assertGreaterThan(0, $sidangBerkas);

        // Check sidang jadwal
        $sidangJadwal = $oldUsulan->jadwalPendaftaran()->where('jenis', 'sidang')->first();
        $this->assertNotNull($sidangJadwal);

        // Check penilaian_tahap for failed sidang
        $penilaian = $oldUsulan->penilaianTahap()->where('tahap', 'sidang')->get();
        $this->assertCount(4, $penilaian);
        foreach ($penilaian as $p) {
            $this->assertEquals('gagal', $p->status);
        }

        // Check HasilTahap shows two failed attempts
        $hasil = $oldUsulan->hasilTahap()->where('tahap', 'sidang')->get();
        $this->assertCount(2, $hasil, "Should have 2 failed sidang attempts");
        foreach ($hasil as $h) {
            $this->assertEquals('gagal', $h->status);
        }

        // Check new active draft usulan
        $newUsulan = $mhs4->usulanSkripsi()->where('status', 'draft')->where('is_active', true)->first();
        $this->assertNotNull($newUsulan);
        $this->assertTrue($newUsulan->is_active);
    }

    public function test_data_demo_memenuhi_prasyarat_tahap_yang_dijadwalkan(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoAkademikSeeder::class);
        [$budi, $ani] = Mahasiswa::orderBy('id')->limit(2)->get();
        $prasyarat = app(PrasyaratTahapService::class);

        $this->assertNull($prasyarat->alasanBelumSiapDijadwalkan($budi, $budi->latestActiveUsulan(), 'sempro'));
        $this->assertNull($prasyarat->alasanBelumSiapDijadwalkan($ani, $ani->latestActiveUsulan(), 'evaluasi_publikasi'));
    }

    private function seedScenarioData(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(ScenarioSeeder::class);
    }
}
