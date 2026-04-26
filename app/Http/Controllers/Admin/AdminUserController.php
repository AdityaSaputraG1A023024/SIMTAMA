<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $filters = [
            'search' => $request->input('search', ''),
            'active' => $request->input('active', 'all'),
            'per_page' => (int) $request->input('per_page', 10),
        ];
        if (!in_array($filters['per_page'], [10, 25, 50], true)) {
            $filters['per_page'] = 10;
        }

        $query = User::query()->where('role', 'admin');

        if ($filters['search']) {
            $search = $filters['search'];
            $query->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if ($filters['active'] !== 'all') {
            $isActive = $filters['active'] === 'active';
            $query->where('is_active', $isActive);
        }

        $userList = $query
            ->orderBy('name')
            ->paginate($filters['per_page'])
            ->appends($filters);

        return view('admin.admin.index', [
            'userList' => $userList,
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        return view('admin.admin.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validateRequest($request);

        $user = User::create([
            'username' => $validated['username'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => 'admin',
            'password' => Hash::make($validated['password']),
            'is_active' => (bool) ($validated['is_active'] ?? false),
            'profile_completed' => $this->resolveProfileCompleted($validated),
        ]);

        // Handle avatar upload
        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars/admin', 'public');
            $user->avatar = $path;
            $user->save();
        }

        return redirect()->route('admin.admin-users.index')
            ->with('success', 'Akun admin berhasil ditambahkan.');
    }

    public function show(User $user)
    {
        abort_unless($user->role === 'admin', 404);

        return view('admin.admin.show', [
            'user' => $user,
        ]);
    }

    public function edit(User $user)
    {
        abort_unless($user->role === 'admin', 404);

        return view('admin.admin.edit', [
            'user' => $user,
        ]);
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->role === 'admin', 404);

        $validated = $this->validateRequest($request, $user);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'] ?? null;
        // Handle avatar upload
        if ($request->hasFile('avatar')) {
            // Delete old avatar if exists
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $path = $request->file('avatar')->store('avatars/admin', 'public');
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

        return redirect()->route('admin.admin-users.index')
            ->with('success', 'Akun admin berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        abort_unless($user->role === 'admin', 404);

        $user->delete();

        return redirect()->route('admin.admin-users.index')
            ->with('success', 'Akun admin berhasil dihapus.');
    }

    public function toggle(User $user)
    {
        abort_unless($user->role === 'admin', 404);

        $user->is_active = !$user->is_active;
        $user->save();

        return redirect()->route('admin.admin-users.index')
            ->with('success', 'Status akun admin berhasil diperbarui.');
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
            'is_active' => ['nullable', 'boolean'],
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
