@extends('layouts.sidebar')

@section('pageTitle', 'Persetujuan Revisi')

@section('navigation')
    @include('dosen.partials.navigation')
@endsection

@section('content')
    <div class="page-stack">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="page-title">Persetujuan Revisi</h2>
                <p class="page-subtitle">Tahap berikutnya terbuka setelah kedua pembimbing dan kedua penguji menyetujui revisi.</p>
            </div>
            <a href="{{ route('dosen.revisi.index', $hanyaMenunggu ? ['semua' => 1] : []) }}" class="btn-secondary">
                {{ $hanyaMenunggu ? 'Tampilkan semua revisi' : 'Hanya yang menunggu saya' }}
            </a>
        </div>

        @forelse($daftar as $revisi)
            @php
                $hasil = $revisi->hasilTahap;
                $usulan = $hasil->usulanSkripsi;
                $peranSaya = $service->peranDosen($usulan, $dosen);
                $milikSaya = $revisi->persetujuan->firstWhere('peran', $peranSaya);
                $bag = $errors->getBag("revisi{$revisi->id}");
            @endphp
            <section class="app-panel p-5 md:p-6">
                <h3 class="text-base font-semibold text-slate-900">{{ $usulan->mahasiswa->user->name }} · {{ $usulan->mahasiswa->npm }}</h3>
                <p class="mt-1 text-sm text-slate-600">{{ $hasil->tahapLabel() }}, {{ $hasil->keputusanLabel() }}: {{ $usulan->judul }}</p>

                <div class="mt-4 grid gap-6 lg:grid-cols-2">
                    <div>
                        @include('partials.revisi-tahap', ['hasil' => $hasil->setRelation('revisi', $revisi)])
                    </div>

                    @if($milikSaya?->status === 'menunggu')
                        <form method="POST" action="{{ route('dosen.revisi.update', $revisi) }}" class="space-y-4">
                            @csrf
                            <div>
                                <label for="catatan{{ $revisi->id }}" class="field-label">Catatan (wajib bila dikembalikan)</label>
                                <textarea id="catatan{{ $revisi->id }}" name="catatan" rows="4" maxlength="2000" class="field-input">{{ $bag->any() ? old('catatan') : '' }}</textarea>
                                @foreach($bag->all() as $error)<p class="mt-2 text-sm text-red-600">{{ $error }}</p>@endforeach
                            </div>
                            <div class="flex flex-wrap gap-3">
                                <button name="status" value="disetujui" class="btn-primary">Setujui Revisi</button>
                                <button name="status" value="dikembalikan" class="btn-secondary">Kembalikan</button>
                            </div>
                        </form>
                    @endif
                </div>
            </section>
        @empty
            <div class="empty-state">
                <h3 class="empty-state-title">Tidak ada revisi</h3>
                <p class="empty-state-copy">Revisi akan tampil setelah mahasiswa mengunggahnya.</p>
            </div>
        @endforelse

        {{ $daftar->links() }}
    </div>
@endsection
