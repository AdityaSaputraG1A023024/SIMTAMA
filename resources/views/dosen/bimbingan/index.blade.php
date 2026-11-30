@extends('layouts.sidebar')

@section('pageTitle', 'Daftar Mahasiswa Bimbingan')

@section('navigation')
    @include('dosen.partials.navigation')
@endsection

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Mahasiswa Bimbingan</h2>
            <p class="mt-1 text-gray-600">Daftar mahasiswa yang saat ini ditetapkan kepada Anda sebagai pembimbing.</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <form method="GET" class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
                <div class="md:col-span-2">
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pencarian</label>
                    <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Cari nama atau NPM" class="w-full rounded-lg border-gray-300 text-sm focus:border-green-500 focus:ring-green-500">
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Dari Tanggal</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-green-500 focus:ring-green-500">
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Sampai Tanggal</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-green-500 focus:ring-green-500">
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Rows</label>
                    <select name="per_page" class="w-full rounded-lg border-gray-300 text-sm focus:border-green-500 focus:ring-green-500">
                        @foreach([10,25,50] as $opt)
                            <option value="{{ $opt }}" @selected($filters['per_page'] == $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2 xl:col-span-5 flex items-center gap-3">
                    <button class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">Terapkan</button>
                    <a href="{{ route('dosen.bimbingan.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-800">Reset</a>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">No</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Nama</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">NPM</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jalur</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Judul</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Role Dosen</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Pending</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Total Bimbingan</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($assignmentList as $assignment)
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm text-gray-500">{{ ($assignmentList->currentPage() - 1) * $assignmentList->perPage() + $loop->iteration }}</td>
                                <td class="px-4 py-3 text-sm text-gray-900 font-semibold">{{ $assignment->mahasiswa->user->name }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $assignment->mahasiswa->npm }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ ucfirst($assignment->mahasiswa->jalur ?? '-') }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $assignment->judul }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">
                                    {{ $assignment->pembimbing_utama_id === $dosenId ? 'Pembimbing Utama' : 'Pembimbing Pendamping' }}
                                </td>
                                <td class="px-4 py-3 text-sm font-semibold text-amber-700">{{ $assignment->pending_bimbingan_count }}</td>
                                <td class="px-4 py-3 text-sm font-semibold text-gray-700">{{ $assignment->total_bimbingan_count }}</td>
                                <td class="px-4 py-3 text-right text-sm">
                                    <div class="flex justify-end gap-3">
                                        <a href="{{ route('dosen.bimbingan.mahasiswa.show', $assignment->mahasiswa) }}" class="text-green-700 hover:underline">Lihat</a>
                                        <a href="{{ route('dosen.bimbingan.hasil-tahap.show', $assignment) }}" class="text-sky-700 hover:underline">Hasil Tahap</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-sm text-gray-500">Tidak ada data mahasiswa bimbingan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 px-4 py-4">
                {{ $assignmentList->links() }}
            </div>
        </div>
    </div>
@endsection
