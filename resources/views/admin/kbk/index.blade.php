@extends('layouts.sidebar')

@section('pageTitle', 'Master KBK')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Master KBK</h2>
                <p class="mt-1 text-gray-600">Kelola data KBK untuk kebutuhan skripsi.</p>
            </div>
            <a href="{{ route('admin.kbk.create') }}" class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                Tambah KBK
            </a>
        </div>

        @if(session('success'))
            <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <form method="GET" class="grid gap-3 lg:grid-cols-[minmax(0,1fr),180px,180px,auto] lg:items-end">
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pencarian</label>
                    <input
                        type="text"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="Kode atau nama KBK"
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Dari Tanggal</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Sampai Tanggal</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div class="flex gap-2">
                    <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Terapkan</button>
                    <a href="{{ route('admin.kbk.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">Reset</a>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Kode</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Nama</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Dosen/Koordinator</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($kbkList as $kbk)
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm text-gray-900">{{ $kbk->kode }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $kbk->nama }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">
                                    <div class="font-semibold text-gray-900">{{ $kbk->dosen_dan_koordinator_count }} orang</div>
                                    <div class="mt-1 text-xs text-gray-500">
                                        {{ $kbk->dosenDanKoordinator->take(3)->pluck('name')->implode(', ') ?: '-' }}
                                        @if($kbk->dosenDanKoordinator->count() > 3)
                                            dan {{ $kbk->dosenDanKoordinator->count() - 3 }} lainnya
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right text-sm">
                                    <div class="flex items-center justify-end gap-3">
                                        <a href="{{ route('admin.kbk.show', $kbk) }}" class="text-blue-600 hover:underline">Lihat</a>
                                        <a href="{{ route('admin.kbk.edit', $kbk) }}" class="text-blue-600 hover:underline">Edit</a>
                                        <form method="POST" action="{{ route('admin.kbk.destroy', $kbk) }}" onsubmit="return confirm('Hapus KBK ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-red-600 hover:underline" type="submit">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada data KBK.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{ $kbkList->links() }}
    </div>
@endsection
