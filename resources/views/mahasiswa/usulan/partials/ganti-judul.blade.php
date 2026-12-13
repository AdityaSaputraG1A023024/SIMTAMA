{{-- Riwayat dan form ganti judul. Butuh: $usulan. --}}
@php($bag = $errors->getBag('gantiJudul'))
<div>
    <h4 class="text-sm font-semibold uppercase tracking-wide text-gray-500">Ganti Judul</h4>

    @foreach($usulan->gantiJudul as $item)
        <div class="mt-3 rounded-lg border border-gray-200 p-4 text-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <p class="text-gray-700">{{ $item->judul_lama }} → <strong class="text-gray-900">{{ $item->judul_baru }}</strong></p>
                <span class="{{ $item->statusClass() }}">{{ $item->status }}</span>
            </div>
            <p class="mt-2 text-gray-600">{{ $item->alasan }}</p>
            @if($item->status === 'menunggu')
                <p class="mt-2 text-gray-500">Pembimbing Utama: {{ $item->disetujui_pu_at ? 'setuju' : 'menunggu' }}. Pembimbing Pendamping: {{ $item->disetujui_pp_at ? 'setuju' : 'menunggu' }}.</p>
            @elseif($item->catatan)
                <p class="mt-2 text-red-700">{{ $item->penolak?->name }}: {{ $item->catatan }}</p>
            @endif
        </div>
    @endforeach

    @if(\App\Support\GantiJudulWorkflow::bisaDiajukan($usulan))
        <details class="mt-3" @if($bag->any()) open @endif>
            <summary class="cursor-pointer text-sm font-semibold text-blue-700">Ajukan ganti judul</summary>
            <form method="POST" action="{{ route('mahasiswa.ganti-judul.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="judul_baru" class="field-label">Judul baru</label>
                    <input id="judul_baru" name="judul_baru" type="text" maxlength="255" required value="{{ old('judul_baru') }}" class="field-input">
                    @if($bag->has('judul_baru'))<p class="mt-2 text-sm text-red-600">{{ $bag->first('judul_baru') }}</p>@endif
                </div>
                <div>
                    <label for="alasan" class="field-label">Alasan</label>
                    <textarea id="alasan" name="alasan" rows="3" maxlength="2000" required class="field-input">{{ old('alasan') }}</textarea>
                    @if($bag->has('alasan'))<p class="mt-2 text-sm text-red-600">{{ $bag->first('alasan') }}</p>@endif
                </div>
                <button class="btn-primary">Kirim ke Pembimbing</button>
            </form>
        </details>
    @endif
</div>
