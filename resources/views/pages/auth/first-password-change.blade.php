<x-layouts::auth :title="__('Ganti kata sandi sementara')">
    <div class="flex flex-col gap-8 max-w-md mx-auto">
        <x-auth-header
            :title="__('Ganti kata sandi sementara')"
            :description="__('Buat kata sandi pribadi sebelum melanjutkan ke portal pegawai.')"
        />

        <flux:callout variant="warning" icon="lock-closed">
            <flux:callout.heading>{{ __('Perubahan ini wajib dilakukan') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Ganti kata sandi sebelum melanjutkan ke portal pegawai. Verifikasi email dapat dilakukan setelah masuk melalui menu Keamanan Akun.') }}</flux:callout.text>
        </flux:callout>

        <div class="bg-sanmal-surface-card border border-sanmal-border rounded-lg p-6 shadow-sm w-full">
            <form method="POST" action="{{ route('account.password.first-change.store') }}" class="flex flex-col gap-5">
                @csrf

                <x-ui.input name="password" type="password" :label="__('Kata sandi baru')" required autocomplete="new-password" class:input="!h-12" viewable />
                <x-ui.input name="password_confirmation" type="password" :label="__('Ulangi kata sandi baru')" required autocomplete="new-password" class:input="!h-12" viewable />

                <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:justify-end">
                    <x-ui.button type="submit" variant="primary" class="w-full min-h-12 text-base font-semibold sm:w-auto">{{ __('Simpan kata sandi') }}</x-ui.button>
                </div>
            </form>
        </div>
    </div>
</x-layouts::auth>
