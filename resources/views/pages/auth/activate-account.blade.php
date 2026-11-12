<x-layouts::auth :title="__('Aktivasi Akun')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Aktivasi akun pegawai')"
            :description="__('Buat password pribadi untuk menyelesaikan aktivasi akun SanMal.')"
        />

        <flux:callout variant="info" icon="information-circle">
            <flux:callout.heading>{{ __('Satu langkah lagi') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Verifikasi email merupakan proses terpisah dan dapat dilakukan setelah masuk melalui menu Keamanan Akun.') }}</flux:callout.text>
        </flux:callout>

        <form method="POST" action="{{ route('employee-activation.store', ['token' => $token]) }}" class="flex flex-col gap-5">
            @csrf

            <x-ui.input name="password" type="password" :label="__('Password baru')" required autocomplete="new-password" class="!h-12" viewable />
            <x-ui.input name="password_confirmation" type="password" :label="__('Konfirmasi password')" required autocomplete="new-password" class="!h-12" viewable />

            <x-ui.button type="submit" variant="primary" class="w-full min-h-12 text-base font-semibold">{{ __('Aktifkan akun') }}</x-ui.button>
        </form>
    </div>
</x-layouts::auth>
