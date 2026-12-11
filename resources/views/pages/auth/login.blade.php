<x-layouts::auth :title="__('Masuk')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Masuk ke portal SanMal')"
            :description="__('Gunakan alamat email dan kata sandi akun SanMal Anda.')"
            :mobile-context="__('Portal absensi dan administrasi pegawai PT SanMal.')"
        />

        <x-auth-session-status :status="session('status')" />

        <x-auth.card>
            <form
                method="POST"
                action="{{ route('login.store') }}"
                class="auth-login-form flex flex-col gap-5"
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

                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <label for="password" class="text-sm font-medium text-[var(--sanmal-text-secondary)]">
                            {{ __('Kata sandi') }}
                        </label>
                        <flux:link
                            class="text-xs font-medium text-sanmal-link hover:text-sanmal-link-hover focus-visible:rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--sanmal-focus)]"
                            :href="route('password-reset.request.create')"
                            wire:navigate
                        >
                            {{ __('Lupa kata sandi?') }}
                        </flux:link>
                    </div>

                    <x-ui.input
    size="lg"
                        name="password"
                        id="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        :placeholder="__('Masukkan kata sandi')"
                                                x-on:keydown="handleKey($event)"
                        x-on:keyup="handleKey($event)"
                        viewable
                    />

                    <x-auth.caps-lock-alert />
                </div>

                <div class="flex items-center justify-between gap-3">
                    <x-ui.checkbox name="remember" :label="__('Ingat saya')" :checked="old('remember')" />
                </div>

                <x-ui.button
                    variant="primary"
                    type="submit"
                    class="w-full min-h-12 text-base font-semibold"
                    data-test="login-button"
                    x-bind:disabled="submitting"
                >
                    <span x-show="!submitting">{{ __('Masuk') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('Memproses…') }}</span>
                </x-ui.button>
            </form>

            <div class="mt-5 border-t border-sanmal-border pt-4 dark:border-sanmal-border-dark/60" x-data="{ helpOpen: false }">
                <button
                    type="button"
                    x-on:click="helpOpen = !helpOpen"
                    x-bind:aria-expanded="helpOpen.toString()"
                    class="flex min-h-9 w-full items-center justify-between gap-2 rounded-md text-left text-xs font-medium text-[var(--sanmal-text-secondary)] transition-colors hover:text-[var(--sanmal-text-primary)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--sanmal-focus)]"
                >
                    <span class="inline-flex items-center gap-1.5">
                        <flux:icon name="question-mark-circle" class="size-4 text-[var(--sanmal-text-muted)]" aria-hidden="true" />
                        <span>{{ __('Akun belum aktif atau kendala masuk?') }}</span>
                    </span>
                    <flux:icon name="chevron-down" class="size-3.5 text-[var(--sanmal-text-muted)] transition-transform duration-150" x-bind:class="helpOpen ? 'rotate-180' : ''" aria-hidden="true" />
                </button>

                <div x-show="helpOpen" x-cloak class="mt-2.5 space-y-2 rounded-lg bg-sanmal-surface-secondary/55 p-3 text-xs leading-relaxed text-[var(--sanmal-text-secondary)] dark:bg-sanmal-surface-secondary-dark/55">
                    <p>
                        <strong class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Pegawai baru:') }}</strong>
                        {{ __('Buka tautan aktivasi dari email perusahaan atau gunakan kata sandi sementara yang diberikan administrator.') }}
                    </p>
                    <p>
                        <strong class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Lupa kata sandi:') }}</strong>
                        <a href="{{ route('password-reset.request.create') }}" wire:navigate class="font-medium text-sanmal-link underline underline-offset-2 hover:text-sanmal-link-hover">
                            {{ __('Ajukan reset kata sandi') }}
                        </a>
                        {{ __('untuk ditinjau administrator SanMal.') }}
                    </p>
                </div>
            </div>
        </x-auth.card>
    </div>
</x-layouts::auth>
