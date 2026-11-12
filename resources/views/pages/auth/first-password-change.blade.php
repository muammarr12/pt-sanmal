<x-layouts::app :title="__('Ganti Password Awal')">
    <x-ui.page class="!max-w-xl gap-6">
        <x-admin.page-header
            :title="__('Buat Password Pribadi')"
            :description="__('Ganti password sementara untuk menyelesaikan aktivasi akun. Verifikasi email dilakukan terpisah melalui menu Keamanan Akun setelah Anda masuk.')"
        />

        <x-ui.card padding="p-5 sm:p-8" class="space-y-6">
            <div class="space-y-1.5">
                <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Pilih kata sandi Anda') }}</h2>
                <p class="text-sm leading-relaxed text-[var(--sanmal-text-secondary)]">{{ __('Gunakan kata sandi yang kuat dan tidak digunakan pada layanan lain.') }}</p>
            </div>

            <form method="POST" action="{{ route('account.password.first-change.store') }}" class="flex flex-col gap-5">
                @csrf
                <x-ui.input name="password" type="password" :label="__('Password baru')" required autocomplete="new-password" class="!h-12" viewable />
                <x-ui.input name="password_confirmation" type="password" :label="__('Konfirmasi password')" required autocomplete="new-password" class="!h-12" viewable />
                <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:justify-end">
                    <x-ui.button type="submit" variant="primary" class="w-full min-h-12 text-base font-semibold sm:w-auto">{{ __('Simpan password') }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </x-ui.page>
</x-layouts::app>
