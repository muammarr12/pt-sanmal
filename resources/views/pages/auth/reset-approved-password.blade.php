<x-layouts::auth :title="__('Buat kata sandi baru')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Buat kata sandi baru')"
            :description="__('Permintaan reset telah disetujui. Tetapkan kata sandi baru untuk akun SanMal.')"
        />

        @if (filled($maskedEmail ?? null))
            <div class="flex items-center gap-2.5 rounded-xl border border-sanmal-border bg-sanmal-surface-card px-4 py-3 text-xs text-[var(--sanmal-text-secondary)] dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark">
                <flux:icon name="envelope" class="size-4 shrink-0 text-[var(--sanmal-text-muted)]" aria-hidden="true" />
                <span>
                    {{ __('Akun:') }}
                    <strong class="font-semibold text-[var(--sanmal-text-primary)]">{{ $maskedEmail }}</strong>
                </span>
            </div>
        @endif

        <x-auth.card>
            <form
                method="POST"
                action="{{ route('password-reset.store', ['token' => $token]) }}"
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
    </div>
</x-layouts::auth>
