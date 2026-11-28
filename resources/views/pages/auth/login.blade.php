<x-layouts::auth :title="__('Masuk')">
    <div class="flex flex-col gap-8 max-w-md mx-auto">
        <x-auth-header
            :title="__('Masuk ke portal SanMal')"
            :description="__('Gunakan alamat email dan kata sandi akun SanMal Anda.')"
            :mobile-context="__('Portal absensi dan administrasi pegawai SanMal.')"
        />

        <x-auth-session-status :status="session('status')" />

        <div class="bg-sanmal-surface-card border border-sanmal-border rounded-lg p-6 shadow-sm w-full flex flex-col gap-4">
            <form method="POST" action="{{ route('login.store') }}" class="auth-login-form flex flex-col gap-4">
                @csrf

                <!-- Email Address -->
                <x-ui.input
                    name="email"
                    :label="__('Alamat email')"
                    :value="old('email')"
                    type="email"
                    required
                    autofocus
                    autocomplete="email"
                    placeholder="nama@sanmal.co.id"
                    class:input="!h-12"
                />

                <!-- Password -->
                <div class="space-y-2">
                    <x-ui.input
                        name="password"
                        :label="__('Kata sandi')"
                        type="password"
                        required
                        autocomplete="current-password"
                        :placeholder="__('Kata sandi')"
                        class:input="!h-12"
                        viewable
                    />

                    <div class="flex justify-end">
                        <flux:link class="text-sm text-sanmal-link hover:text-sanmal-link-hover" :href="route('password-reset.request.create')" wire:navigate>
                            {{ __('Lupa kata sandi? Ajukan reset') }}
                        </flux:link>
                    </div>

                    <p class="text-xs leading-relaxed text-sanmal-text-secondary">
                        {{ __('Akun belum aktif atau ada kendala masuk? Hubungi admin SanMal.') }}
                    </p>
                </div>

                <!-- Remember Me -->
                <x-ui.checkbox name="remember" :label="__('Ingat saya')" :checked="old('remember')" />

                <div class="flex items-center justify-end">
                    <x-ui.button variant="primary" type="submit" class="w-full min-h-12 text-base font-semibold" data-test="login-button">
                        {{ __('Masuk') }}
                    </x-ui.button>
                </div>
            </form>
        </div>
    </div>
</x-layouts::auth>
