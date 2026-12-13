@extends('layouts.sidebar')

@section('pageTitle', 'Ujian Komprehensif')

@section('navigation')
    @include('dosen.partials.navigation')
@endsection

@section('content')
    <div class="page-stack">
        <div>
            <h2 class="page-title">Ujian Komprehensif</h2>
            <p class="page-subtitle">Ujian lisan (klaster 2) yang Anda uji. Nilai dapat diisi mulai hari ujian.</p>
        </div>

        @forelse($daftar as $kompre)
            @php($bag = $errors->getBag("kompre{$kompre->id}"))
            <section class="app-panel p-5 md:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900">{{ $kompre->mahasiswa->user->name }} · {{ $kompre->mahasiswa->npm }}</h3>
                        <p class="mt-1 text-sm text-slate-600">{{ $kompre->judul }} ({{ $kompre->kbk->nama }})</p>
                        <p class="mt-1 text-sm text-slate-600">{{ $kompre->jadwalLabel() }}</p>
                    </div>
                    <span class="{{ $kompre->statusClass() }}">{{ $kompre->statusLabel() }}</span>
                </div>

                @if($kompre->status === 'dijadwalkan' && $kompre->tanggal->lte(today()))
                    <form method="POST" action="{{ route('dosen.kompre.nilai', $kompre) }}" class="mt-4 grid gap-4 md:grid-cols-[10rem,1fr,auto] md:items-end">
                        @csrf
                        <div>
                            <label for="nilai{{ $kompre->id }}" class="field-label">Nilai (0–100)</label>
                            <input id="nilai{{ $kompre->id }}" name="nilai_klaster_2" type="number" min="0" max="100" step="0.01" required value="{{ $bag->any() ? old('nilai_klaster_2') : $kompre->nilai_klaster_2 }}" class="field-input">
                        </div>
                        <div>
                            <label for="catatan{{ $kompre->id }}" class="field-label">Catatan</label>
                            <input id="catatan{{ $kompre->id }}" name="catatan_penguji" type="text" maxlength="1000" value="{{ $bag->any() ? old('catatan_penguji') : $kompre->catatan_penguji }}" class="field-input">
                        </div>
                        <button class="btn-primary">Simpan Nilai</button>
                    </form>
                    @foreach($bag->all() as $error)<p class="mt-2 text-sm text-red-600">{{ $error }}</p>@endforeach
                @elseif($kompre->nilai_klaster_2 !== null)
                    <p class="mt-4 text-sm text-slate-700">Nilai klaster 2: <strong>{{ $kompre->nilai_klaster_2 }}</strong>{{ $kompre->catatan_penguji ? ' · '.$kompre->catatan_penguji : '' }}</p>
                @endif
            </section>
        @empty
            <div class="empty-state">
                <h3 class="empty-state-title">Belum ada ujian</h3>
                <p class="empty-state-copy">Ujian akan tampil setelah admin menetapkan Anda sebagai penguji.</p>
            </div>
        @endforelse

        {{ $daftar->links() }}
    </div>
@endsection
