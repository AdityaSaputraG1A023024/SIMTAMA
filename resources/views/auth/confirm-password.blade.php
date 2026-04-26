<x-guest-layout>
    <div class="auth-shell flex items-center justify-center">
        <div class="auth-card">
            <div class="auth-brand">
                <img src="{{ asset('images/logo.png') }}" class="h-11 w-11" alt="Logo">
                <h2 class="auth-title">Konfirmasi Password</h2>
            </div>

            <p class="auth-copy">
                Ini adalah area yang aman. Konfirmasikan password Anda sebelum melanjutkan.
            </p>

            <form method="POST" action="{{ route('password.confirm') }}" class="auth-form">
                @csrf

                <div>
                    <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Password</label>
                    <input id="password" class="field-input" type="password" name="password" required autocomplete="current-password" />
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <button type="submit" class="btn-primary w-full">
                    Konfirmasi
                </button>
            </form>
        </div>
    </div>
</x-guest-layout>
