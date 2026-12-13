<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PersyaratanBerkas;
use App\Services\BerkasRequirementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManajemenBerkasController extends Controller
{
    public function __construct(
        private readonly BerkasRequirementService $berkasRequirementService,
    ) {
    }

    public function index(Request $request): View
    {
        $selectedTahap = $request->string('tahap')->toString();
        if (!in_array($selectedTahap, PersyaratanBerkas::TAHAP_OPTIONS, true)) {
            $selectedTahap = PersyaratanBerkas::TAHAP_SEMPRO;
        }

        $groupedRequirements = $this->berkasRequirementService
            ->groupedRequirements()
            ->map(fn ($items) => $items->loadCount('berkasMahasiswa'));

        return view('admin.manajemen-berkas.index', [
            'groupedRequirements' => $groupedRequirements,
            'stageLabels' => $this->berkasRequirementService->stageLabels(),
            'stageOptions' => PersyaratanBerkas::TAHAP_OPTIONS,
            'selectedTahap' => $selectedTahap,
            'selectedRequirements' => $groupedRequirements->get($selectedTahap, collect()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahap' => ['required', 'in:'.implode(',', PersyaratanBerkas::TAHAP_OPTIONS)],
            'kode' => ['required', 'alpha_dash', 'max:100'],
            'nama' => ['required', 'string', 'max:255'],
            'urutan' => ['required', 'integer', 'min:1', 'max:999'],
            'jalur' => ['nullable', 'in:reguler,publikasi'],
            'wajib' => ['sometimes', 'boolean'],
            'selected_tahap' => ['nullable', 'in:'.implode(',', PersyaratanBerkas::TAHAP_OPTIONS)],
        ]);

        $exists = PersyaratanBerkas::query()
            ->where('tahap', $validated['tahap'])
            ->where('kode', $validated['kode'])
            ->exists();

        if ($exists) {
            return back()
                ->withErrors(['kode' => 'Kode requirement sudah dipakai pada tahap ini.'])
                ->withInput();
        }

        PersyaratanBerkas::create([
            'tahap' => $validated['tahap'],
            'kode' => $validated['kode'],
            'nama' => $validated['nama'],
            'urutan' => $validated['urutan'],
            'jalur' => $validated['jalur'] ?? null,
            'wajib' => $validated['wajib'] ?? true,
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.manajemen-berkas.index', ['tahap' => $validated['selected_tahap'] ?? $validated['tahap']])
            ->with('success', 'Requirement berkas berhasil ditambahkan.');
    }

    public function update(Request $request, PersyaratanBerkas $persyaratanBerkas): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'urutan' => ['required', 'integer', 'min:1', 'max:999'],
            'jalur' => ['nullable', 'in:reguler,publikasi'],
            'wajib' => ['sometimes', 'boolean'],
            'selected_tahap' => ['nullable', 'in:'.implode(',', PersyaratanBerkas::TAHAP_OPTIONS)],
        ]);

        $persyaratanBerkas->update([
            'nama' => $validated['nama'],
            'urutan' => $validated['urutan'],
            'jalur' => $validated['jalur'] ?? null,
            'wajib' => $validated['wajib'] ?? $persyaratanBerkas->wajib,
        ]);

        return redirect()
            ->route('admin.manajemen-berkas.index', ['tahap' => $validated['selected_tahap'] ?? $persyaratanBerkas->tahap])
            ->with('success', 'Requirement berkas berhasil diperbarui.');
    }

    public function toggle(Request $request, PersyaratanBerkas $persyaratanBerkas): RedirectResponse
    {
        $validated = $request->validate([
            'selected_tahap' => ['nullable', 'in:'.implode(',', PersyaratanBerkas::TAHAP_OPTIONS)],
        ]);

        $persyaratanBerkas->update([
            'is_active' => !$persyaratanBerkas->is_active,
        ]);

        return redirect()
            ->route('admin.manajemen-berkas.index', ['tahap' => $validated['selected_tahap'] ?? $persyaratanBerkas->tahap])
            ->with(
                'success',
                $persyaratanBerkas->is_active
                    ? 'Requirement berkas berhasil diaktifkan.'
                    : 'Requirement berkas berhasil dinonaktifkan.'
            );
    }

    public function destroy(Request $request, PersyaratanBerkas $persyaratanBerkas): RedirectResponse
    {
        $validated = $request->validate([
            'selected_tahap' => ['nullable', 'in:'.implode(',', PersyaratanBerkas::TAHAP_OPTIONS)],
        ]);

        if ($persyaratanBerkas->berkasMahasiswa()->exists()) {
            return redirect()
                ->route('admin.manajemen-berkas.index', ['tahap' => $validated['selected_tahap'] ?? $persyaratanBerkas->tahap])
                ->with('error', 'Requirement berkas tidak bisa dihapus karena sudah dipakai pada histori upload mahasiswa. Nonaktifkan requirement ini jika ingin menyembunyikannya.');
        }

        $persyaratanBerkas->delete();

        return redirect()
            ->route('admin.manajemen-berkas.index', ['tahap' => $validated['selected_tahap'] ?? $persyaratanBerkas->tahap])
            ->with('success', 'Requirement berkas berhasil dihapus.');
    }
}
