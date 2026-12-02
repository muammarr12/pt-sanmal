<x-layouts::auth :title="__('Konfirmasi kata sandi')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Konfirmasi identitas')"
            :description="__('Masukkan kata sandi saat ini untuk melanjutkan tindakan keamanan yang dilindungi.')"
        />

        @if (auth()->check())
            <x-auth.identity-badge
                :name="auth()->user()->name"
                :email="auth()->user()->email"
                :code="auth()->user()->employee?->employee_number"
                :avatar="auth()->user()->profilePhotoUrl()"
            />
        @endif

        <x-auth-session-status :status="session('status')" />

        <x-auth.card>
            <form
                method="POST"
                action="{{ route('password.confirm.store') }}"
                class="flex flex-col gap-5"
                x-data="authForm()"
                x-on:submit="handleSubmit()"
            >
                @csrf

                <x-auth.error-summary />

                <div class="space-y-2">
                    <x-ui.input
                        name="password"
                        :label="__('Kata sandi')"
                        type="password"
                        required
                        autofocus
                        autocomplete="current-password"
                        :placeholder="__('Masukkan kata sandi saat ini')"
                        x-on:keydown="handleKey($event)"
                        x-on:keyup="handleKey($event)"
                        class:input="!h-12"
                        viewable
                    />
                    <x-auth.caps-lock-alert />
                </div>

                <x-ui.button
                    variant="primary"
                    type="submit"
                    class="w-full min-h-12 text-base font-semibold"
                    data-test="confirm-password-button"
                    x-bind:disabled="submitting"
                >
                    <span x-show="!submitting">{{ __('Konfirmasi kata sandi') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('Memverifikasi…') }}</span>
                </x-ui.button>
            </form>
        </x-auth.card>

        <div class="text-center text-sm">
            <flux:link
                class="inline-flex min-h-11 items-center gap-1.5 font-medium text-sanmal-link hover:text-sanmal-link-hover focus-visible:rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--sanmal-focus)]"
                :href="route('dashboard')"
                wire:navigate
            >
                <flux:icon name="arrow-left" class="size-4" aria-hidden="true" />
                <span>{{ __('Kembali ke dashboard') }}</span>
            </flux:link>
        </div>
    </div>
</x-layouts::auth>
