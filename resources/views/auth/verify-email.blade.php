<x-guest-layout>
    <div class="auth-shell flex items-center justify-center">
        <div class="auth-card">
            <div class="auth-brand">
                <img src="{{ asset('images/logo.png') }}" class="h-11 w-11" alt="Logo">
                <h2 class="auth-title">Verifikasi Email</h2>
            </div>

            <p class="auth-copy">
                Sebelum melanjutkan, verifikasi alamat email Anda melalui tautan yang sudah kami kirimkan. Jika belum menerima email, Anda bisa mengirim ulang dari sini.
            </p>

            @if (session('status') == 'verification-link-sent')
                <div class="app-alert-success">
                    Link verifikasi baru sudah dikirim ke email Anda.
                </div>
            @endif

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button type="submit" class="btn-primary w-full sm:w-auto">
                        Kirim Ulang Verifikasi
                    </button>
                </form>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="action-link-muted">
                        Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-guest-layout>
