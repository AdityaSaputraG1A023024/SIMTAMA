<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KBK;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KBKController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $dateFrom = trim($request->string('date_from')->toString());
        $dateTo = trim($request->string('date_to')->toString());

        $query = KBK::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('kode', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%");
            });
        }

        if ($dateFrom !== '') {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo !== '') {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $kbkList = $query
            ->with(['dosenDanKoordinator'])
            ->withCount(['dosenDanKoordinator'])
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('admin.kbk.index', [
            'kbkList' => $kbkList,
            'filters' => [
                'search' => $search,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    public function show(KBK $kbk): View
    {
        $kbk->load('dosenDanKoordinator');

        return view('admin.kbk.show', [
            'kbk' => $kbk,
        ]);
    }

    public function create(): View
    {
        return view('admin.kbk.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);

        KBK::create($validated);

        return redirect()
            ->route('admin.kbk.index')
            ->with('success', 'KBK berhasil ditambahkan.');
    }

    public function edit(KBK $kbk): View
    {
        $kbk->load('dosenDanKoordinator');

        return view('admin.kbk.edit', [
            'kbk' => $kbk,
            'assignableUsers' => $this->getAssignableUsers($kbk->id),
        ]);
    }

    public function update(Request $request, KBK $kbk): RedirectResponse
    {
        $validated = $this->validatePayload($request, $kbk->id);

        $dosenUserIds = collect($validated['dosen_user_ids'] ?? [])->map(fn ($id) => (int) $id)->all();
        unset($validated['dosen_user_ids']);

        DB::transaction(function () use ($kbk, $validated, $dosenUserIds) {
            $kbk->update($validated);

            User::where('kbk_id', $kbk->id)
                ->whereIn('role', ['dosen', 'koordinator'])
                ->whereNotIn('id', $dosenUserIds)
                ->update(['kbk_id' => null]);

            if (!empty($dosenUserIds)) {
                User::whereIn('id', $dosenUserIds)
                    ->whereIn('role', ['dosen', 'koordinator'])
                    ->update(['kbk_id' => $kbk->id]);
            }
        });

        return redirect()
            ->route('admin.kbk.index')
            ->with('success', 'KBK berhasil diperbarui.');
    }

    public function destroy(KBK $kbk): RedirectResponse
    {
        $kbk->delete();

        return redirect()
            ->route('admin.kbk.index')
            ->with('success', 'KBK berhasil dihapus.');
    }

    private function validatePayload(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:kbk,kode,' . ($ignoreId ?? 'null')],
            'nama' => ['required', 'string', 'max:150', 'unique:kbk,nama,' . ($ignoreId ?? 'null')],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'dosen_user_ids' => ['nullable', 'array'],
            'dosen_user_ids.*' => ['integer', 'exists:users,id'],
        ], [], [
            'kode' => 'Kode KBK',
            'nama' => 'Nama KBK',
            'deskripsi' => 'Deskripsi',
            'dosen_user_ids' => 'Dosen/Koordinator KBK',
        ]);

        $selectedIds = collect($validated['dosen_user_ids'] ?? []);

        if ($selectedIds->isNotEmpty()) {
            $validCount = User::query()
                ->whereIn('id', $selectedIds)
                ->whereIn('role', ['dosen', 'koordinator'])
                ->count();

            if ($validCount !== $selectedIds->count()) {
                throw ValidationException::withMessages([
                    'dosen_user_ids' => 'Assignment KBK hanya boleh untuk user role dosen atau koordinator.',
                ]);
            }
        }

        return $validated;
    }

    private function getAssignableUsers(?int $currentKbkId = null)
    {
        return User::query()
            ->whereIn('role', ['dosen', 'koordinator'])
            ->orderBy('name')
            ->get();
    }
}
