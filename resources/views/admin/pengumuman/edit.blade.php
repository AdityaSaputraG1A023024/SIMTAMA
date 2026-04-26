@extends('layouts.sidebar')

@section('pageTitle', 'Edit Pengumuman')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h1 class="page-title">Edit Pengumuman</h1>
                <p class="page-subtitle">Perbarui isi, lampiran, dan target penerima pengumuman.</p>
            </div>
            <a href="{{ route('admin.pengumuman.show', $pengumuman) }}" class="btn btn-secondary">
                Kembali
            </a>
        </div>

        <div class="form-shell">
            @include('admin.pengumuman.form', [
                'action' => route('admin.pengumuman.update', $pengumuman),
                'pengumuman' => $pengumuman,
                'currentUserRecipients' => $currentUserRecipients,
                'currentRoleRecipients' => $currentRoleRecipients,
                'currentRecipientAll' => $currentRecipientAll,
            ])
        </div>
    </div>
@endsection
