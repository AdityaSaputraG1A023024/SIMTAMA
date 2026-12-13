@extends('layouts.sidebar')

@section('pageTitle', 'Administrasi Akhir')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@section('content')
    <div class="page-stack">
        <div>
            <h2 class="page-title">Administrasi Akhir</h2>
            <p class="page-subtitle">Unggah berkas berikut setelah lulus sidang dan revisi disetujui. Skripsi dinyatakan selesai setelah admin memeriksanya.</p>
        </div>

        @if($usulan?->selesai_at)
            <div class="app-alert-success">Skripsi Anda dinyatakan selesai pada {{ $usulan->selesai_at->locale('id')->translatedFormat('d F Y') }}.</div>
        @elseif($terkunci)
            <div class="app-alert-info">{{ $terkunci }}</div>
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
                        @if($file)<span class="{{ $file->statusClass() }}">{{ $file->status }}</span>@endif
                    </div>
                    @if($file)
                        <a href="{{ route('berkas-akhir.dokumen', $file) }}" target="_blank" class="mt-2 inline-block text-sm font-semibold text-blue-700">{{ $file->file_name }}</a>
                        @if($file->catatan)<p class="mt-2 text-sm text-slate-700">Catatan admin: {{ $file->catatan }}</p>@endif
                    @endif
                    @if(!$terkunci && !$usulan->selesai_at && $file?->status !== 'disetujui')
                        <form method="POST" action="{{ route('mahasiswa.administrasi-akhir.store', $jenis) }}" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-end gap-3">
                            @csrf
                            <div class="min-w-0 flex-1">
                                <label for="file-{{ $jenis }}" class="field-label">{{ $file ? 'Ganti berkas' : 'Pilih berkas' }} (PDF, maksimal 20 MB)</label>
                                <input id="file-{{ $jenis }}" name="file" type="file" accept=".pdf" required class="field-input">
                            </div>
                            <button class="btn-primary">Unggah</button>
                        </form>
                        @if($bag->any())<p class="mt-2 text-sm text-red-600">{{ $bag->first() }}</p>@endif
                    @endif
                </div>
            @endforeach
        </section>
    </div>
@endsection
