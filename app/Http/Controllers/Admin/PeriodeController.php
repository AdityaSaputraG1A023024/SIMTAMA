<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Periode;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PeriodeController extends Controller
{
    /**
     * Display list of all periode
     */
    public function index()
    {
        $periode = Periode::orderBy('id')->get();
        return view('admin.periode.index', compact('periode'));
    }

    /**
     * Update periode settings
     */
    public function update(Request $request, Periode $periode)
    {
        $validated = $request->validate([
            'is_open' => 'required|boolean',
            'otomatis' => ['sometimes', 'boolean', Rule::prohibitedIf($request->boolean('otomatis') && !$periode->bisaOtomatis())],
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'kuota' => 'nullable|integer|min:1',
            'catatan' => 'nullable|string|max:1000',
        ]);

        $periode->update($validated);

        return back()->with('success', "Pengaturan periode {$periode->jenis_label} berhasil diupdate!");
    }

    /**
     * Quick toggle open/close
     */
    public function toggle(Periode $periode)
    {
        $periode->update(['is_open' => !$periode->is_open]);
        
        $status = $periode->is_open ? 'dibuka' : 'ditutup';
        return back()->with('success', "Periode {$periode->jenis_label} berhasil {$status}!");
    }
}