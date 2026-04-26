<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengumuman;
use App\Models\PengumumanRecipient;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PengumumanController extends Controller
{
    /**
     * Display list of all pengumuman
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));
        $dateFrom = trim((string) $request->string('date_from'));
        $dateTo = trim((string) $request->string('date_to'));

        $pengumumanList = Pengumuman::with('creator', 'recipients')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($innerQuery) use ($search) {
                    $innerQuery
                        ->where('judul', 'like', '%' . $search . '%')
                        ->orWhere('isi', 'like', '%' . $search . '%')
                        ->orWhereHas('creator', function ($creatorQuery) use ($search) {
                            $creatorQuery->where('name', 'like', '%' . $search . '%');
                    });
                });
            })
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('created_at', '<=', $dateTo))
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.pengumuman.index', compact('pengumumanList', 'search', 'dateFrom', 'dateTo'));
    }

    /**
     * Show form untuk membuat pengumuman baru
     */
    public function create(): View
    {
        // Get semua user untuk dropdown (selain admin yang sedang login)
        $users = User::where('id', '!=', auth()->id())->orderBy('name')->get();
        
        // Available roles (admin tidak perlu dibagikan)
        $roles = ['mahasiswa', 'dosen', 'koordinator'];

        return view('admin.pengumuman.create', compact('users', 'roles'));
    }

    /**
     * Store pengumuman baru ke database
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string', 'max:5000'],
            'is_public' => ['nullable', 'boolean'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'], // 10MB max
            'recipient_all' => ['nullable', 'boolean'],
            'recipient_users' => ['nullable', 'array'],
            'recipient_users.*' => ['exists:users,id'],
            'recipient_roles' => ['nullable', 'array'],
            'recipient_roles.*' => ['in:mahasiswa,dosen,koordinator'],
        ]);

        // Upload file jika ada
        $filePath = null;
        $fileName = null;
        $fileSize = null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = $file->getClientOriginalName();
            $fileSize = $file->getSize();
            $filePath = $file->store('pengumuman', 'public');
        }

        // Create pengumuman
        $pengumuman = Pengumuman::create([
            'judul' => $validated['judul'],
            'isi' => $validated['isi'],
            'is_public' => (bool) ($validated['is_public'] ?? false),
            'file_path' => $filePath,
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'created_by' => auth()->id(),
        ]);

        // Jika bagikan ke semua, insert untuk semua roles
        if (!empty($validated['recipient_all'])) {
            foreach (['mahasiswa', 'dosen', 'koordinator'] as $role) {
                PengumumanRecipient::create([
                    'pengumuman_id' => $pengumuman->id,
                    'recipient_type' => 'role',
                    'recipient_value' => $role,
                ]);
            }
            $recipientMessage = 'semua user (Mahasiswa, Dosen, Koordinator)';
        } else {
            // Insert recipients dari selected users
            if (!empty($validated['recipient_users'])) {
                foreach ($validated['recipient_users'] as $userId) {
                    PengumumanRecipient::create([
                        'pengumuman_id' => $pengumuman->id,
                        'recipient_type' => 'user',
                        'recipient_value' => (string)$userId,
                    ]);
                }
            }

            // Insert recipients dari selected roles
            if (!empty($validated['recipient_roles'])) {
                foreach ($validated['recipient_roles'] as $role) {
                    PengumumanRecipient::create([
                        'pengumuman_id' => $pengumuman->id,
                        'recipient_type' => 'role',
                        'recipient_value' => $role,
                    ]);
                }
            }

            // Build success message
            $recipientCount = 0;
            $recipientMessage = '';

            if (!empty($validated['recipient_users'])) {
                $recipientCount += count($validated['recipient_users']);
                $recipientMessage .= count($validated['recipient_users']) . ' user';
            }

            if (!empty($validated['recipient_roles'])) {
                if ($recipientCount > 0) {
                    $recipientMessage .= ' + ';
                }
                $recipientMessage .= 'role ' . implode(', ', $validated['recipient_roles']);
            }

            if ($recipientCount === 0 && empty($validated['recipient_roles'])) {
                $recipientMessage = 'tidak ada recipient';
            }
        }

        return redirect()->route('admin.pengumuman.index')
            ->with('success', 'Pengumuman berhasil dibuat dan dikirim ke ' . $recipientMessage . '!');
    }

    /**
     * Show detail pengumuman
     */
    public function show(Pengumuman $pengumuman): View
    {
        $pengumuman->load(['creator', 'recipients']);

        // Get nama user untuk user recipients
        $userIds = $pengumuman->getUserRecipients();
        $userRecipients = !empty($userIds) ? User::whereIn('id', $userIds)->get() : collect();
        $roleRecipients = $pengumuman->getRoleRecipients();

        return view('admin.pengumuman.show', compact('pengumuman', 'userRecipients', 'roleRecipients'));
    }

    /**
     * Show form untuk edit pengumuman
     */
    public function edit(Pengumuman $pengumuman): View
    {
        $pengumuman->load('recipients');

        // Get semua user untuk dropdown
        $users = User::where('id', '!=', auth()->id())->orderBy('name')->get();
        
        // Available roles (admin tidak perlu dibagikan)
        $roles = ['mahasiswa', 'dosen', 'koordinator'];

        // Get current recipients
        $currentUserRecipients = $pengumuman->getUserRecipients();
        $currentRoleRecipients = $pengumuman->getRoleRecipients();
        
        // Check if all roles are selected (bagikan ke semua)
        $currentRecipientAll = count($currentRoleRecipients) === 3 && 
            in_array('mahasiswa', $currentRoleRecipients) &&
            in_array('dosen', $currentRoleRecipients) &&
            in_array('koordinator', $currentRoleRecipients) &&
            empty($currentUserRecipients);

        return view('admin.pengumuman.edit', compact('pengumuman', 'users', 'roles', 'currentUserRecipients', 'currentRoleRecipients', 'currentRecipientAll'));
    }

    /**
     * Update pengumuman
     */
    public function update(Request $request, Pengumuman $pengumuman): RedirectResponse
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string', 'max:5000'],
            'is_public' => ['nullable', 'boolean'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'recipient_all' => ['nullable', 'boolean'],
            'recipient_users' => ['nullable', 'array'],
            'recipient_users.*' => ['exists:users,id'],
            'recipient_roles' => ['nullable', 'array'],
            'recipient_roles.*' => ['in:mahasiswa,dosen,koordinator'],
        ]);

        // Prepare update data
        $updateData = [
            'judul' => $validated['judul'],
            'isi' => $validated['isi'],
            'is_public' => (bool) ($validated['is_public'] ?? false),
        ];

        // Handle file upload
        if ($request->hasFile('file')) {
            // Delete old file jika ada
            if ($pengumuman->file_path && Storage::disk('public')->exists($pengumuman->file_path)) {
                Storage::disk('public')->delete($pengumuman->file_path);
            }

            // Upload file baru
            $file = $request->file('file');
            $updateData['file_path'] = $file->store('pengumuman', 'public');
            $updateData['file_name'] = $file->getClientOriginalName();
            $updateData['file_size'] = $file->getSize();
        }

        // Update pengumuman
        $pengumuman->update($updateData);

        // Delete old recipients
        $pengumuman->recipients()->delete();

        // Jika bagikan ke semua, insert untuk semua roles
        if (!empty($validated['recipient_all'])) {
            foreach (['mahasiswa', 'dosen', 'koordinator'] as $role) {
                PengumumanRecipient::create([
                    'pengumuman_id' => $pengumuman->id,
                    'recipient_type' => 'role',
                    'recipient_value' => $role,
                ]);
            }
        } else {
            // Insert new recipients dari selected users
            if (!empty($validated['recipient_users'])) {
                foreach ($validated['recipient_users'] as $userId) {
                    PengumumanRecipient::create([
                        'pengumuman_id' => $pengumuman->id,
                        'recipient_type' => 'user',
                        'recipient_value' => (string)$userId,
                    ]);
                }
            }

            // Insert new recipients dari selected roles
            if (!empty($validated['recipient_roles'])) {
                foreach ($validated['recipient_roles'] as $role) {
                    PengumumanRecipient::create([
                        'pengumuman_id' => $pengumuman->id,
                        'recipient_type' => 'role',
                        'recipient_value' => $role,
                    ]);
                }
            }
        }

        return redirect()->route('admin.pengumuman.index')
            ->with('success', 'Pengumuman berhasil diupdate!');
    }

    /**
     * Delete pengumuman
     */
    public function destroy(Pengumuman $pengumuman): RedirectResponse
    {
        // Delete file dari storage
        if ($pengumuman->file_path && Storage::disk('public')->exists($pengumuman->file_path)) {
            Storage::disk('public')->delete($pengumuman->file_path);
        }

        $pengumuman->delete();

        return redirect()->route('admin.pengumuman.index')
            ->with('success', 'Pengumuman berhasil dihapus!');
    }

    /**
     * Download file attachment dari pengumuman
     */
    public function downloadFile(Pengumuman $pengumuman)
    {
        if (!$pengumuman->hasFile()) {
            return redirect()->route('admin.pengumuman.show', $pengumuman)
                ->with('error', 'File tidak ditemukan!');
        }

        $disk = Storage::disk('public');

        if (!$disk->exists($pengumuman->file_path)) {
            return redirect()->route('admin.pengumuman.show', $pengumuman)
                ->with('error', 'File attachment tidak ditemukan di storage!');
        }

        return response()->download($disk->path($pengumuman->file_path), $pengumuman->file_name);
    }

    /**
     * Preview file attachment
     */
    public function previewFile(Pengumuman $pengumuman)
    {
        if (!$pengumuman->hasFile()) {
            return redirect()->route('admin.pengumuman.show', $pengumuman)
                ->with('error', 'File tidak ditemukan!');
        }

        $disk = Storage::disk('public');

        if (!$disk->exists($pengumuman->file_path)) {
            return redirect()->route('admin.pengumuman.show', $pengumuman)
                ->with('error', 'File attachment tidak ditemukan di storage!');
        }

        return response()->file($disk->path($pengumuman->file_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pengumuman->file_name . '"',
        ]);
    }
}
