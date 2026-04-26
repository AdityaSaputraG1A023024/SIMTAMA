<x-guest-layout>
    <div class="auth-shell flex items-center justify-center">
        <div class="auth-card">
            <div class="auth-brand">
                <img src="{{ asset('images/logo.png') }}" class="h-11 w-11" alt="Logo">
                <h2 class="auth-title">Reset Password</h2>
            </div>

            <p class="auth-copy">
                Masukkan email terdaftar untuk menerima link reset password.
            </p>

            <x-auth-session-status class="app-alert-info" :status="session('status')" />

            <form method="POST" action="{{ route('password.email') }}" class="auth-form">
                @csrf

                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="Masukkan email"
                        required
                        autofocus
                        class="field-input"
                    >
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <button type="submit" class="btn-primary w-full">
                    Kirim Link Reset
                </button>

                <div class="text-center">
                    <a href="{{ route('login') }}" class="auth-link">
                        Kembali ke Login
                    </a>
                </div>
            </form>
        </div>
    </div>
</x-guest-layout>
