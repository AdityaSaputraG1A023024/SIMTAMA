@extends('layouts.sidebar')

@section('pageTitle', 'Edit Mahasiswa')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Edit Mahasiswa</h2>
            <p class="mt-1 text-gray-600">Perbarui data akun dan data akademik mahasiswa.</p>
        </div>

        @if($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <div class="font-semibold">Periksa kembali input Anda.</div>
                <ul class="mt-2 list-disc pl-4">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.mahasiswa.update', $mahasiswa) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-900">Foto Profil</h3>
                <div class="mt-4">
                    <div id="avatarPreview" class="mb-4 flex justify-center">
                        <x-user-avatar :user="$mahasiswa->user" size="h-32 w-32" text="text-2xl" />
                    </div>
                    <div class="flex justify-center">
                        <label class="cursor-pointer rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                            Ganti Foto
                            <input type="file" name="avatar" id="avatarInput" accept="image/*" class="hidden" onchange="previewAvatar(this)">
                        </label>
                    </div>
                    @error('avatar')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-900">Info Akun</h3>
                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Nama</label>
                        <input type="text" name="name" value="{{ old('name', $mahasiswa->user->name) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" required>
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Email</label>
                        <input type="email" name="email" value="{{ old('email', $mahasiswa->user->email) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" autocomplete="email" required>
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Nomor HP</label>
                        <input type="text" name="phone" value="{{ old('phone', $mahasiswa->user->phone) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Status Akun</label>
                        <select name="is_active" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="1" @selected(old('is_active', $mahasiswa->user->is_active ? '1' : '0') == '1')>Aktif</option>
                            <option value="0" @selected(old('is_active', $mahasiswa->user->is_active ? '1' : '0') == '0')>Nonaktif</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Password Baru</label>
                        <input type="password" name="password" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" autocomplete="new-password">
                        <p class="mt-1 text-xs text-gray-500">Kosongkan jika tidak ingin mengubah password.</p>
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Konfirmasi Password</label>
                        <input type="password" name="password_confirmation" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" autocomplete="new-password">
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-900">Data Akademik</h3>
                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="text-sm font-semibold text-gray-700">NPM</label>
                        <input type="text" name="npm" value="{{ old('npm', $mahasiswa->npm) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" required>
                        <p class="mt-1 text-xs text-gray-500">Username mengikuti NPM.</p>
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Angkatan</label>
                        <input type="text" name="angkatan" value="{{ old('angkatan', $mahasiswa->angkatan) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" required>
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-sm font-semibold text-gray-700">Dosen PA</label>
                        <select name="dosen_pa_id" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Belum Ditentukan</option>
                            @foreach($dosenList as $dosen)
                                <option value="{{ $dosen->id }}" @selected(old('dosen_pa_id', $mahasiswa->dosen_pa_id) == $dosen->id)>{{ $dosen->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-blue-100 bg-blue-50 p-6 shadow-sm">
                <h3 class="text-sm font-semibold text-blue-900">ℹ Informasi</h3>
                <div class="mt-2 space-y-2 text-sm text-blue-800">
                    <p>Jalur penelitian saat ini: <strong>{{ ucfirst($mahasiswa->jalur ?? 'Belum dipilih') }}</strong></p>
                    <p>Jalur penelitian (Reguler/Publikasi) ditentukan oleh mahasiswa sendiri, bukan oleh admin. Admin hanya dapat melihat status jalur yang telah dipilih.</p>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-900">Data Pribadi (Opsional)</h3>
                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label class="text-sm font-semibold text-gray-700">Alamat</label>
                        <textarea name="alamat" rows="3" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">{{ old('alamat', $mahasiswa->alamat) }}</textarea>
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Tempat Lahir</label>
                        <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir', $mahasiswa->tempat_lahir) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', optional($mahasiswa->tanggal_lahir)->format('Y-m-d')) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Jenis Kelamin</label>
                        <select name="jenis_kelamin" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Pilih</option>
                            <option value="L" @selected(old('jenis_kelamin', $mahasiswa->jenis_kelamin) === 'L')>Laki-laki</option>
                            <option value="P" @selected(old('jenis_kelamin', $mahasiswa->jenis_kelamin) === 'P')>Perempuan</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan</button>
                <a href="{{ route('admin.mahasiswa.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">Batal</a>
            </div>
        </form>
    </div>

    <script>
        function previewAvatar(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const previewDiv = document.getElementById('avatarPreview');
                    previewDiv.innerHTML = `<img src="${e.target.result}" alt="Avatar Preview" class="h-32 w-32 rounded-full object-cover">`;
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
@endsection
