<?php

namespace Tests\Feature\Dosen;

use App\Models\HasilTahap;
use App\Models\JadwalPendaftaran;
use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\PenilaianTahap;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TahapBimbinganControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_reguler_usulan_only_shows_sempro_semhas_and_sidang(): void
    {
        $context = $this->createTahapContext('reguler');

        $response = $this->actingAs($context['pembimbing_utama'])
            ->get(route('dosen.bimbingan.hasil-tahap.show', $context['usulan']));

        $response->assertOk();
        $response->assertSee('Jalur Reguler');
        $response->assertSee('Sempro');
        $response->assertSee('Semhas');
        $response->assertSee('Sidang');
        $response->assertDontSee('Sidang Publikasi');
    }

    public function test_publikasi_usulan_only_shows_sempro_and_evaluasi_publikasi(): void
    {
        $context = $this->createTahapContext('publikasi');

        $response = $this->actingAs($context['pembimbing_utama'])
            ->get(route('dosen.bimbingan.hasil-tahap.show', $context['usulan']));

        $response->assertOk();
        $response->assertSee('Jalur Publikasi');
        $response->assertSee('Sempro');
        $response->assertSee('Sidang Publikasi');
        $response->assertDontSee('Semhas');
        $this->assertDoesNotMatchRegularExpression('/>\s*Sidang\s*</', $response->getContent());
    }

    public function test_only_assigned_pembimbing_can_access_tahap_bimbingan_page(): void
    {
        $context = $this->createTahapContext('reguler');
        $otherDosen = User::factory()->create(['role' => 'dosen']);

        $this->actingAs($otherDosen)
            ->get(route('dosen.bimbingan.hasil-tahap.show', $context['usulan']))
            ->assertForbidden();
    }

    private function createTahapContext(?string $jalur): array
    {
        $pembimbingUtama = User::factory()->create(['role' => 'dosen', 'name' => 'Pembimbing Utama']);
        $pembimbingPendamping = User::factory()->create(['role' => 'dosen', 'name' => 'Pembimbing Pendamping']);
        $penguji1 = User::factory()->create(['role' => 'dosen', 'name' => 'Penguji 1']);
        $penguji2 = User::factory()->create(['role' => 'dosen', 'name' => 'Penguji 2']);
        $mahasiswaUser = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Bimbingan']);

        $mahasiswa = Mahasiswa::create([
            'user_id' => $mahasiswaUser->id,
            'npm' => 'G1A021777',
            'angkatan' => '2021',
            'jalur' => $jalur,
            'jalur_selected_at' => now(),
        ]);

        $kbk = KBK::create([
            'kode' => 'RPLTB',
            'nama' => 'Rekayasa Perangkat Lunak Tahap',
            'deskripsi' => 'KBK tahap bimbingan',
        ]);

        $usulan = UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Usulan Tahap Bimbingan',
            'deskripsi' => 'Deskripsi usulan tahap bimbingan',
            'kbk_id' => $kbk->id,
            'jalur' => $jalur,
            'status' => 'approved',
            'is_active' => true,
            'submitted_at' => now()->subDays(10),
            'approved_at' => now()->subDays(7),
            'pembimbing_utama_id' => $pembimbingUtama->id,
            'pembimbing_pendamping_id' => $pembimbingPendamping->id,
            'penguji_1_id' => $penguji1->id,
            'penguji_2_id' => $penguji2->id,
        ]);

        foreach (['sempro', 'semhas', 'sidang', 'evaluasi_publikasi'] as $index => $tahap) {
            PenilaianTahap::create([
                'usulan_skripsi_id' => $usulan->id,
                'tahap' => $tahap,
                'dosen_id' => $penguji1->id,
                'peran' => PenilaianTahap::ROLE_PENGUJI_1,
                'status' => 'lulus',
                'catatan' => 'Catatan ' . $tahap,
                'submitted_at' => now()->subDays($index + 1),
            ]);

            HasilTahap::create([
                'usulan_skripsi_id' => $usulan->id,
                'tahap' => $tahap,
                'status' => 'lulus',
                'percobaan_ke' => in_array($tahap, ['sidang', 'evaluasi_publikasi'], true) ? 1 : null,
                'ditentukan_oleh' => $penguji1->id,
                'catatan' => 'Hasil ' . $tahap,
                'created_at' => now()->subDays($index + 1),
            ]);

            JadwalPendaftaran::create([
                'mahasiswa_id' => $mahasiswa->id,
                'usulan_skripsi_id' => $usulan->id,
                'jenis' => $tahap,
                'status' => JadwalPendaftaran::STATUS_DONE,
                'tanggal' => now()->toDateString(),
                'pembimbing_utama' => $pembimbingUtama->name,
                'pembimbing_pendamping' => $pembimbingPendamping->name,
                'penguji_1' => $penguji1->name,
                'penguji_2' => $penguji2->name,
            ]);
        }

        return [
            'usulan' => $usulan,
            'pembimbing_utama' => $pembimbingUtama,
        ];
    }
}
