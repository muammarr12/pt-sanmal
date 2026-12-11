<x-layouts::auth :title="__('Ajukan reset kata sandi')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Ajukan reset kata sandi')"
            :description="__('Kirim permintaan menggunakan email akun aktif. Administrator akan meninjau permintaan sebelum tautan reset dikirim.')"
        />

        <x-auth-session-status :status="session('status')" />

        <x-auth.card class="space-y-5">
            <ol class="grid grid-cols-3 gap-2 rounded-lg border border-sanmal-border bg-sanmal-surface-secondary/45 p-3 text-xs dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-secondary-dark/45">
                <li class="space-y-0.5">
                    <span class="block font-semibold sanmal-numeric text-sanmal-brand-blue dark:text-[var(--color-sanmal-brand-blue-light)]">1. {{ __('Ajukan') }}</span>
                    <span class="block text-[11px] leading-snug text-[var(--sanmal-text-muted)]">{{ __('Isi email akun aktif') }}</span>
                </li>
                <li class="space-y-0.5">
                    <span class="block font-semibold sanmal-numeric text-sanmal-brand-blue dark:text-[var(--color-sanmal-brand-blue-light)]">2. {{ __('Tinjauan') }}</span>
                    <span class="block text-[11px] leading-snug text-[var(--sanmal-text-muted)]">{{ __('Admin memverifikasi') }}</span>
                </li>
                <li class="space-y-0.5">
                    <span class="block font-semibold sanmal-numeric text-sanmal-brand-blue dark:text-[var(--color-sanmal-brand-blue-light)]">3. {{ __('Reset') }}</span>
                    <span class="block text-[11px] leading-snug text-[var(--sanmal-text-muted)]">{{ __('Tautan masuk ke email') }}</span>
                </li>
            </ol>

            <form
                method="POST"
                action="{{ route('password-reset.request.store') }}"
                class="flex flex-col gap-5"
                x-data="authForm()"
                x-on:submit="handleSubmit()"
            >
                @csrf

                <x-auth.error-summary />

                <x-ui.input
    size="lg"
                    name="email"
                    type="email"
                    :label="__('Alamat email akun')"
                    :value="old('email')"
                    required
                    autofocus
                    autocomplete="email"
                    placeholder="{{ __('nama@sanmal.co.id') }}"
                                    />

                <x-ui.button
                    type="submit"
                    variant="primary"
                    class="w-full min-h-12 text-base font-semibold"
                    x-bind:disabled="submitting"
                >
                    <span x-show="!submitting">{{ __('Kirim permintaan reset') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('Mengirim permintaan…') }}</span>
                </x-ui.button>
            </form>
        </x-auth.card>

        <div class="text-center text-sm">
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
