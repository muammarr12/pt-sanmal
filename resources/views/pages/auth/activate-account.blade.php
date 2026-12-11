<x-layouts::auth :title="__('Aktivasi akun')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Aktivasi akun pegawai')"
            :description="__('Buat kata sandi pribadi untuk mulai menggunakan portal SanMal.')"
        />

        @isset($accountName)
            <x-auth.identity-badge
                :name="$accountName"
                :email="$accountEmail"
                :code="$employeeNumber ?? null"
            />
        @endisset

        <flux:callout variant="info" icon="information-circle">
            <flux:callout.heading>{{ __('Verifikasi email dilakukan setelah masuk') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Setelah akun aktif, buka menu Keamanan Akun untuk memverifikasi alamat email.') }}</flux:callout.text>
        </flux:callout>

        <x-auth.card>
            <form
                method="POST"
                action="{{ route('employee-activation.store', ['token' => $token]) }}"
                class="flex flex-col gap-5"
                x-data="authForm({ trackPassword: true, trackConfirmation: true })"
                x-on:submit="handleSubmit()"
            >
                @csrf

                <x-auth.error-summary />

                <div class="space-y-2">
                    <x-ui.input
    size="lg"
                        name="password"
                        type="password"
                        passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                        :label="__('Kata sandi baru')"
                        required
                        autocomplete="new-password"
                        :placeholder="__('Minimal 8 karakter dengan huruf & angka')"
                        x-model="password"
                        x-on:keydown="handleKey($event)"
                        x-on:keyup="handleKey($event)"
                                                viewable
                    />
                    <x-auth.caps-lock-alert />
                </div>

                <x-ui.input
    size="lg"
                    name="password_confirmation"
                    type="password"
                    passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                    :label="__('Ulangi kata sandi baru')"
                    required
                    autocomplete="new-password"
                    :placeholder="__('Masukkan ulang kata sandi baru')"
                    x-model="passwordConfirmation"
                    x-on:keydown="handleKey($event)"
                    x-on:keyup="handleKey($event)"
                                        viewable
                />

                <x-auth.password-checklist />

                <x-ui.button
                    type="submit"
                    variant="primary"
                    class="w-full min-h-12 text-base font-semibold"
                    x-bind:disabled="submitting"
                >
                    <span x-show="!submitting">{{ __('Aktifkan akun') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('Mengaktifkan akun…') }}</span>
                </x-ui.button>
            </form>
        </x-auth.card>
    </div>
</x-layouts::auth>
