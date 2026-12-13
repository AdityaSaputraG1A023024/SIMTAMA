<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DosenKoordinatorController extends Controller
{
    public function index(Request $request)
    {
        $filters = [
            'search' => $request->input('search', ''),
            'role' => $request->input('role', 'all'),
            'active' => $request->input('active', 'all'),
            'per_page' => (int) $request->input('per_page', 10),
        ];
        if (!in_array($filters['per_page'], [10, 25, 50], true)) {
            $filters['per_page'] = 10;
        }

        $query = User::query()
            ->whereIn('role', ['dosen', 'koordinator'])
            ->with('kbk');

        if ($filters['search']) {
            $search = $filters['search'];
            $query->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if ($filters['role'] !== 'all') {
            $query->where('role', $filters['role']);
        }

        if ($filters['active'] !== 'all') {
            $isActive = $filters['active'] === 'active';
            $query->where('is_active', $isActive);
        }

        $userList = $query
            ->orderBy('name')
            ->paginate($filters['per_page'])
            ->appends($filters);

        return view('admin.dosen.index', [
            'userList' => $userList,
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        return view('admin.dosen.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validateRequest($request);

        $user = User::create([
            'username' => $validated['username'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'jabatan_akademik' => $validated['jabatan_akademik'] ?? null,
            'pendidikan_terakhir' => $validated['pendidikan_terakhir'] ?? null,
            'homebase_informatika' => $request->boolean('homebase_informatika'),
            'password' => Hash::make($validated['password']),
            'is_active' => (bool) ($validated['is_active'] ?? false),
            'profile_completed' => $this->resolveProfileCompleted($validated),
        ]);

        // Handle avatar upload
        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars/dosen', 'public');
            $user->avatar = $path;
            $user->save();
        }

        return redirect()->route('admin.dosen.index')
            ->with('success', 'Akun dosen/koordinator berhasil ditambahkan.');
    }

    public function show(User $user)
    {
        abort_unless(in_array($user->role, ['dosen', 'koordinator'], true), 404);

        return view('admin.dosen.show', [
            'user' => $user,
        ]);
    }

    public function edit(User $user)
    {
        abort_unless(in_array($user->role, ['dosen', 'koordinator'], true), 404);

        return view('admin.dosen.edit', [
            'user' => $user,
        ]);
    }

    public function update(Request $request, User $user)
    {
        abort_unless(in_array($user->role, ['dosen', 'koordinator'], true), 404);

        $validated = $this->validateRequest($request, $user);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'] ?? null;
        $user->role = $validated['role'];
        $user->jabatan_akademik = $validated['jabatan_akademik'] ?? null;
        $user->pendidikan_terakhir = $validated['pendidikan_terakhir'] ?? null;
        $user->homebase_informatika = $request->boolean('homebase_informatika');
        // Handle avatar upload
        if ($request->hasFile('avatar')) {
            // Delete old avatar if exists
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $path = $request->file('avatar')->store('avatars/dosen', 'public');
            $user->avatar = $path;
        }

        $user->username = $validated['username'];
        $user->is_active = (bool) ($validated['is_active'] ?? false);

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->profile_completed = $this->resolveProfileCompleted($validated);
        $user->save();

        return redirect()->route('admin.dosen.index')
            ->with('success', 'Akun dosen/koordinator berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        abort_unless(in_array($user->role, ['dosen', 'koordinator'], true), 404);

        $user->delete();

        return redirect()->route('admin.dosen.index')
            ->with('success', 'Akun dosen/koordinator berhasil dihapus.');
    }

    public function toggle(User $user)
    {
        abort_unless(in_array($user->role, ['dosen', 'koordinator'], true), 404);

        $user->is_active = !$user->is_active;
        $user->save();

        return redirect()->route('admin.dosen.index')
            ->with('success', 'Status akun berhasil diperbarui.');
    }

    private function validateRequest(Request $request, ?User $user = null): array
    {
        $userId = $user?->id;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'username' => [
                'required',
                'string',
                'max:30',
                Rule::unique('users', 'username')->ignore($userId),
            ],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            'role' => ['required', Rule::in(['dosen', 'koordinator'])],
            'is_active' => ['nullable', 'boolean'],
            'jabatan_akademik' => ['nullable', Rule::in(array_keys(User::JABATAN_AKADEMIK))],
            'pendidikan_terakhir' => ['nullable', Rule::in(['S2', 'S3'])],
            'homebase_informatika' => ['nullable', 'boolean'],
        ];

        if ($user) {
            $rules['password'] = ['nullable', 'string', 'min:6', 'confirmed'];
        } else {
            $rules['password'] = ['required', 'string', 'min:6', 'confirmed'];
        }

        return $request->validate($rules);
    }

    private function resolveProfileCompleted(array $validated): bool
    {
        return filled($validated['name'])
            && filled($validated['email'])
            && filled($validated['phone'] ?? null);
    }
}
