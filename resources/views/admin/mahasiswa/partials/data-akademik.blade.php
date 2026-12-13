@php
    $data = $mahasiswa->dataAkademik;
    $isi = fn (string $field, $default = '') => old($field, $data?->{$field} ?? $default);
    $yaTidak = fn (string $field) => (string) old($field, $data ? (int) $data->{$field} : '');
@endphp

<div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
    <h3 class="text-lg font-semibold text-gray-900">Data Akademik</h3>
    <p class="mt-1 text-sm text-gray-600">
        Isi dari transkrip, KHS, dan KRS. Dipakai untuk memeriksa syarat Kompre, Sempro, Semhas, dan Sidang.
        @if($data)
            Terakhir diverifikasi {{ $data->diverifikasi_at->format('d-m-Y H:i') }}{{ $data->verifikator ? ' oleh '.$data->verifikator->name : '' }}.
        @else
            <strong>Belum diverifikasi</strong>, jadi mahasiswa belum bisa mendaftar tahap apa pun.
        @endif
    </p>

    <form method="POST" action="{{ route('admin.mahasiswa.data-akademik', $mahasiswa) }}" class="mt-5 space-y-5">
        @csrf
        @method('PUT')

        <div class="grid gap-4 md:grid-cols-3">
            @foreach([
                'sks_lulus' => ['SKS lulus', '1', '200'],
                'ipk' => ['IPK', '0.01', '4'],
                'mk_peminatan' => ['Jumlah MK peminatan', '1', '50'],
                'sks_peminatan' => ['SKS peminatan', '1', '200'],
            ] as $field => [$label, $step, $max])
                <div>
                    <label for="{{ $field }}" class="field-label">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="number" min="0" max="{{ $max }}" step="{{ $step }}" value="{{ $isi($field) }}" class="field-input" required>
                    @error($field)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            @endforeach

            <div>
                <label for="nilai_metodologi" class="field-label">Nilai Metodologi Penelitian</label>
                <select id="nilai_metodologi" name="nilai_metodologi" class="field-input">
                    <option value="">Belum ada</option>
                    @foreach(config('skripsi.nilai_huruf') as $nilai)
                        <option value="{{ $nilai }}" @selected($isi('nilai_metodologi') === $nilai)>{{ $nilai }}</option>
                    @endforeach
                </select>
                @error('nilai_metodologi')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            @foreach(['ada_nilai_d_e' => 'Masih ada nilai D/E', 'mk_skripsi_di_krs' => 'MK Skripsi ada di KRS'] as $field => $label)
                <div>
                    <label for="{{ $field }}" class="field-label">{{ $label }}</label>
                    <select id="{{ $field }}" name="{{ $field }}" class="field-input" required>
                        <option value="">Pilih</option>
                        <option value="1" @selected($yaTidak($field) === '1')>Ya</option>
                        <option value="0" @selected($yaTidak($field) === '0')>Tidak</option>
                    </select>
                    @error($field)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>

        <button class="btn-primary">Simpan dan verifikasi</button>
    </form>
</div>
