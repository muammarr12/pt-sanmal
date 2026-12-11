<x-layouts::auth :title="__('Lupa kata sandi')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Kirim tautan reset')"
            :description="__('Masukkan email akun. Jika cocok, kami akan mengirim tautan untuk membuat kata sandi baru.')"
        />

        <x-auth-session-status :status="session('status')" />

        <x-auth.card>
            <form
                method="POST"
                action="{{ route('password.email') }}"
                class="flex flex-col gap-5"
                x-data="authForm()"
                x-on:submit="handleSubmit()"
            >
                @csrf

                <x-auth.error-summary />

                <x-ui.input
    size="lg"
                    name="email"
                    :label="__('Alamat email')"
                    :value="old('email')"
                    type="email"
                    required
                    autofocus
                    autocomplete="email"
                    placeholder="{{ __('nama@sanmal.co.id') }}"
                                    />

                <x-ui.button
                    variant="primary"
                    type="submit"
                    class="w-full min-h-12 text-base font-semibold"
                    data-test="email-password-reset-link-button"
                    x-bind:disabled="submitting"
                >
                    <span x-show="!submitting">{{ __('Kirim tautan reset') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('Mengirim tautan…') }}</span>
                </x-ui.button>
            </form>
        </x-auth.card>

        <div class="text-center text-sm text-[var(--sanmal-text-muted)]">
            <flux:link
                class="inline-flex min-h-11 items-center gap-1.5 font-medium text-sanmal-link hover:text-sanmal-link-hover focus-visible:rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--sanmal-focus)]"
                :href="route('login')"
                wire:navigate
            >
                <flux:icon name="arrow-left" class="size-4" aria-hidden="true" />
                <span>{{ __('Kembali ke halaman masuk') }}</span>
            </flux:link>
        </div>
    </div>
</x-layouts::auth>
