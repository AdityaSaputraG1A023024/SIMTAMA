<?php

namespace Tests\Feature;

use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PeriodeOtomatisTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{0: string, 1: bool}> */
    public static function tanggal(): array
    {
        return [
            // Agustus 2026 dimulai hari Sabtu: hari kerja pertama 3, kelima 7.
            'Sabtu tanggal 1' => ['2026-08-01', false],
            'hari kerja pertama' => ['2026-08-03', true],
            'hari kerja kelima' => ['2026-08-07', true],
            'sesudahnya' => ['2026-08-08', false],
            // September 2026 dimulai hari Selasa: melewati akhir pekan sampai Senin tanggal 7.
            'awal bulan hari kerja' => ['2026-09-01', true],
            'kelima setelah akhir pekan' => ['2026-09-07', true],
            'hari keenam' => ['2026-09-08', false],
        ];
    }

    #[DataProvider('tanggal')]
    public function test_periode_otomatis_buka_lima_hari_kerja_pertama(string $tanggal, bool $buka): void
    {
        $this->travelTo("{$tanggal} 10:00");

        $this->assertSame($buka, (new Periode(['is_open' => true, 'otomatis' => true]))->isCurrentlyOpen());
        $this->assertFalse((new Periode(['is_open' => false, 'otomatis' => true]))->isCurrentlyOpen());
    }

    public function test_rentang_menunjuk_bulan_depan_setelah_bulan_ini_lewat(): void
    {
        $this->travelTo('2026-07-31 10:00');

        $this->assertSame('03 Agt 2026 - 07 Agt 2026', (new Periode(['otomatis' => true]))->rentangLabel());
    }

    public function test_admin_hanya_bisa_mengaktifkan_otomatis_pada_seminar_dan_sidang(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $sempro = Periode::updateOrCreate(['jenis' => 'pendaftaran_sempro'], ['is_open' => true]);
        $kompre = Periode::updateOrCreate(['jenis' => 'pendaftaran_kompre'], ['is_open' => true]);

        $this->actingAs($admin)->put(route('admin.periode.update', $sempro), ['is_open' => 1, 'otomatis' => 1])->assertSessionHasNoErrors();
        $this->put(route('admin.periode.update', $kompre), ['is_open' => 1, 'otomatis' => 1])->assertSessionHasErrors('otomatis');

        $this->assertTrue($sempro->fresh()->otomatis);
        $this->assertFalse($kompre->fresh()->otomatis);
        $this->get(route('admin.periode.index'))->assertOk()->assertSee('5 hari kerja pertama');
    }
}
