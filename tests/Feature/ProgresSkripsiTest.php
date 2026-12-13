<?php

namespace Tests\Feature;

use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Models\UsulanSkripsi;
use App\Services\ProgresSkripsiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MemenuhiPrasyaratTahap;
use Tests\TestCase;

class ProgresSkripsiTest extends TestCase
{
    use MemenuhiPrasyaratTahap;
    use RefreshDatabase;

    public function test_tahap_mengikuti_jalur(): void
    {
        $service = app(ProgresSkripsiService::class);

        foreach (['reguler' => ['sempro', 'semhas', 'sidang'], 'publikasi' => ['sempro', 'evaluasi_publikasi']] as $jalur => $tahap) {
            $usulan = $this->usulan($jalur);
            $this->assertSame($tahap, array_keys($service->tahap($usulan->mahasiswa, $usulan)));
        }

        $tanpaJalur = new Mahasiswa;
        $this->assertSame([], $service->tahap($tanpaJalur, null));
    }

    public function test_state_tahap_dari_syarat_sampai_selesai(): void
    {
        $usulan = $this->usulan();
        $this->assertSame(['current', 'upcoming', 'upcoming'], $this->state($usulan));
        $this->dashboard($usulan)
            ->assertSee('Data akademik belum diverifikasi admin.')
            ->assertSee('Lanjutkan Bimbingan')
            ->assertSee('Ujian Komprehensif');

        $this->penuhiPrasyarat($usulan, 'sempro', denganBerkas: false);
        $this->dashboard($usulan)->assertSee('Syarat terpenuhi. Daftar saat periode dibuka.')->assertSee('Buka Sempro');

        $hasil = $this->luluskanTahap($usulan, 'sempro');
        $hasil->update(['keputusan' => 'minor', 'batas_waktu' => '2027-01-20']);
        $this->assertSame('warning', $this->state($usulan)[0]);
        $this->dashboard($usulan)->assertSee('Selesaikan Revisi')->assertSee('20 Januari 2027');

        $hasil->update(['keputusan' => null]);
        $this->assertSame(['done', 'current', 'upcoming'], $this->state($usulan));

        $this->luluskanTahap($usulan, 'semhas');
        $this->luluskanTahap($usulan, 'sidang');
        $this->dashboard($usulan)->assertSee('Berkas akhir perlu dilengkapi.');
        $usulan->update(['selesai_at' => now()]);
        $this->dashboard($usulan)->assertSee('Skripsi dinyatakan selesai pada');
    }

    public function test_tahap_ulang_menampilkan_batas_waktu(): void
    {
        $usulan = $this->usulan();
        $this->luluskanTahap($usulan, 'sempro')->update(['status' => 'gagal', 'keputusan' => 'ulang', 'batas_waktu' => '2027-06-14']);

        $this->dashboard($usulan)->assertSee('Perlu diulang, paling lambat 14 Juni 2027.');
    }

    public function test_koordinator_melihat_syarat_dan_menyaring_yang_selesai(): void
    {
        $usulan = $this->usulan();
        $this->isiDataAkademik($usulan->mahasiswa, ['sks_lulus' => 131]);
        $this->actingAs(User::factory()->create(['role' => 'koordinator']));
        $detail = route('koordinator.mahasiswa.show', $usulan->mahasiswa);

        $this->get($detail)->assertOk()
            ->assertSee('SKS lulus baru 131 dari minimal 132 SKS.')
            ->assertSee('Ujian Komprehensif')
            ->assertDontSee('Belum Mulai');
        $this->get(route('koordinator.mahasiswa.index', ['progress' => 'selesai']))->assertOk()->assertDontSee($usulan->mahasiswa->npm);

        $usulan->update(['selesai_at' => now()]);
        $this->get(route('koordinator.mahasiswa.index', ['progress' => 'selesai']))->assertSee($usulan->mahasiswa->npm);
        $this->get(route('koordinator.mahasiswa.index', ['progress' => 'bimbingan']))->assertDontSee($usulan->mahasiswa->npm);
    }

    /** @return list<string> */
    private function state(UsulanSkripsi $usulan): array
    {
        return array_column(app(ProgresSkripsiService::class)->tahap($usulan->mahasiswa, $usulan->fresh()), 'state');
    }

    private function dashboard(UsulanSkripsi $usulan)
    {
        return $this->actingAs($usulan->mahasiswa->user->fresh())->get(route('mahasiswa.dashboard'))->assertOk();
    }

    private function usulan(string $jalur = 'reguler'): UsulanSkripsi
    {
        $dosen = User::factory()->count(4)->create(['role' => 'dosen']);
        $mahasiswa = Mahasiswa::create([
            'user_id' => User::factory()->create(['role' => 'mahasiswa'])->id,
            'npm' => 'G1A0'.fake()->unique()->numerify('#####'), 'angkatan' => '2022', 'jalur' => $jalur, 'jalur_selected_at' => now(),
            'is_eligible_ta' => true, 'eligible_checked_at' => now(), 'eligibility_verified_at' => now(),
        ]);

        return UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id, 'judul' => 'Judul Progres', 'deskripsi' => 'Deskripsi',
            'kbk_id' => KBK::firstOrCreate(['kode' => 'PG1'], ['nama' => 'KBK Progres'])->id, 'jalur' => $jalur,
            'status' => 'approved', 'is_active' => true, 'submitted_at' => now(), 'approved_at' => now(),
            'pembimbing_utama_id' => $dosen[0]->id, 'pembimbing_pendamping_id' => $dosen[1]->id,
            'penguji_1_id' => $dosen[2]->id, 'penguji_2_id' => $dosen[3]->id,
        ]);
    }
}
