@if($hasil)
    <div class="{{ $hasil->status === 'lulus' ? 'app-alert-success' : 'app-alert-warning' }}">
        <p class="font-semibold">Hasil {{ $hasil->tahapLabel() }} percobaan ke-{{ $hasil->percobaan_ke }}: {{ $hasil->keputusanLabel() }}</p>
        @if($hasil->keputusan === 'ulang')
            <p class="mt-1">Daftar kembali dengan mengunggah ulang semua berkas, paling lambat {{ $hasil->batas_waktu->locale('id')->translatedFormat('d F Y') }}. Admin memvalidasi berkas lalu membuat jadwal baru.</p>
        @elseif($hasil->perluRevisi() && !$hasil->revisiTuntas())
            <p class="mt-1">Revisi harus disetujui kedua pembimbing dan kedua penguji, paling lambat {{ $hasil->batas_waktu->locale('id')->translatedFormat('d F Y') }}.</p>
        @endif
        @if($hasil->catatan)<p class="mt-1">{{ $hasil->catatan }}</p>@endif
        <a href="{{ route('mahasiswa.hasil-tahap.show', $hasil) }}" class="mt-2 inline-block font-semibold underline">Lihat hasil{{ $hasil->perluRevisi() ? ' dan revisi' : '' }}</a>
    </div>
@endif
