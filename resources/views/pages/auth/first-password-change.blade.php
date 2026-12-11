<x-layouts::auth :title="__('Ganti kata sandi sementara')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Ganti kata sandi sementara')"
            :description="__('Buat kata sandi pribadi sebelum melanjutkan ke portal pegawai.')"
        />

        @if (auth()->check())
            <x-auth.identity-badge
                :name="auth()->user()->name"
                :email="auth()->user()->email"
                :code="auth()->user()->employee?->employee_number"
                :avatar="auth()->user()->profilePhotoUrl()"
            />
        @endif

        <flux:callout variant="warning" icon="lock-closed">
            <flux:callout.heading>{{ __('Perubahan ini wajib dilakukan') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Ganti kata sandi sebelum melanjutkan ke portal pegawai. Verifikasi email dapat dilakukan setelah masuk melalui menu Keamanan Akun.') }}</flux:callout.text>
        </flux:callout>

        <x-auth.card>
            <form
                method="POST"
                action="{{ route('account.password.first-change.store') }}"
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
                    <span x-show="!submitting">{{ __('Simpan kata sandi') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('Menyimpan kata sandi…') }}</span>
                </x-ui.button>
            </form>
        </x-auth.card>

        <form method="POST" action="{{ route('logout') }}" class="text-center">
            @csrf
            <x-ui.button type="submit" variant="ghost" size="sm" data-test="logout-button">
                {{ __('Keluar dari akun ini') }}
            </x-ui.button>
        </form>
    </div>
</x-layouts::auth>
