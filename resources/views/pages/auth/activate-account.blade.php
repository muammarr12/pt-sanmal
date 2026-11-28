<x-layouts::auth :title="__('Aktivasi akun')">
    <div class="flex flex-col gap-8 max-w-md mx-auto">
        <x-auth-header
            :title="__('Aktivasi akun pegawai')"
            :description="__('Buat kata sandi untuk mulai menggunakan portal pegawai SanMal.')"
        />

        <flux:callout variant="info" icon="information-circle">
            <flux:callout.heading>{{ __('Verifikasi email dilakukan setelah masuk') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Setelah akun aktif, buka menu Keamanan Akun untuk memverifikasi alamat email.') }}</flux:callout.text>
        </flux:callout>

        <div class="bg-sanmal-surface-card border border-sanmal-border rounded-lg p-6 shadow-sm w-full">
            <form method="POST" action="{{ route('employee-activation.store', ['token' => $token]) }}" class="flex flex-col gap-5">
                @csrf

                <x-ui.input name="password" type="password" :label="__('Kata sandi baru')" required autocomplete="new-password" class:input="!h-12" viewable />
                <x-ui.input name="password_confirmation" type="password" :label="__('Ulangi kata sandi baru')" required autocomplete="new-password" class:input="!h-12" viewable />

                <x-ui.button type="submit" variant="primary" class="w-full min-h-12 text-base font-semibold">{{ __('Aktifkan akun') }}</x-ui.button>
            </form>
        </div>
    </div>
</x-layouts::auth>
