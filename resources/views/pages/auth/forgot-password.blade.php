<x-layouts::auth :title="__('Lupa kata sandi')">
    <div class="flex flex-col gap-8 max-w-md mx-auto">
        <x-auth-header :title="__('Kirim tautan reset')" :description="__('Masukkan email akun. Jika cocok, kami akan mengirim tautan untuk membuat kata sandi baru.')" />

        <!-- Session Status -->
        <x-auth-session-status :status="session('status')" />

        <div class="bg-sanmal-surface-card border border-sanmal-border rounded-lg p-6 shadow-sm w-full">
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
                    class:input="!h-12"
                />

                <x-ui.button variant="primary" type="submit" class="w-full min-h-12 text-base font-semibold" data-test="email-password-reset-link-button">
                    {{ __('Kirim tautan reset') }}
                </x-ui.button>
            </form>
        </div>

        <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-sanmal-text-muted">
            <span>{{ __('Kembali ke') }}</span>
            <flux:link :href="route('login')" wire:navigate>{{ __('halaman masuk') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>
