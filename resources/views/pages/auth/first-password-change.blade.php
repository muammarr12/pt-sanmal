<x-layouts::auth :title="__('Ganti Password Awal')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Buat Password Pribadi')"
            :description="__('Ganti password sementara untuk menyelesaikan aktivasi akun. Verifikasi email dilakukan terpisah melalui menu Keamanan Akun setelah Anda masuk.')"
        />

        <form method="POST" action="{{ route('account.password.first-change.store') }}" class="flex flex-col gap-5">
            @csrf

            <x-ui.input name="password" type="password" :label="__('Password baru')" required autocomplete="new-password" class="!h-12" viewable />
            <x-ui.input name="password_confirmation" type="password" :label="__('Konfirmasi password')" required autocomplete="new-password" class="!h-12" viewable />

            <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:justify-end">
                <x-ui.button type="submit" variant="primary" class="w-full min-h-12 text-base font-semibold sm:w-auto">{{ __('Simpan password') }}</x-ui.button>
            </div>
        </form>
    </div>
</x-layouts::auth>
