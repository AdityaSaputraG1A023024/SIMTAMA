<x-guest-layout>
    <div class="auth-shell flex items-center justify-center">
        <div class="auth-card">
            <div class="auth-brand">
                <img src="{{ asset('images/logo.png') }}" class="h-11 w-11" alt="Logo">
                <h2 class="auth-title">Atur Ulang Password</h2>
            </div>

            <p class="auth-copy">
                Masukkan email dan password baru untuk mengaktifkan kembali akses akun Anda.
            </p>

            <form method="POST" action="{{ route('password.store') }}" class="auth-form">
                @csrf
                <input type="hidden" name="token" value="{{ $request->route('token') }}">

                <div>
                    <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email</label>
                    <input id="email" class="field-input" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <div>
                    <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Password Baru</label>
                    <input id="password" class="field-input" type="password" name="password" required autocomplete="new-password" />
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-slate-700">Konfirmasi Password</label>
                    <input id="password_confirmation" class="field-input" type="password" name="password_confirmation" required autocomplete="new-password" />
                    <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                </div>

                <button type="submit" class="btn-primary w-full">
                    Reset Password
                </button>
            </form>
        </div>
    </div>
</x-guest-layout>
