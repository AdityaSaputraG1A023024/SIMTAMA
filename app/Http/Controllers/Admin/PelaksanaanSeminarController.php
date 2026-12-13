<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalPendaftaran;
use App\Models\PelaksanaanSeminar;
use App\Models\PersetujuanRevisi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PelaksanaanSeminarController extends Controller
{
    private const FOTO = ['foto_depan', 'foto_belakang'];

    public function edit(JadwalPendaftaran $jadwal): View
    {
        $this->pastikanSeminarTerlaksana($jadwal);

        return view('admin.pelaksanaan.edit', [
            'jadwal' => $jadwal->load(['mahasiswa.user', 'usulanSkripsi.pembimbingUtama', 'usulanSkripsi.pembimbingPendamping', 'usulanSkripsi.penguji1', 'usulanSkripsi.penguji2']),
            'pelaksanaan' => $jadwal->pelaksanaan,
        ]);
    }

    public function update(Request $request, JadwalPendaftaran $jadwal): RedirectResponse
    {
        $this->pastikanSeminarTerlaksana($jadwal);

        $data = $request->validate([
            'audiens_belum_keduanya' => ['required', 'integer', 'min:0', 'max:500'],
            'audiens_belum_semhas' => ['required', 'integer', 'min:0', 'max:500'],
            'audiens_lainnya' => ['required', 'integer', 'min:0', 'max:500'],
            'dosen_luring' => ['nullable', 'array'],
            'dosen_luring.*' => ['distinct', Rule::in(array_keys(PersetujuanRevisi::KOLOM_PERAN))],
            'foto_depan' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'foto_belakang' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['dosen_luring'] = array_values($data['dosen_luring'] ?? []);
        $data['dicatat_oleh'] = $request->user()->id;

        $fotoLama = [];
        foreach (self::FOTO as $kolom) {
            unset($data[$kolom]);
            if ($request->hasFile($kolom)) {
                $data[$kolom] = $request->file($kolom)->store("pelaksanaan/{$jadwal->id}", PelaksanaanSeminar::DISK)
                    ?: throw new RuntimeException('Gagal menyimpan foto.');
                $fotoLama[] = $jadwal->pelaksanaan?->{$kolom};
            }
        }

        $jadwal->pelaksanaan()->updateOrCreate([], $data);
        Storage::disk(PelaksanaanSeminar::DISK)->delete(array_filter($fotoLama));

        return back()->with('success', 'Catatan pelaksanaan disimpan.');
    }

    public function foto(JadwalPendaftaran $jadwal, string $posisi): StreamedResponse
    {
        $path = $jadwal->pelaksanaan?->{"foto_{$posisi}"};
        $disk = Storage::disk(PelaksanaanSeminar::DISK);
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path);
    }

    private function pastikanSeminarTerlaksana(JadwalPendaftaran $jadwal): void
    {
        abort_unless(in_array($jadwal->jenis, PelaksanaanSeminar::TAHAP, true), 404);
        abort_unless($jadwal->bisaDicatatPelaksanaannya(), 403, 'Catatan pelaksanaan diisi mulai hari seminar.');
    }
}
