<x-layouts::auth :title="__('Atur ulang kata sandi')">
    <div class="flex flex-col gap-8 max-w-md mx-auto">
        <x-auth-header :title="__('Buat kata sandi baru')" :description="__('Gunakan kata sandi baru yang belum pernah Anda gunakan untuk akun ini.')" />

        <x-auth-session-status :status="session('status')" />

        <div class="bg-sanmal-surface-card border border-sanmal-border rounded-lg p-6 shadow-sm w-full">
            <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-5">
                @csrf
                <input type="hidden" name="token" value="{{ request()->route('token') }}">

                <x-ui.input
                    name="email"
                    :value="request('email')"
                    :label="__('Alamat email')"
                    type="email"
                    required
                    autocomplete="email"
                    class:input="!h-12"
                />

                <x-ui.input
                    name="password"
                    :label="__('Kata sandi baru')"
                    type="password"
                    required
                    autocomplete="new-password"
                    :placeholder="__('Kata sandi baru')"
                    passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                    class:input="!h-12"
                    viewable
                />

                <x-ui.input
                    name="password_confirmation"
                    :label="__('Ulangi kata sandi baru')"
                    type="password"
                    required
                    autocomplete="new-password"
                    :placeholder="__('Ulangi kata sandi baru')"
                    passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                    class:input="!h-12"
                    viewable
                />

                <div class="flex items-center justify-end">
                    <x-ui.button type="submit" variant="primary" class="w-full min-h-12 text-base font-semibold" data-test="reset-password-button">
                        {{ __('Simpan kata sandi baru') }}
                    </x-ui.button>
                </div>
            </form>
        </div>
    </div>
</x-layouts::auth>
