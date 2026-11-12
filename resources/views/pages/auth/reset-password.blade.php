<x-layouts::auth :title="__('Atur ulang kata sandi')">
    <div class="flex flex-col gap-8">
        <x-auth-header :title="__('Atur ulang kata sandi')" :description="__('Masukkan kata sandi baru Anda di bawah ini')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-5">
            @csrf
            <!-- Token -->
            <input type="hidden" name="token" value="{{ request()->route('token') }}">

            <!-- Email Address -->
            <x-ui.input
                name="email"
                :value="request('email')"
                :label="__('Alamat email')"
                type="email"
                required
                autocomplete="email"
            />

            <!-- Password -->
            <x-ui.input
                name="password"
                :label="__('Kata sandi baru')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Kata sandi baru')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <!-- Confirm Password -->
            <x-ui.input
                name="password_confirmation"
                :label="__('Konfirmasi kata sandi baru')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Konfirmasi kata sandi baru')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <div class="flex items-center justify-end">
                <x-ui.button type="submit" variant="primary" class="w-full min-h-12 text-base font-semibold" data-test="reset-password-button">
                    {{ __('Simpan kata sandi baru') }}
                </x-ui.button>
            </div>
        </form>
    </div>
</x-layouts::auth>
