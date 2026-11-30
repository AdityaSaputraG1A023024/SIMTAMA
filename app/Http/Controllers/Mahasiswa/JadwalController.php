<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\JadwalPemberitahuan;
use App\Models\JadwalPendaftaran;
use App\Support\ActiveThesis;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalController extends Controller
{
    public function index(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        $activeUsulan = ActiveThesis::activeUsulan($mahasiswa);

        $jadwalList = JadwalPendaftaran::query()
            ->when($activeUsulan, fn ($query) => $query->where('usulan_skripsi_id', $activeUsulan->id), fn ($query) => $query->whereRaw('1 = 0'))
            ->whereIn('status', JadwalPendaftaran::userVisibleStatuses())
            ->with(['usulanSkripsi'])
            ->orderByDesc('updated_at')
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai')
            ->paginate(10);

        $unreadIds = JadwalPemberitahuan::where('user_id', $request->user()->id)
            ->whereIn('jadwal_pendaftaran_id', $jadwalList->pluck('id'))
            ->whereNull('read_at')
            ->pluck('jadwal_pendaftaran_id')
            ->all();

        return view('mahasiswa.jadwal.index', [
            'mahasiswa' => $mahasiswa,
            'jadwalList' => $jadwalList,
            'unreadIds' => $unreadIds,
        ]);
    }

    public function show(Request $request, JadwalPendaftaran $jadwal): View
    {
        $mahasiswa = $request->user()->mahasiswa;

        abort_if($jadwal->mahasiswa_id !== $mahasiswa->id, 403);
        abort_if(!in_array($jadwal->status, JadwalPendaftaran::userVisibleStatuses(), true), 403);
        ActiveThesis::guardActive($jadwal->usulanSkripsi);

        JadwalPemberitahuan::where('user_id', $request->user()->id)
            ->where('jadwal_pendaftaran_id', $jadwal->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $jadwal->load(['usulanSkripsi', 'logs']);

        return view('mahasiswa.jadwal.show', [
            'mahasiswa' => $mahasiswa,
            'jadwal' => $jadwal,
        ]);
    }
}
