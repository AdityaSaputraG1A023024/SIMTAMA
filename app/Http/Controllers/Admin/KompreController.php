<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KomprePendaftaran;
use App\Models\User;
use App\Services\JadwalConflictService;
use App\Services\KompreService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KompreController extends Controller
{
    public function __construct(
        private readonly KompreService $kompreService,
        private readonly JadwalConflictService $jadwalConflictService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $status = $request->string('status')->toString();

        return view('admin.kompre.index', [
            'daftar' => KomprePendaftaran::query()
                ->with(['mahasiswa.user', 'kbk', 'penguji'])
                ->when($status !== '', fn ($query) => $query->where('status', $status))
                ->when($search !== '', fn ($query) => $query->whereHas('mahasiswa', fn ($mahasiswa) => $mahasiswa
                    ->where(fn ($inner) => $inner
                        ->where('npm', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%")))))
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function show(KomprePendaftaran $kompre): View
    {
        return view('admin.kompre.show', [
            'kompre' => $kompre->load(['mahasiswa.user', 'mahasiswa.dataAkademik', 'kbk', 'penguji']),
            'syaratKurang' => $this->kompreService->unmet($kompre->mahasiswa),
            'pengujiList' => $this->pengujiKbk($kompre)->orderBy('name')->get(),
        ]);
    }

    public function periksa(Request $request, KomprePendaftaran $kompre): RedirectResponse
    {
        abort_unless($kompre->status === KomprePendaftaran::STATUS_DIAJUKAN, 403, 'Pendaftaran ini sudah diperiksa.');

        $data = $request->validate([
            'keputusan' => ['required', Rule::in([KomprePendaftaran::STATUS_DITERIMA, KomprePendaftaran::STATUS_DITOLAK])],
            'catatan_admin' => ['nullable', 'required_if:keputusan,ditolak', 'string', 'max:1000'],
        ], ['catatan_admin.required_if' => 'Tulis alasan agar mahasiswa tahu apa yang harus diperbaiki.']);

        $syaratKurang = $this->kompreService->unmet($kompre->mahasiswa);
        if ($data['keputusan'] === KomprePendaftaran::STATUS_DITERIMA && $syaratKurang !== []) {
            return back()->withErrors(['keputusan' => implode(' ', $syaratKurang)]);
        }

        $kompre->update(['status' => $data['keputusan'], 'catatan_admin' => $data['catatan_admin'] ?? null]);

        return back()->with('success', 'Pemeriksaan pendaftaran Kompre disimpan.');
    }

    public function jadwalkan(Request $request, KomprePendaftaran $kompre): RedirectResponse
    {
        $this->pastikanBisaDijadwalkan($kompre);
        $perluPenguji = $kompre->mengujiKlaster(2);

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'ruang' => ['required', 'string', 'max:100'],
            'penguji_id' => [
                Rule::requiredIf($perluPenguji),
                'nullable',
                Rule::in($this->pengujiKbk($kompre)->pluck('id')),
            ],
        ], ['penguji_id.in' => 'Penguji harus dosen aktif dari KBK yang dipilih mahasiswa.'], ['penguji_id' => 'penguji klaster 2']);
        $data['penguji_id'] = $perluPenguji ? (int) $data['penguji_id'] : null;

        $this->jadwalConflictService->withSchedulingLock(function () use ($kompre, $data) {
            $this->pastikanBisaDijadwalkan($kompre->refresh());
            $this->jadwalConflictService->assertKompreTidakBentrok($kompre, $data['penguji_id'], $data['tanggal'], $data['jam_mulai'], $data['jam_selesai']);
            $kompre->update([...$data, 'status' => KomprePendaftaran::STATUS_DIJADWALKAN]);
        });

        return back()->with('success', 'Jadwal Kompre berhasil disimpan.');
    }

    public function nilai(Request $request, KomprePendaftaran $kompre): RedirectResponse
    {
        $data = $request->validate([
            'nilai_klaster_1' => ['required', 'numeric', 'decimal:0,2', 'between:0,100'],
        ], [], ['nilai_klaster_1' => 'nilai klaster 1']);

        $this->kompreService->simpanNilai($kompre, 1, $data['nilai_klaster_1']);

        return back()->with('success', 'Nilai klaster 1 berhasil disimpan.');
    }

    public function perbaikan(Request $request, KomprePendaftaran $kompre): RedirectResponse
    {
        abort_unless($kompre->hasil === KomprePendaftaran::HASIL_BELUM_LULUS, 403, 'Perbaikan hanya untuk hasil belum lulus.');
        abort_if(
            KomprePendaftaran::query()->where('mahasiswa_id', $kompre->mahasiswa_id)->where('percobaan', '>', $kompre->percobaan)->exists(),
            403,
            'Mahasiswa sudah mendaftar ujian perbaikan.',
        );

        $kompre->update($request->validate([
            'ulang_cakupan' => ['required', Rule::in(array_keys(KomprePendaftaran::CAKUPAN_OPTIONS))],
        ], [], ['ulang_cakupan' => 'klaster yang diulang']));

        return back()->with('success', 'Klaster yang diulang berhasil ditetapkan.');
    }

    private function pastikanBisaDijadwalkan(KomprePendaftaran $kompre): void
    {
        abort_unless(
            in_array($kompre->status, [KomprePendaftaran::STATUS_DITERIMA, KomprePendaftaran::STATUS_DIJADWALKAN], true),
            403,
            'Pendaftaran Kompre belum diterima atau hasilnya sudah ditetapkan.',
        );
    }

    private function pengujiKbk(KomprePendaftaran $kompre): Builder
    {
        return User::query()->dosenDanKoordinator()->where('is_active', true)->where('kbk_id', $kompre->kbk_id);
    }
}
