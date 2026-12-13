@extends('layouts.sidebar')

@section('pageTitle', 'Detail Sidang Publikasi')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Detail Berkas Sidang Publikasi</h2>
                <p class="mt-1 text-gray-600">{{ $mahasiswa->user?->name }} ({{ $mahasiswa->npm }})</p>
            </div>
            <div class="flex items-center gap-3">
                @if($canValidateAll)
                    <form method="POST" action="{{ route('admin.pendaftaran.evaluasi-publikasi.validate-all', $mahasiswa) }}">
                        @csrf
                        <button type="submit" class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">
                            Validasi Semua
                        </button>
                    </form>
                @endif
                <a href="{{ route('admin.pendaftaran.evaluasi-publikasi.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-800">Kembali</a>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Status Final</p>
            <div class="mt-2">
                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset
                    @if($finalStatus === 'approved') bg-green-100 text-green-700 ring-green-200
                    @elseif($finalStatus === 'rejected') bg-red-100 text-red-700 ring-red-200
                    @else bg-amber-100 text-amber-700 ring-amber-200 @endif">
                    {{ $finalStatus }}
                </span>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Berkas</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Catatan</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @foreach($requirements as $requirement)
                            @php($item = $berkasByRequirement->get($requirement->id))
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm text-gray-900">
                                    <p class="font-medium">{{ $requirement->nama }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset
                                        @if(($item?->status) === 'approved') bg-green-100 text-green-700 ring-green-200
                                        @elseif(($item?->status) === 'rejected') bg-red-100 text-red-700 ring-red-200
                                        @else bg-amber-100 text-amber-700 ring-amber-200 @endif">
                                        {{ $item?->status ?? ($requirement->wajib ? 'belum ada' : 'opsional') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $item?->catatan_admin ?? '-' }}</td>
                                <td class="px-4 py-3 text-right text-sm">
                                    @if($item)
                                        <a href="{{ route('berkas-mahasiswa.preview', $item) }}" target="_blank" class="text-blue-600 hover:underline">Preview</a>
                                        <a href="{{ route('berkas-mahasiswa.download', $item) }}" class="ml-2 text-gray-700 hover:underline">Download</a>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                            </tr>
                            @if($item)
                                <tr class="bg-gray-50">
                                    <td colspan="4" class="px-4 py-3">
                                        <form method="POST" action="{{ route('admin.pendaftaran.evaluasi-publikasi.update-berkas', $item) }}" class="grid gap-3 md:grid-cols-3">
                                            @csrf
                                            <div>
                                                <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Status</label>
                                                <select name="status" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                                                    <option value="approved" @selected($item->status === 'approved')>Approved</option>
                                                    <option value="rejected" @selected($item->status === 'rejected')>Rejected</option>
                                                </select>
                                            </div>
                                            <div class="md:col-span-2">
                                                <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Catatan Admin</label>
                                                <input type="text" name="catatan_admin" value="{{ old('catatan_admin', $item->catatan_admin) }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                                                @error('catatan_admin')
                                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                                @enderror
                                            </div>
                                            <div class="md:col-span-3">
                                                <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan</button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @include('admin.pendaftaran.partials.berkas-digital', ['tahap' => 'evaluasi_publikasi'])

        @if($historyBerkas->isNotEmpty())
            <div class="rounded-xl border border-amber-200 bg-white shadow-sm">
                <div class="border-b border-amber-200 bg-amber-50 px-4 py-3">
                    <h3 class="text-sm font-semibold text-amber-900">Histori Requirement Nonaktif</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-amber-100">
                        <tbody class="divide-y divide-amber-100 bg-white">
                            @foreach($historyBerkas as $item)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-slate-800">{{ $item->nama_berkas }}</td>
                                    <td class="px-4 py-3 text-sm text-slate-600">{{ $item->status }}</td>
                                    <td class="px-4 py-3 text-right text-sm">
                                        <a href="{{ route('berkas-mahasiswa.preview', $item) }}" target="_blank" class="text-blue-600 hover:underline">Preview</a>
                                        <a href="{{ route('berkas-mahasiswa.download', $item) }}" class="ml-2 text-slate-700 hover:underline">Download</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
