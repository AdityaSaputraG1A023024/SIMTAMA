{{-- Butuh: $user (User atau null). Dipakai form tambah dan edit. --}}
<div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
    <h3 class="text-lg font-semibold text-gray-900">Kualifikasi Dosen</h3>
    <p class="mt-1 text-sm text-gray-500">Menentukan peran yang boleh diemban. Dosen tanpa jabatan akademik tidak dapat dipilih sebagai pembimbing atau penguji.</p>
    <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
        <div>
            <label for="jabatan_akademik" class="text-sm font-semibold text-gray-700">Jabatan Akademik</label>
            <select id="jabatan_akademik" name="jabatan_akademik" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">Belum diisi</option>
                @foreach(\App\Models\User::JABATAN_AKADEMIK as $value => $label)
                    <option value="{{ $value }}" @selected(old('jabatan_akademik', $user?->jabatan_akademik) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="pendidikan_terakhir" class="text-sm font-semibold text-gray-700">Pendidikan Terakhir</label>
            <select id="pendidikan_terakhir" name="pendidikan_terakhir" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">Belum diisi</option>
                @foreach(['S2', 'S3'] as $value)
                    <option value="{{ $value }}" @selected(old('pendidikan_terakhir', $user?->pendidikan_terakhir) === $value)>{{ $value }}</option>
                @endforeach
            </select>
        </div>
        <label class="flex items-center gap-2 text-sm text-gray-700">
            <input type="hidden" name="homebase_informatika" value="0">
            <input type="checkbox" name="homebase_informatika" value="1" @checked(old('homebase_informatika', $user?->homebase_informatika)) class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
            Homebase Program Studi Informatika
        </label>
    </div>
</div>
