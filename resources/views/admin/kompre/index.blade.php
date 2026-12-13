@extends('layouts.sidebar')

@section('pageTitle', 'Ujian Komprehensif')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="page-stack">
        <div>
            <h2 class="page-title">Ujian Komprehensif</h2>
            <p class="page-subtitle">Periksa pendaftaran, atur jadwal dan penguji, lalu isi nilai klaster 1.</p>
        </div>

        <form method="GET" class="toolbar-card grid gap-4 md:grid-cols-3">
            <div>
                <label for="search" class="field-label">Pencarian</label>
                <input id="search" name="search" type="text" value="{{ $search }}" placeholder="Nama atau NPM" class="field-input">
            </div>
            <div>
                <label for="status" class="field-label">Status</label>
                <select id="status" name="status" class="field-input">
                    <option value="">Semua</option>
                    @foreach(\App\Models\KomprePendaftaran::STATUS_OPTIONS as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button class="btn-primary">Terapkan</button>
                <a href="{{ route('admin.kompre.index') }}" class="btn-ghost">Reset</a>
            </div>
        </form>

        @if($daftar->isEmpty())
            <div class="empty-state">
                <h3 class="empty-state-title">Belum ada pendaftaran</h3>
                <p class="empty-state-copy">Pendaftaran Kompre dari mahasiswa akan tampil di sini.</p>
            </div>
        @else
            <div class="data-table-wrap">
                <div class="data-table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr><th>Mahasiswa</th><th>KBK</th><th>Percobaan</th><th>Jadwal</th><th>Nilai</th><th>Status</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            @foreach($daftar as $kompre)
                                <tr>
                                    <td><span class="font-semibold text-slate-900">{{ $kompre->mahasiswa->user->name }}</span><br>{{ $kompre->mahasiswa->npm }}</td>
                                    <td>{{ $kompre->kbk->nama }}</td>
                                    <td>{{ $kompre->percobaan }} · {{ $kompre->cakupanLabel() }}</td>
                                    <td>{{ $kompre->jadwalLabel() }}</td>
                                    <td>{{ $kompre->nilai_akhir ?? '-' }}</td>
                                    <td><span class="{{ $kompre->statusClass() }}">{{ $kompre->statusLabel() }}</span></td>
                                    <td><a href="{{ route('admin.kompre.show', $kompre) }}" class="action-link">Buka</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            {{ $daftar->links() }}
        @endif
    </div>
@endsection
