<x-guest-layout>
    <div class="auth-shell flex items-center justify-center">
        <div class="auth-card">
            <div class="auth-brand">
                <img src="{{ asset('images/logo.png') }}" class="h-11 w-11" alt="Logo">
                <div>
                    <h2 class="auth-title">Simtama</h2>
                    <p class="text-xs font-medium uppercase tracking-[0.24em] text-slate-400">Universitas Bengkulu</p>
                </div>
            </div>

            <p class="auth-copy">
                Masukkan username dan password akun Anda.
            </p>

            <x-auth-session-status class="app-alert-info" :status="session('status')" />

            <form method="POST" action="{{ route('login') }}" class="auth-form">
                @csrf

                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Username</label>
                    <input
                        id="login"
                        type="text"
                        name="login"
                        value="{{ old('login') }}"
                        placeholder="Masukkan username"
                        required
                        autofocus
                        autocomplete="username"
                        class="field-input"
                    >
                    <x-input-error :messages="$errors->get('login')" class="mt-2" />
                </div>

                <div class="relative">
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Password</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        class="field-input pr-10"
                    >

                    <button type="button"
                            onclick="togglePassword()"
                            class="absolute right-3 top-[42px] text-slate-400 hover:text-slate-600 focus:outline-none"
                            aria-label="Toggle password visibility">
                        <svg id="eyeOpen" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <svg id="eyeClose" class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.956 9.956 0 012.223-3.592M6.223 6.223A9.956 9.956 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.97 9.97 0 01-4.132 5.411M15 12a3 3 0 01-3 3m0 0a3 3 0 01-3-3m3 3l7 7M3 3l7 7"/>
                        </svg>
                    </button>
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <div class="flex items-center justify-between gap-4">
                    <label for="remember_me" class="inline-flex items-center gap-3 text-sm text-slate-600">
                        <input
                            id="remember_me"
                            type="checkbox"
                            name="remember"
                            class="rounded border-slate-300 text-primary-600 shadow-sm focus:ring-primary-500"
                            @checked(old('remember'))
                        >
                        <span>Remember me</span>
                    </label>

                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="auth-link">
                            Lupa password?
                        </a>
                    @endif
                </div>

                <button type="submit" class="btn-primary w-full">
                    Login
                </button>

                <div class="border-t border-slate-200 pt-4 text-center">
                    <a href="{{ url('/') }}" class="auth-link">
                        Kembali ke Home
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
    function togglePassword() {
        const password = document.getElementById('password');
        const eyeOpen = document.getElementById('eyeOpen');
        const eyeClose = document.getElementById('eyeClose');

        if (password.type === 'password') {
            password.type = 'text';
            eyeOpen.classList.add('hidden');
            eyeClose.classList.remove('hidden');
        } else {
            password.type = 'password';
            eyeOpen.classList.remove('hidden');
            eyeClose.classList.add('hidden');
        }
    }
    </script>
</x-guest-layout>
