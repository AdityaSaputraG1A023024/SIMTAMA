@php
    $item = $berkasByRequirement->get($requirement->id);
    $isLocked = !$canSubmit || ($item && $item->status !== 'rejected');
@endphp

<div class="rounded-2xl border border-slate-200 bg-slate-50 p-4" data-file-upload>
    <div class="flex flex-col gap-3">
        <div>
            <label for="file-{{ $requirement->id }}" class="block text-sm font-semibold text-slate-800">
                {{ $requirement->nama }}
            </label>
            <p class="mt-1 text-xs text-slate-500">Unggah dalam format PDF, maksimal 10 MB.{{ $requirement->wajib ? '' : ' Boleh dikosongkan bila tidak ada.' }}</p>

            @if ($item)
                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-slate-600">
                    <span class="status-badge {{ $item->status === 'approved' ? 'status-approved' : ($item->status === 'rejected' ? 'status-rejected' : 'status-pending') }}">
                        {{ $item->status }}
                    </span>
                    <span>{{ $item->file_name }}</span>
                    <a href="{{ route('berkas-mahasiswa.preview', $item) }}" target="_blank" class="text-blue-600 hover:underline">Preview</a>
                    <a href="{{ route('berkas-mahasiswa.download', $item) }}" class="text-slate-700 hover:underline">Download</a>
                </div>
            @endif

            @if ($item?->catatan_admin)
                <p class="mt-2 rounded-lg border border-red-200 bg-red-50 px-2 py-1 text-xs text-red-700">
                    Catatan admin: {{ $item->catatan_admin }}
                </p>
            @endif
        </div>

        <div class="flex flex-col gap-2 lg:flex-row lg:items-center lg:gap-3">
            <div class="flex-shrink-0">
                <input
                    id="file-{{ $requirement->id }}"
                    type="file"
                    name="{{ $requirement->kode }}"
                    accept="application/pdf"
                    class="hidden"
                    data-file-input
                    @disabled($isLocked)
                >

                <label
                    for="file-{{ $requirement->id }}"
                    class="flex cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-white px-3 py-2 text-center transition hover:border-blue-400 hover:bg-blue-50 {{ $isLocked ? 'cursor-not-allowed bg-slate-100 text-slate-400 hover:border-slate-300 hover:bg-slate-100' : '' }}"
                >
                    <span class="text-xs font-semibold text-slate-700 {{ $isLocked ? 'text-slate-400' : '' }}">Choose File</span>
                </label>
            </div>

            <div class="flex-1 rounded-lg border border-slate-200 bg-white px-3 py-2">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-medium text-slate-900" data-file-name>Belum ada file dipilih</p>
                        <p class="text-[11px] text-slate-500" data-file-size>PDF, max 10 MB</p>
                    </div>
                    <div class="flex flex-shrink-0 gap-1">
                        <a href="#" target="_blank" class="hidden rounded-md border border-slate-300 bg-slate-50 px-2 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100" data-preview-link>Preview</a>
                        <button type="button" class="hidden rounded-md border border-slate-300 bg-slate-50 px-2 py-1 text-xs font-semibold text-red-600 hover:bg-slate-100" data-reset-file>Hapus</button>
                    </div>
                </div>
            </div>
        </div>

        @error($requirement->kode)
            <p class="text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>
