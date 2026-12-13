@extends('layouts.sidebar')

@section('pageTitle', 'Periksa Berkas Akhir')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="page-stack">
        <div>
            <h2 class="page-title">{{ $usulan->mahasiswa->user->name }}</h2>
            <p class="page-subtitle">{{ $usulan->mahasiswa->npm }}, jalur {{ $usulan->jalur }}. {{ $usulan->judul }}</p>
        </div>

        @if($usulan->selesai_at)
            <div class="app-alert-success">Skripsi dinyatakan selesai pada {{ $usulan->selesai_at->locale('id')->translatedFormat('d F Y') }}.</div>
        @endif

        <section class="app-panel divide-y divide-slate-200">
            @foreach($daftar as $jenis => $item)
                @php
                    $file = $berkas->get($jenis);
                    $bag = $errors->getBag($jenis);
                @endphp
                <div class="p-5 md:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="text-base font-semibold text-slate-900">{{ $item['label'] }}</h3>
                            <p class="mt-1 text-sm text-slate-500">{{ $item['wajib'] ? 'Wajib.' : $item['syarat'] }}</p>
                        </div>
                        <span class="{{ $file?->statusClass() ?? 'status-draft' }}">{{ $file?->status ?? 'belum diunggah' }}</span>
                    </div>
                    @if($file)
                        <a href="{{ route('berkas-akhir.dokumen', $file) }}" target="_blank" class="mt-2 inline-block text-sm font-semibold text-blue-700">{{ $file->file_name }}</a>
                        @if($file->catatan)<p class="mt-2 text-sm text-slate-700">Catatan: {{ $file->catatan }}</p>@endif
                        @unless($usulan->selesai_at)
                            <form method="POST" action="{{ route('admin.administrasi-akhir.update', $file) }}" class="mt-4 flex flex-wrap items-end gap-3">
                                @csrf
                                <div class="min-w-0 flex-1">
                                    <label for="catatan-{{ $jenis }}" class="field-label">Catatan (wajib bila ditolak)</label>
                                    <input id="catatan-{{ $jenis }}" name="catatan" type="text" maxlength="2000" class="field-input">
                                </div>
                                @if($file->status !== 'disetujui')<button name="status" value="disetujui" class="btn-primary">Setujui</button>@endif
                                @if($file->status !== 'ditolak')<button name="status" value="ditolak" class="btn-secondary">Tolak</button>@endif
                            </form>
                            @if($bag->any())<p class="mt-2 text-sm text-red-600">{{ $bag->first() }}</p>@endif
                        @endunless
                    @endif
                </div>
            @endforeach
        </section>

        @unless($usulan->selesai_at)
            <section class="app-panel p-5 md:p-6">
                <h3 class="text-base font-semibold text-slate-900">Nyatakan selesai</h3>
                @if($kekurangan)
                    <p class="mt-2 text-sm text-slate-600">Belum dapat dinyatakan selesai:</p>
                    <ul class="mt-2 list-disc pl-5 text-sm text-slate-700">@foreach($kekurangan as $alasan)<li>{{ $alasan }}</li>@endforeach</ul>
                @else
                    <p class="mt-2 text-sm text-slate-600">Pastikan berkas bersyarat yang berlaku sudah ada. Setelah dinyatakan selesai, berkas tidak dapat diubah lagi.</p>
                    <form method="POST" action="{{ route('admin.administrasi-akhir.selesai', $usulan) }}" class="mt-4" onsubmit="return confirm('Nyatakan skripsi ini selesai? Berkas tidak dapat diubah lagi.')">
                        @csrf
                        <button class="btn-primary">Nyatakan Skripsi Selesai</button>
                    </form>
                @endif
            </section>
        @endunless

        <div><a href="{{ route('admin.administrasi-akhir.index') }}" class="btn-secondary">Kembali</a></div>
    </div>
@endsection
