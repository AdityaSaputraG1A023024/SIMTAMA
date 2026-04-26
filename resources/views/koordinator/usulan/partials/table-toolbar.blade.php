<form method="GET" action="{{ route($routeName) }}" class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
    <input type="hidden" name="sort_by" value="{{ $filters['sort_by'] }}">
    <input type="hidden" name="sort_direction" value="{{ $filters['sort_direction'] }}">

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-7">
        <div class="xl:col-span-2">
            <label for="search" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Pencarian</label>
            <input
                id="search"
                type="text"
                name="search"
                value="{{ $filters['search'] }}"
                placeholder="Cari nama mahasiswa, NPM, atau judul"
                class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500"
            >
        </div>

        <div>
            <label for="date_from" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Dari Tanggal</label>
            <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
        </div>

        <div>
            <label for="date_to" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Sampai Tanggal</label>
            <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
        </div>

        <div>
            <label for="status_filter" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Status</label>
            <select id="status_filter" name="status_filter" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                @foreach($statusOptions as $value => $label)
                    <option value="{{ $value }}" @selected($filters['status_filter'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        @if($withKbkFilter)
            <div>
                <label for="kbk_filter" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">KBK</label>
                <select id="kbk_filter" name="kbk_filter" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Semua KBK</option>
                    @foreach($kbkOptions as $kbk)
                        <option value="{{ $kbk->id }}" @selected((string) $filters['kbk_filter'] === (string) $kbk->id)>{{ $kbk->nama }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div>
            <label for="per_page" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Rows</label>
            <select id="per_page" name="per_page" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                @foreach($perPageOptions as $option)
                    <option value="{{ $option }}" @selected((int) $filters['per_page'] === $option)>{{ $option }} / page</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="mt-4 flex flex-wrap items-center gap-3">
        <button type="submit" class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
            Terapkan
        </button>
        <a href="{{ route($routeName) }}" class="inline-flex items-center rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
            Reset Filter
        </a>
    </div>
</form>
