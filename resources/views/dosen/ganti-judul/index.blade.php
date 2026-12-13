@extends('layouts.sidebar')

@section('pageTitle', 'Ganti Judul')

@section('navigation')
    @include('dosen.partials.navigation')
@endsection

@section('content')
    <div class="page-stack">
        <div>
            <h2 class="page-title">Ganti Judul</h2>
            <p class="page-subtitle">Permohonan mahasiswa bimbingan Anda. Judul berubah setelah kedua pembimbing menyetujui.</p>
        </div>

        @forelse($daftar as $item)
            @php($bag = $errors->getBag("gantiJudul{$item->id}"))
            <section class="app-panel p-5 md:p-6">
                <h3 class="text-base font-semibold text-slate-900">{{ $item->usulanSkripsi->mahasiswa->user->name }} · {{ $item->usulanSkripsi->mahasiswa->npm }}</h3>
                <dl class="mt-3 space-y-3 text-sm">
                    <div><dt class="text-slate-500">Judul sekarang</dt><dd class="text-slate-800">{{ $item->judul_lama }}</dd></div>
                    <div><dt class="text-slate-500">Judul baru</dt><dd class="font-semibold text-slate-900">{{ $item->judul_baru }}</dd></div>
                    <div><dt class="text-slate-500">Alasan</dt><dd class="text-slate-800">{{ $item->alasan }}</dd></div>
                </dl>
                <form method="POST" action="{{ route('dosen.ganti-judul.update', $item) }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label for="catatan{{ $item->id }}" class="field-label">Catatan (wajib bila ditolak)</label>
                        <textarea id="catatan{{ $item->id }}" name="catatan" rows="2" maxlength="2000" class="field-input">{{ $bag->any() ? old('catatan') : '' }}</textarea>
                        @foreach($bag->all() as $error)<p class="mt-2 text-sm text-red-600">{{ $error }}</p>@endforeach
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <button name="setuju" value="1" class="btn-primary">Setujui</button>
                        <button name="setuju" value="0" class="btn-secondary">Tolak</button>
                    </div>
                </form>
            </section>
        @empty
            <div class="empty-state">
                <h3 class="empty-state-title">Tidak ada permohonan</h3>
                <p class="empty-state-copy">Permohonan ganti judul dari mahasiswa bimbingan Anda akan tampil di sini.</p>
            </div>
        @endforelse

        {{ $daftar->links() }}
    </div>
@endsection
