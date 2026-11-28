<x-layouts::auth :title="__('Verifikasi email')">
    <div class="flex flex-col gap-8 max-w-md mx-auto">
        <x-auth-header
            :title="__('Verifikasi alamat email')"
            :description="__('Konfirmasi alamat email yang terhubung ke akun pegawai Anda.')"
        />

        @if (session('status') == 'verification-link-sent')
            <flux:callout variant="success" icon="check-circle">
                <flux:callout.heading>{{ __('Tautan verifikasi terkirim') }}</flux:callout.heading>
                <flux:callout.text>{{ __('Periksa kotak masuk email Anda dan buka tautan untuk menyelesaikan verifikasi.') }}</flux:callout.text>
            </flux:callout>
        @else
            <flux:callout variant="info" icon="envelope">
                <flux:callout.heading>{{ __('Email belum diverifikasi') }}</flux:callout.heading>
                <flux:callout.text>{{ __('Kirim tautan verifikasi, lalu buka tautan yang kami kirim ke email Anda.') }}</flux:callout.text>
            </flux:callout>
        @endif

        <div class="bg-sanmal-surface-card border border-sanmal-border rounded-lg p-6 shadow-sm w-full">
            <div class="flex flex-col gap-3">
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <x-ui.button type="submit" variant="primary" class="w-full min-h-12 text-base font-semibold">
                        {{ __('Kirim ulang tautan verifikasi') }}
                    </x-ui.button>
                </form>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-ui.button type="submit" variant="ghost" class="w-full min-h-12" data-test="logout-button">
                        {{ __('Keluar') }}
                    </x-ui.button>
                </form>
            </div>
        </div>
    </div>
</x-layouts::auth>
