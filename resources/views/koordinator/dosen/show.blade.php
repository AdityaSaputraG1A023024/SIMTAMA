@extends('layouts.sidebar')

@section('pageTitle', 'Detail Dosen')

@section('navigation')
    @include('koordinator.partials.navigation')
@endsection

@php
    $roleLabel = function ($usulan, $dosenId) {
        $roles = [];

        if ($usulan->pembimbing_utama_id === $dosenId) {
            $roles[] = 'Pembimbing Utama';
        }

        if ($usulan->pembimbing_pendamping_id === $dosenId) {
            $roles[] = 'Pembimbing Pendamping';
        }

        if ($usulan->penguji_1_id === $dosenId) {
            $roles[] = 'Penguji 1';
        }

        if ($usulan->penguji_2_id === $dosenId) {
            $roles[] = 'Penguji 2';
        }

        return implode(', ', $roles);
    };
@endphp

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">{{ $dosen->name }}</h2>
                <p class="mt-1 text-sm text-gray-600">{{ $dosen->email }} · {{ $dosen->username }}</p>
                <p class="mt-1 text-sm text-gray-500">KBK: {{ $dosen->kbk?->nama ?? 'Belum ditetapkan' }}</p>
            </div>
            <a href="{{ route('koordinator.dosen.index') }}" class="inline-flex items-center rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Kembali ke Daftar
            </a>
        </div>

        <div class="grid gap-4 md:grid-cols-4 xl:grid-cols-8">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Reviewer Aktif</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ $summary['reviewer_aktif'] }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Reviewer Selesai</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ $summary['reviewer_selesai'] }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pembimbing Utama</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ $summary['pembimbing_utama'] }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pembimbing Pendamping</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ $summary['pembimbing_pendamping'] }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Penguji Total</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ $summary['penguji_total'] }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Bimbingan Total</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ $summary['bimbingan_total'] }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Bimbingan Pending</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ $summary['bimbingan_pending'] }}</p>
            </div>
            <div class="rounded-xl border border-blue-200 bg-blue-50 p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Total Beban</p>
                <p class="mt-2 text-2xl font-bold text-blue-700">{{ $summary['total_beban'] }}</p>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h3 class="text-lg font-semibold text-gray-900">Ringkasan Dosen</h3>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Nama</p>
                    <p class="mt-1 text-sm text-gray-900">{{ $dosen->name }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Status Akun</p>
                    <p class="mt-1 text-sm text-gray-900">{{ $dosen->is_active ? 'Aktif' : 'Nonaktif' }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Email</p>
                    <p class="mt-1 text-sm text-gray-900">{{ $dosen->email }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">KBK</p>
                    <p class="mt-1 text-sm text-gray-900">{{ $dosen->kbk?->nama ?? 'Belum ditetapkan' }}</p>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h3 class="text-lg font-semibold text-gray-900">Riwayat Reviewer Usulan</h3>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Mahasiswa</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Judul</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">KBK</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status Review</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($reviewHistory as $review)
                            <tr>
                                <td class="px-4 py-3 text-sm text-gray-900">{{ $review->usulanSkripsi->mahasiswa->user->name }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $review->usulanSkripsi->judul }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $review->usulanSkripsi->kbk?->nama ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ strtoupper($review->status_review) }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">
                                    {{ optional($review->reviewed_at ?? $review->assigned_at)->translatedFormat('d M Y H:i') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada riwayat reviewer.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h3 class="text-lg font-semibold text-gray-900">Daftar Mahasiswa yang Dibimbing</h3>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Mahasiswa</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Topik</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Tanggal</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jenis</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($bimbinganList as $bimbingan)
                            <tr>
                                <td class="px-4 py-3 text-sm text-gray-900">{{ $bimbingan->mahasiswa->user->name }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $bimbingan->topik }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ optional($bimbingan->tanggal_bimbingan)->translatedFormat('d M Y') }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $bimbingan->jenis_pembimbing }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ strtoupper($bimbingan->status) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada data bimbingan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h3 class="text-lg font-semibold text-gray-900">Penugasan Pembimbing dan Penguji</h3>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Mahasiswa</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Judul</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">KBK</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Peran</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status Usulan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($penugasanList as $usulan)
                            <tr>
                                <td class="px-4 py-3 text-sm text-gray-900">{{ $usulan->mahasiswa->user->name }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $usulan->judul }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $usulan->kbk?->nama ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $roleLabel($usulan, $dosen->id) }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ strtoupper($usulan->status) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada penugasan pembimbing atau penguji.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
