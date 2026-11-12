<x-layouts::auth :title="__('Verifikasi email')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Verifikasi email Anda')"
            :description="__('Kirim tautan verifikasi ke alamat email Anda, lalu buka tautan tersebut untuk melanjutkan.')"
        />

        <x-auth-session-status class="text-center" :status="session('status')" />

        @if (session('status') == 'verification-link-sent')
            <flux:callout variant="success" icon="check-circle">
                <flux:callout.heading>{{ __('Tautan verifikasi terkirim') }}</flux:callout.heading>
                <flux:callout.text>{{ __('Tautan verifikasi baru telah dikirim ke alamat email Anda.') }}</flux:callout.text>
            </flux:callout>
        @else
            <flux:callout variant="info" icon="envelope">
                <flux:callout.heading>{{ __('Belum diverifikasi') }}</flux:callout.heading>
                <flux:callout.text>{{ __('Buka pesan dari SanMal dan ikuti tautan verifikasinya untuk melanjutkan.') }}</flux:callout.text>
            </flux:callout>
        @endif

        <div class="flex flex-col gap-3">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <x-ui.button type="submit" variant="primary" class="w-full min-h-12 text-base font-semibold">
                    {{ __('Kirim ulang email verifikasi') }}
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
</x-layouts::auth>
