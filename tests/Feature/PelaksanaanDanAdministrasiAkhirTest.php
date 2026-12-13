<?php

namespace Tests\Feature;

use App\Models\BerkasAkhir;
use App\Models\JadwalPendaftaran;
use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\PelaksanaanSeminar;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MemenuhiPrasyaratTahap;
use Tests\TestCase;

class PelaksanaanDanAdministrasiAkhirTest extends TestCase
{
    use MemenuhiPrasyaratTahap;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    /** @return array<string, array{0: int, 1: int, 2: int, 3: int, 4: int}> belum keduanya, belum semhas, lainnya, dosen luring, jumlah kekurangan */
    public static function pelaksanaan(): array
    {
        return [
            'ketentuan 1 tepat di batas' => [10, 5, 0, 3, 0],
            'ketentuan 2 tepat di batas' => [15, 0, 0, 4, 0],
            'total kurang satu' => [10, 4, 0, 3, 2],
            'total cukup tetapi belum sempro kurang' => [9, 6, 0, 3, 1],
            'dosen luring dua' => [15, 0, 0, 2, 1],
            'diisi audiens yang sudah semhas' => [10, 0, 10, 4, 1],
        ];
    }

    #[DataProvider('pelaksanaan')]
    public function test_ketentuan_audiens_dan_dosen_luring(int $belumKeduanya, int $belumSemhas, int $lainnya, int $luring, int $jumlah): void
    {
        $pelaksanaan = new PelaksanaanSeminar([
            'audiens_belum_keduanya' => $belumKeduanya, 'audiens_belum_semhas' => $belumSemhas, 'audiens_lainnya' => $lainnya,
            'dosen_luring' => array_slice(['pembimbing_utama', 'pembimbing_pendamping', 'penguji_1', 'penguji_2'], 0, $luring),
            'foto_depan' => 'a.jpg', 'foto_belakang' => 'b.jpg',
        ]);

        $this->assertCount($jumlah, $pelaksanaan->kekurangan());
    }

    public function test_admin_mencatat_pelaksanaan_seminar(): void
    {
        $jadwal = $this->jadwal($this->usulan(), 'sempro');
        $data = ['audiens_belum_keduanya' => 15, 'audiens_belum_semhas' => 0, 'audiens_lainnya' => 0, 'dosen_luring' => ['penguji_1', 'penguji_2', 'pembimbing_utama']];
        $url = route('admin.pelaksanaan.update', $jadwal);
        $this->actingAs($this->admin);

        $this->get(route('admin.monitoring-tahap.index'))->assertOk()->assertSee('Catatan pelaksanaan');
        $this->get(route('admin.pelaksanaan.edit', $jadwal))->assertOk();
        $this->post($url, [...$data, 'dosen_luring' => ['rektor']])->assertSessionHasErrors('dosen_luring.0');
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->get(route('admin.pelaksanaan.edit', $jadwal))->assertSee('Foto dari bagian depan ruangan belum ada.');
        $this->get(route('admin.monitoring-tahap.index'))->assertSee('Belum sesuai panduan');

        $foto = fn () => UploadedFile::fake()->createWithContent('foto.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        $this->post($url, [...$data, 'foto_depan' => $foto(), 'foto_belakang' => $foto()])->assertSessionHasNoErrors();
        $this->get(route('admin.pelaksanaan.edit', $jadwal))->assertSee('sesuai panduan')->assertDontSee('Belum sesuai panduan');
        $this->get(route('admin.pelaksanaan.foto', [$jadwal, 'depan']))->assertOk();

        // Foto yang diganti tidak tertinggal, foto lain tetap ada.
        $this->post($url, [...$data, 'foto_depan' => $foto()])->assertSessionHasNoErrors();
        $this->assertCount(2, Storage::disk('local')->allFiles("pelaksanaan/{$jadwal->id}"));

        $this->actingAs($jadwal->mahasiswa->user)->post($url, $data)->assertForbidden();
    }

    public function test_pelaksanaan_hanya_untuk_seminar_yang_sudah_tiba_harinya(): void
    {
        $usulan = $this->usulan();
        $this->actingAs($this->admin);

        $this->get(route('admin.pelaksanaan.edit', $this->jadwal($usulan, 'sempro', 1)))->assertForbidden();
        $this->get(route('admin.pelaksanaan.edit', $this->jadwal($usulan, 'sidang')))->assertNotFound();
    }

    public function test_administrasi_akhir_terkunci_sampai_lulus_sidang_dan_revisi_tuntas(): void
    {
        $usulan = $this->usulan();
        $mahasiswa = $usulan->mahasiswa->user;
        $this->unggah($usulan, 'naskah_akhir')->assertForbidden();
        $this->actingAs($mahasiswa)->get(route('mahasiswa.administrasi-akhir.index'))->assertOk()->assertSee('setelah Anda lulus sidang');

        $hasil = $this->luluskanTahap($usulan, 'sidang');
        $hasil->update(['keputusan' => 'minor']);
        $this->unggah($usulan, 'naskah_akhir')->assertForbidden();

        $hasil->update(['keputusan' => null]);
        $this->unggah($usulan, 'artikel')->assertForbidden(); // Bukan berkas jalur reguler.
        $this->unggah($usulan, 'naskah_akhir')->assertSessionHas('success');
    }

    public function test_skripsi_selesai_setelah_semua_berkas_wajib_disetujui(): void
    {
        $usulan = $this->usulan();
        $this->luluskanTahap($usulan, 'sidang');
        $selesai = route('admin.administrasi-akhir.selesai', $usulan);

        $this->unggah($usulan, 'naskah_akhir');
        $naskah = BerkasAkhir::query()->sole();
        $this->actingAs($this->admin)->post($selesai)->assertForbidden();
        $this->post(route('admin.administrasi-akhir.update', $naskah), ['status' => 'ditolak'])->assertSessionHasErrors('catatan', null, 'naskah_akhir');
        $this->post(route('admin.administrasi-akhir.update', $naskah), ['status' => 'ditolak', 'catatan' => 'Belum bertanda tangan']);

        // Unggah ulang mengganti berkas lama dan kembali menunggu.
        $this->unggah($usulan, 'naskah_akhir')->assertSessionHas('success');
        $this->assertSame('menunggu', $naskah->fresh()->status);
        $this->assertCount(1, Storage::disk('local')->allFiles("berkas-akhir/{$usulan->id}"));
        $this->unggah($usulan, 'halaman_pengesahan');

        $this->actingAs($this->admin)->get(route('admin.administrasi-akhir.index'))->assertOk()->assertSee('2 perlu diperiksa');
        foreach (BerkasAkhir::all() as $berkas) {
            $this->post(route('admin.administrasi-akhir.update', $berkas), ['status' => 'disetujui'])->assertSessionHasNoErrors();
        }
        $this->unggah($usulan, 'naskah_akhir')->assertForbidden();

        $this->actingAs($this->admin)->get(route('admin.administrasi-akhir.show', $usulan))->assertSee('Nyatakan Skripsi Selesai');
        $this->post($selesai)->assertSessionHas('success');
        $this->assertNotNull($usulan->fresh()->selesai_at);
        $this->post($selesai)->assertForbidden();
        $this->post(route('admin.administrasi-akhir.update', $naskah), ['status' => 'ditolak', 'catatan' => 'x'])->assertForbidden();
        $this->actingAs($usulan->mahasiswa->user)->get(route('mahasiswa.administrasi-akhir.index'))->assertOk()->assertSee('dinyatakan selesai pada');
    }

    public function test_jalur_publikasi_memerlukan_lampiran_tabel_3_6_dan_berkas_tidak_bisa_dibuka_orang_lain(): void
    {
        $usulan = $this->usulan('publikasi');
        $this->luluskanTahap($usulan, 'evaluasi_publikasi');
        foreach (['naskah_akhir', 'halaman_pengesahan'] as $jenis) {
            $this->unggah($usulan, $jenis);
        }
        BerkasAkhir::query()->update(['status' => 'disetujui']);

        $this->actingAs($this->admin)->get(route('admin.administrasi-akhir.show', $usulan))->assertOk()->assertSee('Letter of Acceptance (LoA) belum diunggah.');
        $this->post(route('admin.administrasi-akhir.selesai', $usulan))->assertForbidden();

        $url = route('berkas-akhir.dokumen', BerkasAkhir::query()->firstOrFail());
        $this->get($url)->assertOk();
        $this->actingAs($usulan->mahasiswa->user)->get($url)->assertOk();
        $this->actingAs($this->usulan('publikasi')->mahasiswa->user)->get($url)->assertForbidden();
    }

    private function unggah(UsulanSkripsi $usulan, string $jenis)
    {
        return $this->actingAs($usulan->mahasiswa->user)
            ->post(route('mahasiswa.administrasi-akhir.store', $jenis), ['file' => UploadedFile::fake()->create("{$jenis}.pdf", 10, 'application/pdf')]);
    }

    private function jadwal(UsulanSkripsi $usulan, string $tahap, int $hari = 0): JadwalPendaftaran
    {
        return JadwalPendaftaran::create([
            'mahasiswa_id' => $usulan->mahasiswa_id, 'usulan_skripsi_id' => $usulan->id, 'jenis' => $tahap, 'attempt_ke' => 1,
            'status' => JadwalPendaftaran::STATUS_DONE, 'tanggal' => today()->addDays($hari), 'jam_mulai' => '09:00', 'jam_selesai' => '11:00',
        ]);
    }

    private function usulan(string $jalur = 'reguler'): UsulanSkripsi
    {
        $dosen = User::factory()->count(4)->create(['role' => 'dosen']);
        $mahasiswa = Mahasiswa::create([
            'user_id' => User::factory()->create(['role' => 'mahasiswa'])->id,
            'npm' => 'G1A0'.fake()->unique()->numerify('#####'), 'angkatan' => '2022', 'jalur' => $jalur, 'jalur_selected_at' => now(),
        ]);

        return UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id, 'judul' => 'Judul Akhir', 'deskripsi' => 'Deskripsi',
            'kbk_id' => KBK::firstOrCreate(['kode' => 'AA1'], ['nama' => 'KBK Akhir'])->id, 'jalur' => $jalur,
            'status' => 'approved', 'is_active' => true, 'submitted_at' => now(), 'approved_at' => now(),
            'pembimbing_utama_id' => $dosen[0]->id, 'pembimbing_pendamping_id' => $dosen[1]->id,
            'penguji_1_id' => $dosen[2]->id, 'penguji_2_id' => $dosen[3]->id,
        ]);
    }
}
