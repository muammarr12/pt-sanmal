<x-layouts::auth :title="__('Buat kata sandi baru')">
    <div class="flex flex-col gap-8 max-w-md mx-auto">
        <x-auth-header :title="__('Buat kata sandi baru')" :description="__('Permintaan reset telah disetujui. Tetapkan kata sandi baru untuk akun SanMal.')" />

        <div class="bg-sanmal-surface-card border border-sanmal-border rounded-lg p-6 shadow-sm w-full">
            <form method="POST" action="{{ route('password-reset.store', ['token' => $token]) }}" class="flex flex-col gap-5">
                @csrf
                <x-ui.input name="password" type="password" :label="__('Kata sandi baru')" required autocomplete="new-password" class:input="!h-12" viewable />
                <x-ui.input name="password_confirmation" type="password" :label="__('Ulangi kata sandi baru')" required autocomplete="new-password" class:input="!h-12" viewable />
                <x-ui.button type="submit" variant="primary" class="w-full min-h-12 text-base font-semibold">{{ __('Simpan kata sandi') }}</x-ui.button>
            </form>
        </div>
    </div>
</x-layouts::auth>
