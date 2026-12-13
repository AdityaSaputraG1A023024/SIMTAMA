@extends('layouts.sidebar')

@section('pageTitle', 'Detail Mahasiswa')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Detail Mahasiswa</h2>
            <p class="mt-1 text-gray-600">Informasi lengkap mahasiswa {{ $mahasiswa->user->name }}</p>
        </div>

        <div class="space-y-6">
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <div class="mb-6 flex items-end gap-4">
                    <x-user-avatar :user="$mahasiswa->user" size="h-20 w-20" text="text-lg" />
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">{{ $mahasiswa->user->name }}</h3>
                        <p class="text-sm text-gray-500">{{ $mahasiswa->user->email }}</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">NPM</label>
                            <p class="mt-1 text-sm font-medium text-gray-900">{{ $mahasiswa->npm }}</p>
                        </div>
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Username</label>
                            <p class="mt-1 text-sm font-medium text-gray-900">{{ $mahasiswa->user->username }}</p>
                        </div>
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Angkatan</label>
                            <p class="mt-1 text-sm font-medium text-gray-900">{{ $mahasiswa->angkatan }}</p>
                        </div>
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Jalur</label>
                            <p class="mt-1 text-sm font-medium text-gray-900">{{ $mahasiswa->jalur ? ucfirst($mahasiswa->jalur) : '-' }}</p>
                        </div>
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Nomor HP</label>
                            <p class="mt-1 text-sm font-medium text-gray-900">{{ $mahasiswa->user->phone ?? '-' }}</p>
                        </div>
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Status Akun</label>
                            <p class="mt-1">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset {{ $mahasiswa->user->is_active ? 'bg-green-100 text-green-700 ring-green-200' : 'bg-gray-100 text-gray-700 ring-gray-200' }}">
                                    {{ $mahasiswa->user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </p>
                        </div>
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Dosen PA</label>
                            <p class="mt-1 text-sm font-medium text-gray-900">{{ $mahasiswa->dosenPA?->name ?? '-' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h3 class="mb-2 text-lg font-semibold text-gray-900">Verifikasi Eligibility Tugas Akhir</h3>
                @if($mahasiswa->eligible_checked_at && is_array($mahasiswa->eligibility_answers))
                    <p class="mb-4 text-sm text-gray-600">Pernyataan dikirim {{ $mahasiswa->eligible_checked_at->format('d-m-Y H:i') }}. Periksa data akademik mahasiswa sebelum memberi keputusan.</p>
                    @php
                        $eligibilityLabels = [
                            'is_active_student' => 'Mahasiswa aktif',
                            'passed_methodology_course' => 'Lulus Metodologi Penelitian minimal C',
                            'minimum_gpa' => 'IPK minimal 2,75',
                            'minimum_credits' => 'Menempuh minimal 120 SKS',
                            'minimum_concentration_credits' => 'Mengambil minimal 12 SKS mata kuliah konsentrasi',
                        ];
                    @endphp
                    <dl class="mb-5 grid gap-3 md:grid-cols-2">
                        @foreach($eligibilityLabels as $key => $label)
                            <div class="rounded-lg bg-gray-50 p-3">
                                <dt class="text-xs font-semibold text-gray-500">{{ $label }}</dt>
                                <dd class="mt-1 text-sm font-medium text-gray-900">{{ ucfirst($mahasiswa->eligibility_answers[$key] ?? 'Belum dijawab') }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <p class="mb-4 text-sm text-gray-600">
                        Status: {{ $mahasiswa->eligibility_verified_at ? ($mahasiswa->is_eligible_ta ? 'Disetujui' : 'Ditolak') : 'Menunggu verifikasi' }}
                        @if($mahasiswa->eligibility_verified_at)
                            · diverifikasi {{ $mahasiswa->eligibility_verified_at->format('d-m-Y H:i') }}
                        @endif
                    </p>
                    <form method="POST" action="{{ route('admin.mahasiswa.verify-eligibility', $mahasiswa) }}" class="flex flex-wrap gap-3">
                        @csrf
                        <button name="is_eligible_ta" value="1" class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">Setujui eligibility</button>
                        <button name="is_eligible_ta" value="0" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Tolak eligibility</button>
                    </form>
                    @error('is_eligible_ta')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                @else
                    <p class="text-sm text-gray-600">Mahasiswa belum mengirim pernyataan eligibility.</p>
                @endif
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Data Pribadi</h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Jenis Kelamin</label>
                        <p class="mt-1 text-sm font-medium text-gray-900">{{ $mahasiswa->jenis_kelamin ? ucfirst($mahasiswa->jenis_kelamin) : '-' }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Tempat Lahir</label>
                        <p class="mt-1 text-sm font-medium text-gray-900">{{ $mahasiswa->tempat_lahir ?? '-' }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Tanggal Lahir</label>
                        <p class="mt-1 text-sm font-medium text-gray-900">{{ $mahasiswa->tanggal_lahir ? $mahasiswa->tanggal_lahir->format('d-m-Y') : '-' }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Alamat</label>
                        <p class="mt-1 text-sm font-medium text-gray-900">{{ $mahasiswa->alamat ?? '-' }}</p>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between">
                <a href="{{ route('admin.mahasiswa.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-800">Kembali</a>
                <a href="{{ route('admin.mahasiswa.edit', $mahasiswa) }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Edit</a>
            </div>
        </div>
    </div>
@endsection
