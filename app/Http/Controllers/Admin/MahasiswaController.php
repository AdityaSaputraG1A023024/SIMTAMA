<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\StoreEligibilityRequest;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MahasiswaController extends Controller
{
    public function index(Request $request)
    {
        $filters = [
            'search' => $request->get('search', ''),
            'active' => $request->get('active', 'all'),
            'eligibility' => $request->get('eligibility', 'all'),
            'per_page' => (int) $request->get('per_page', 10),
        ];

        if (!in_array($filters['per_page'], [10, 25, 50], true)) {
            $filters['per_page'] = 10;
        }

        $query = Mahasiswa::query()
            ->with(['user', 'dosenPA']);

        if ($filters['search']) {
            $search = $filters['search'];
            $query->where(function ($sub) use ($search) {
                $sub->where('npm', 'like', "%{$search}%")
                    ->orWhere('angkatan', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%");
                    });
            });
        }

        if ($filters['active'] !== 'all') {
            $isActive = $filters['active'] === 'active';
            $query->whereHas('user', function ($userQuery) use ($isActive) {
                $userQuery->where('is_active', $isActive);
            });
        }

        if ($filters['eligibility'] === 'menunggu') {
            $query->menungguVerifikasiEligibility();
        }

        $mahasiswaList = $query
            ->orderBy('npm')
            ->paginate($filters['per_page'])
            ->appends($filters);

        return view('admin.mahasiswa.index', [
            'mahasiswaList' => $mahasiswaList,
            'filters' => $filters,
            'jumlahMenunggu' => Mahasiswa::menungguVerifikasiEligibility()->count(),
        ]);
    }

    public function show(Mahasiswa $mahasiswa)
    {
        $mahasiswa->load(['user', 'dosenPA', 'dataAkademik.verifikator']);

        return view('admin.mahasiswa.show', [
            'mahasiswa' => $mahasiswa,
        ]);
    }

    public function verifyEligibility(Request $request, Mahasiswa $mahasiswa)
    {
        $validated = $request->validate([
            'is_eligible_ta' => ['required', 'boolean'],
        ]);

        abort_unless($mahasiswa->eligible_checked_at && is_array($mahasiswa->eligibility_answers), 422, 'Mahasiswa belum mengirim pernyataan eligibility.');

        $approved = (bool) $validated['is_eligible_ta'];
        $belumTerpenuhi = collect(array_keys(StoreEligibilityRequest::QUESTIONS))
            ->contains(fn (string $field) => ($mahasiswa->eligibility_answers[$field] ?? null) !== 'ya');

        if ($approved && $belumTerpenuhi) {
            return back()->withErrors(['is_eligible_ta' => 'Eligibility tidak dapat disetujui karena ada jawaban yang menyatakan syarat belum terpenuhi.']);
        }

        $mahasiswa->update([
            'is_eligible_ta' => $approved,
            'eligibility_verified_at' => now(),
            'eligibility_verified_by' => $request->user()->id,
        ]);

        return back()->with('success', $approved
            ? 'Eligibility mahasiswa telah diverifikasi dan disetujui.'
            : 'Eligibility mahasiswa telah diverifikasi dan ditolak.');
    }

    public function simpanDataAkademik(Request $request, Mahasiswa $mahasiswa)
    {
        $validated = $request->validate([
            'sks_lulus' => ['required', 'integer', 'between:0,200'],
            'ipk' => ['required', 'numeric', 'between:0,4'],
            'ada_nilai_d_e' => ['required', 'boolean'],
            'nilai_metodologi' => ['nullable', Rule::in(config('skripsi.nilai_huruf'))],
            'mk_skripsi_di_krs' => ['required', 'boolean'],
            'mk_peminatan' => ['required', 'integer', 'between:0,50'],
            'sks_peminatan' => ['required', 'integer', 'between:0,200', 'lte:sks_lulus'],
        ], [], [
            'sks_lulus' => 'SKS lulus',
            'ipk' => 'IPK',
            'ada_nilai_d_e' => 'nilai D/E',
            'nilai_metodologi' => 'nilai Metodologi Penelitian',
            'mk_skripsi_di_krs' => 'Mata Kuliah Skripsi di KRS',
            'mk_peminatan' => 'jumlah mata kuliah peminatan',
            'sks_peminatan' => 'SKS peminatan',
        ]);

        $mahasiswa->dataAkademik()->updateOrCreate([], [
            ...$validated,
            'nilai_metodologi' => $validated['nilai_metodologi'] ?? null,
            'diverifikasi_oleh' => $request->user()->id,
            'diverifikasi_at' => now(),
        ]);

        return back()->with('success', 'Data akademik mahasiswa telah disimpan dan diverifikasi.');
    }

    public function create()
    {
        return view('admin.mahasiswa.create', [
            'dosenList' => $this->getDosenList(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateRequest($request);

        DB::transaction(function () use ($validated, $request) {
            $user = User::create([
                'username' => $validated['npm'],
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'role' => 'mahasiswa',
                'password' => Hash::make($validated['password']),
                'is_active' => (bool) ($validated['is_active'] ?? false),
            ]);

            // Handle avatar upload
            if ($request->hasFile('avatar')) {
                $path = $request->file('avatar')->store('avatars/mahasiswa', 'public');
                $user->avatar = $path;
                $user->save();
            }

            $mahasiswa = Mahasiswa::create([
                'user_id' => $user->id,
                'npm' => $validated['npm'],
                'angkatan' => $validated['angkatan'],
                'dosen_pa_id' => $validated['dosen_pa_id'] ?? null,
                'alamat' => $validated['alamat'] ?? null,
                'tempat_lahir' => $validated['tempat_lahir'] ?? null,
                'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
                'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
            ]);

            $user->profile_completed = $this->resolveProfileCompleted($user, $mahasiswa);
            $user->save();
        });

        return redirect()->route('admin.mahasiswa.index')
            ->with('success', 'Mahasiswa berhasil ditambahkan.');
    }

    public function edit(Mahasiswa $mahasiswa)
    {
        $mahasiswa->load('user');

        return view('admin.mahasiswa.edit', [
            'mahasiswa' => $mahasiswa,
            'dosenList' => $this->getDosenList(),
        ]);
    }

    public function update(Request $request, Mahasiswa $mahasiswa)
    {
        $validated = $this->validateRequest($request, $mahasiswa);

        DB::transaction(function () use ($validated, $mahasiswa, $request) {
            $user = $mahasiswa->user;
            $user->name = $validated['name'];
            $user->email = $validated['email'];
            $user->phone = $validated['phone'] ?? null;
            $user->is_active = (bool) ($validated['is_active'] ?? false);
            $user->username = $validated['npm'];

            if (!empty($validated['password'])) {
                $user->password = Hash::make($validated['password']);
            }

            // Handle avatar upload
            if ($request->hasFile('avatar')) {
                // Delete old avatar if exists
                if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                    Storage::disk('public')->delete($user->avatar);
                }
                $path = $request->file('avatar')->store('avatars/mahasiswa', 'public');
                $user->avatar = $path;
            }

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $mahasiswa->update([
                'npm' => $validated['npm'],
                'angkatan' => $validated['angkatan'],
                'dosen_pa_id' => $validated['dosen_pa_id'] ?? null,
                'alamat' => $validated['alamat'] ?? null,
                'tempat_lahir' => $validated['tempat_lahir'] ?? null,
                'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
                'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
            ]);

            $user->profile_completed = $this->resolveProfileCompleted($user, $mahasiswa);
            $user->save();
        });

        return redirect()->route('admin.mahasiswa.index')
            ->with('success', 'Data mahasiswa berhasil diperbarui.');
    }

    public function destroy(Mahasiswa $mahasiswa)
    {
        $mahasiswa->user()->delete();

        return redirect()->route('admin.mahasiswa.index')
            ->with('success', 'Mahasiswa berhasil dihapus.');
    }

    public function toggle(Mahasiswa $mahasiswa)
    {
        $user = $mahasiswa->user;
        $user->is_active = !$user->is_active;
        $user->save();

        return redirect()->route('admin.mahasiswa.index')
            ->with('success', 'Status akun mahasiswa berhasil diperbarui.');
    }

    private function getDosenList()
    {
        return User::whereIn('role', ['dosen', 'koordinator'])
            ->orderBy('name')
            ->get();
    }

    private function validateRequest(Request $request, ?Mahasiswa $mahasiswa = null): array
    {
        $userId = $mahasiswa?->user_id;
        $mahasiswaId = $mahasiswa?->id;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'npm' => [
                'required',
                'string',
                'max:30',
                Rule::unique('mahasiswa', 'npm')->ignore($mahasiswaId),
                Rule::unique('users', 'username')->ignore($userId),
            ],
            'angkatan' => ['required', 'digits:4'],
            'dosen_pa_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->whereIn('role', ['dosen', 'koordinator']);
                }),
            ],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'tempat_lahir' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir' => ['nullable', 'date'],
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
            'is_active' => ['nullable', 'boolean'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ];

        if ($mahasiswa) {
            $rules['password'] = ['nullable', 'string', 'min:6', 'confirmed'];
        } else {
            $rules['password'] = ['required', 'string', 'min:6', 'confirmed'];
        }

        return $request->validate($rules);
    }

    private function resolveProfileCompleted(User $user, Mahasiswa $mahasiswa): bool
    {
        $baseCompleted = filled($user->name) && filled($user->email) && filled($user->phone);

        return $baseCompleted
            && filled($mahasiswa->alamat)
            && filled($mahasiswa->tempat_lahir)
            && filled($mahasiswa->tanggal_lahir)
            && filled($mahasiswa->jenis_kelamin);
    }
}
