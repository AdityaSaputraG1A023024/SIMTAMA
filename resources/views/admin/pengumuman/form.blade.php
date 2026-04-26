<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-6">
    @csrf
    @if (isset($pengumuman))
        @method('PUT')
    @endif

    @if ($errors->any())
        <div class="app-alert app-alert-danger">
            <p class="font-semibold">Terjadi kesalahan:</p>
            <ul class="mt-2 list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="form-panel">
        <div class="space-y-1">
            <h2 class="section-title">Informasi Pengumuman</h2>
            <p class="section-copy">Isi judul, konten, dan lampiran pengumuman.</p>
        </div>

        <div class="space-y-5">
            <div>
                <label for="judul" class="field-label">Judul Pengumuman</label>
                <input
                    type="text"
                    name="judul"
                    id="judul"
                    value="{{ $pengumuman->judul ?? old('judul') }}"
                    class="field-input @error('judul') border-red-400 focus:border-red-500 focus:ring-red-500/20 @enderror"
                    placeholder="Contoh: Periode Pengajuan Usulan Dibuka"
                    required>
                @error('judul')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="isi" class="field-label">Isi Pengumuman</label>
                <textarea
                    name="isi"
                    id="isi"
                    rows="8"
                    class="field-input @error('isi') border-red-400 focus:border-red-500 focus:ring-red-500/20 @enderror"
                    placeholder="Masukkan isi pengumuman di sini..."
                    required>{{ $pengumuman->isi ?? old('isi') }}</textarea>
                <p class="mt-1 text-sm text-slate-500">Maksimal 5000 karakter.</p>
                @error('isi')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-4">
                <label class="flex items-start gap-3">
                    <input
                        type="checkbox"
                        name="is_public"
                        value="1"
                        @checked(old('is_public', $pengumuman->is_public ?? false))
                        class="mt-1 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>
                        <span class="field-label mb-0">Tampilkan juga sebagai pengumuman publik</span>
                        <span class="mt-1 block text-sm text-slate-600">Pengumuman publik akan muncul di landing page dan halaman pengumuman publik.</span>
                    </span>
                </label>
            </div>

            <div>
                <label for="file" class="field-label">Lampiran PDF</label>

                @if (isset($pengumuman) && $pengumuman->hasFile())
                    <div class="mb-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="font-medium text-slate-900">{{ $pengumuman->file_name }}</p>
                                <p class="text-sm text-slate-500">{{ number_format($pengumuman->file_size / 1024, 2) }} KB</p>
                            </div>
                            <a href="{{ route('admin.pengumuman.preview-file', $pengumuman) }}" target="_blank" class="btn btn-ghost">
                                Lihat File
                            </a>
                        </div>
                    </div>
                @endif

                <input
                    type="file"
                    name="file"
                    id="file"
                    accept=".pdf"
                    class="field-input @error('file') border-red-400 focus:border-red-500 focus:ring-red-500/20 @enderror">
                <p class="mt-1 text-sm text-slate-500">Format PDF, ukuran maksimal 10 MB.</p>
                @if (isset($pengumuman))
                    <p class="mt-1 text-sm text-slate-500">Kosongkan jika tidak ingin mengganti file.</p>
                @endif
                @error('file')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    <div class="form-panel">
        <div class="space-y-1">
            <h2 class="section-title">Penerima</h2>
            <p class="section-copy">Pilih user tertentu, role tertentu, atau bagikan ke semua user.</p>
        </div>

        <div class="space-y-5">
            <div class="rounded-2xl border border-primary-200 bg-primary-50 px-4 py-4">
                <label class="flex items-start gap-3">
                    <input
                        type="checkbox"
                        name="recipient_all"
                        value="1"
                        id="recipient_all"
                        @if (isset($currentRecipientAll) && $currentRecipientAll) checked @endif
                        class="mt-1 h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                    <span>
                        <span class="field-label mb-0">Bagikan ke semua user</span>
                        <span class="mt-1 block text-sm text-slate-600">Pengumuman akan diterima oleh Mahasiswa, Dosen, dan Koordinator.</span>
                    </span>
                </label>
            </div>

            <div id="recipient-options" class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <h3 class="field-label mb-3">Pilih User Tertentu</h3>
                    <input
                        type="text"
                        id="search-user"
                        placeholder="Cari nama user..."
                        class="field-input mb-4">

                    <div class="max-h-80 space-y-2 overflow-y-auto rounded-2xl border border-slate-200 bg-white p-3">
                        @forelse($users as $user)
                            <label class="user-item flex cursor-pointer items-start gap-3 rounded-xl px-3 py-2 hover:bg-slate-50"
                                data-name="{{ strtolower($user->name) }}"
                                data-username="{{ isset($user->npm) ? strtolower($user->npm) : '' }}">
                                <input
                                    type="checkbox"
                                    name="recipient_users[]"
                                    value="{{ $user->id }}"
                                    @if (isset($currentUserRecipients) && in_array($user->id, $currentUserRecipients)) checked @endif
                                    class="mt-1 h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                                <span class="min-w-0">
                                    <span class="block text-sm font-medium text-slate-900">{{ $user->name }}</span>
                                    <span class="block text-xs text-slate-500">{{ ucfirst($user->role) }}</span>
                                </span>
                            </label>
                        @empty
                            <p class="text-sm text-slate-500">Tidak ada user tersedia.</p>
                        @endforelse
                    </div>
                    @error('recipient_users')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <h3 class="field-label mb-3">Pilih Role</h3>
                    <div class="space-y-2 rounded-2xl border border-slate-200 bg-white p-3">
                        @foreach ($roles as $role)
                            @if ($role !== 'admin')
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl px-3 py-2 hover:bg-slate-50">
                                    <input
                                        type="checkbox"
                                        name="recipient_roles[]"
                                        value="{{ $role }}"
                                        @if (isset($currentRoleRecipients) && in_array($role, $currentRoleRecipients)) checked @endif
                                        class="mt-1 h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                                    <span>
                                        <span class="block text-sm font-medium text-slate-900">{{ ucfirst($role) }}</span>
                                        <span class="block text-xs text-slate-500">
                                            @php
                                                $roleLabels = [
                                                    'mahasiswa' => 'Semua Mahasiswa',
                                                    'dosen' => 'Semua Dosen',
                                                    'koordinator' => 'Semua Koordinator',
                                                ];
                                            @endphp
                                            {{ $roleLabels[$role] ?? $role }}
                                        </span>
                                    </span>
                                </label>
                            @endif
                        @endforeach
                    </div>
                    @error('recipient_roles')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-6 sm:flex-row sm:justify-end">
        <a href="{{ route('admin.pengumuman.index') }}" class="btn btn-secondary">
            Batal
        </a>
        <button type="submit" class="btn btn-primary">
            @if (isset($pengumuman))
                Update Pengumuman
            @else
                Simpan Pengumuman
            @endif
        </button>
    </div>

    <script>
        document.getElementById('search-user').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const userItems = document.querySelectorAll('.user-item');

            userItems.forEach(item => {
                const name = item.getAttribute('data-name');
                const username = item.getAttribute('data-username');
                item.style.display = name.includes(searchTerm) || username.includes(searchTerm) ? '' : 'none';
            });
        });

        document.getElementById('recipient_all').addEventListener('change', function(e) {
            const recipientOptions = document.getElementById('recipient-options');
            const recipientInputs = recipientOptions.querySelectorAll('input[type="checkbox"]');

            if (e.target.checked) {
                recipientOptions.style.opacity = '0.5';
                recipientOptions.style.pointerEvents = 'none';
                recipientInputs.forEach(input => input.checked = false);
            } else {
                recipientOptions.style.opacity = '1';
                recipientOptions.style.pointerEvents = 'auto';
            }
        });

        window.addEventListener('load', function() {
            const recipientAll = document.getElementById('recipient_all');
            if (recipientAll.checked) {
                const recipientOptions = document.getElementById('recipient-options');
                recipientOptions.style.opacity = '0.5';
                recipientOptions.style.pointerEvents = 'none';
            }
        });
    </script>
</form>
