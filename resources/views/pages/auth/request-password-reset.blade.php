<x-layouts::auth :title="__('Ajukan reset kata sandi')">
    <div class="flex flex-col gap-8">
        <x-auth-header :title="__('Ajukan reset kata sandi')" :description="__('Kirim permintaan menggunakan email akun aktif. Administrator akan meninjau permintaan sebelum tautan reset dikirim.')" />
        <x-auth-session-status :status="session('status')" />
        <form method="POST" action="{{ route('password-reset.request.store') }}" class="flex flex-col gap-5">
            @csrf
            <x-ui.input name="email" type="email" :label="__('Alamat email akun')" :value="old('email')" required autocomplete="email" class:input="!h-12" />
            <x-ui.button type="submit" variant="primary" class="w-full min-h-12 text-base font-semibold">{{ __('Kirim permintaan reset') }}</x-ui.button>
        </form>
        <div class="text-center">
            <flux:link :href="route('login')" wire:navigate>{{ __('Kembali ke halaman masuk') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>
