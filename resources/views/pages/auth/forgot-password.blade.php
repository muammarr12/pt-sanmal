<x-layouts::auth :title="__('Lupa kata sandi')">
    <div class="flex flex-col gap-8">
        <x-auth-header :title="__('Lupa kata sandi')" :description="__('Masukkan alamat email Anda untuk menerima tautan atur ulang kata sandi')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-5">
            @csrf

            <!-- Email Address -->
            <x-ui.input
                name="email"
                :label="__('Alamat email')"
                type="email"
                required
                autofocus
                placeholder="nama@sanmal.co.id"
            />

            <x-ui.button variant="primary" type="submit" class="w-full min-h-12 text-base font-semibold" data-test="email-password-reset-link-button">
                {{ __('Kirim tautan reset kata sandi') }}
            </x-ui.button>
        </form>

        <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-sanmal-text-muted">
            <span>{{ __('Atau, kembali ke') }}</span>
            <flux:link :href="route('login')" wire:navigate>{{ __('halaman masuk') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>
