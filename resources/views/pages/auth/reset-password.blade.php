<x-layouts::auth :title="__('Atur ulang kata sandi')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Buat kata sandi baru')"
            :description="__('Gunakan kata sandi baru yang belum pernah Anda gunakan untuk akun ini.')"
        />

        <x-auth-session-status :status="session('status')" />

        <x-auth.card>
            <form
                method="POST"
                action="{{ route('password.update') }}"
                class="flex flex-col gap-5"
                x-data="authForm({ trackPassword: true, trackConfirmation: true })"
                x-on:submit="handleSubmit()"
            >
                @csrf
                <input type="hidden" name="token" value="{{ request()->route('token') }}">

                <x-auth.error-summary />

                <x-ui.input
                    name="email"
                    :value="old('email', request('email'))"
                    :label="__('Alamat email')"
                    type="email"
                    required
                    autocomplete="email"
                    class:input="!h-12"
                />

                <div class="space-y-2">
                    <x-ui.input
                        name="password"
                        :label="__('Kata sandi baru')"
                        type="password"
                        required
                        autocomplete="new-password"
                        :placeholder="__('Minimal 8 karakter dengan huruf & angka')"
                        passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                        x-model="password"
                        x-on:keydown="handleKey($event)"
                        x-on:keyup="handleKey($event)"
                        class:input="!h-12"
                        viewable
                    />
                    <x-auth.caps-lock-alert />
                </div>

                <x-ui.input
                    name="password_confirmation"
                    :label="__('Ulangi kata sandi baru')"
                    type="password"
                    required
                    autocomplete="new-password"
                    :placeholder="__('Masukkan ulang kata sandi baru')"
                    passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                    x-model="passwordConfirmation"
                    x-on:keydown="handleKey($event)"
                    x-on:keyup="handleKey($event)"
                    class:input="!h-12"
                    viewable
                />

                <x-auth.password-checklist />

                <x-ui.button
                    type="submit"
                    variant="primary"
                    class="w-full min-h-12 text-base font-semibold"
                    data-test="reset-password-button"
                    x-bind:disabled="submitting"
                >
                    <span x-show="!submitting">{{ __('Simpan kata sandi baru') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('Menyimpan kata sandi…') }}</span>
                </x-ui.button>
            </form>
        </x-auth.card>
    </div>
</x-layouts::auth>
