@extends('layouts.sidebar')

@section('pageTitle', 'Administrasi Akhir')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="page-stack">
        <div>
            <h2 class="page-title">Administrasi Akhir</h2>
            <p class="page-subtitle">Periksa berkas mahasiswa yang lulus sidang, lalu nyatakan skripsinya selesai.</p>
        </div>

        @if($daftar->isEmpty())
            <div class="empty-state">
                <h3 class="empty-state-title">Belum ada berkas akhir</h3>
                <p class="empty-state-copy">Berkas dari mahasiswa yang sudah lulus sidang akan tampil di sini.</p>
            </div>
        @else
            <div class="data-table-wrap">
                <div class="data-table-scroll">
                    <table class="data-table">
                        <thead><tr><th>Mahasiswa</th><th>Judul</th><th>Jalur</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                            @foreach($daftar as $usulan)
                                <tr>
                                    <td><span class="font-semibold text-slate-900">{{ $usulan->mahasiswa->user->name }}</span><br>{{ $usulan->mahasiswa->npm }}</td>
                                    <td>{{ $usulan->judul }}</td>
                                    <td>{{ ucfirst($usulan->jalur) }}</td>
                                    <td>
                                        @if($usulan->selesai_at)
                                            <span class="status-approved">Selesai</span>
                                        @elseif($usulan->menunggu_count)
                                            <span class="status-pending">{{ $usulan->menunggu_count }} perlu diperiksa</span>
                                        @else
                                            <span class="status-info">Berjalan</span>
                                        @endif
                                    </td>
                                    <td><a href="{{ route('admin.administrasi-akhir.show', $usulan) }}" class="action-link">Buka</a></td>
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
