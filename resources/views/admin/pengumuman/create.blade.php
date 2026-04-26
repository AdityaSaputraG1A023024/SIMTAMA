@extends('layouts.sidebar')

@section('pageTitle', 'Buat Pengumuman')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h1 class="page-title">Buat Pengumuman</h1>
                <p class="page-subtitle">Susun pengumuman baru untuk user tertentu, role, atau publik.</p>
            </div>
            <a href="{{ route('admin.pengumuman.index') }}" class="btn btn-secondary">
                Kembali
            </a>
        </div>

        <div class="form-shell">
            @include('admin.pengumuman.form', [
                'action' => route('admin.pengumuman.store'),
            ])
        </div>
    </div>
@endsection
