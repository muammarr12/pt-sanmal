<x-layouts::auth :title="__('Masuk')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Masuk ke akun Anda')" :description="__('Masukkan alamat email dan kata sandi Anda untuk melanjutkan')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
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
                class="!h-12"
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
                    class="!h-12"
                    viewable
                />

                <div class="flex justify-end">
                    <flux:link class="text-sm" :href="route('password-reset.request.create')" wire:navigate>
                        {{ __('Ajukan reset password') }}
                    </flux:link>
                </div>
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
</x-layouts::auth>
