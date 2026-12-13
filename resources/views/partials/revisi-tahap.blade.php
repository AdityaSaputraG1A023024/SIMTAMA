{{-- Status revisi sebuah hasil tahap. Butuh: $hasil (HasilTahap). --}}
@if($hasil->batas_waktu)
    <p class="text-sm text-slate-700">
        Batas {{ $hasil->perluRevisi() ? 'revisi' : 'pelaksanaan ulang' }}:
        <strong>{{ $hasil->batas_waktu->locale('id')->translatedFormat('d F Y') }}</strong>
        @if($hasil->batas_waktu->lt(today()) && !$hasil->revisiTuntas())
            <span class="text-red-600">(terlewat)</span>
        @endif
    </p>
@endif

@if($hasil->perluRevisi())
    @if($hasil->revisi)
        <p class="mt-2 text-sm text-slate-700">
            <a href="{{ route('revisi.dokumen', $hasil->revisi) }}" target="_blank" class="font-semibold text-sky-700 hover:underline">{{ $hasil->revisi->file_name }}</a>
            <span class="text-slate-500">dikirim {{ $hasil->revisi->diunggah_at->locale('id')->translatedFormat('d M Y H:i') }}</span>
        </p>
        @if($hasil->revisi->catatan)
            <p class="mt-1 text-sm text-slate-600">{{ $hasil->revisi->catatan }}</p>
        @endif
        <ul class="mt-3 space-y-3">
            @foreach($hasil->revisi->persetujuan as $item)
                <li class="text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-700">{{ $item->peranLabel() }}</span>
                        <span class="{{ $item->statusClass() }}">{{ $item->status }}</span>
                    </div>
                    @if($item->catatan)
                        <p class="mt-1 text-slate-600">{{ $item->catatan }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    @else
        <p class="mt-2 text-sm text-slate-600">Revisi belum diunggah mahasiswa.</p>
    @endif
@endif
