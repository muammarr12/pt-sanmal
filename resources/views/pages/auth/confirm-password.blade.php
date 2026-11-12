<x-layouts::auth :title="__('Konfirmasi kata sandi')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Konfirmasi kata sandi')"
            :description="__('Area ini dilindungi. Masukkan kata sandi Anda untuk melanjutkan.')"
        />

        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-5">
            @csrf

            <x-ui.input
                name="password"
                :label="__('Kata sandi')"
                type="password"
                required
                autocomplete="current-password"
                :placeholder="__('Kata sandi')"
                class="!h-12"
                viewable
            />

            <x-ui.button variant="primary" type="submit" class="w-full min-h-12 text-base font-semibold" data-test="confirm-password-button">
                {{ __('Konfirmasi') }}
            </x-ui.button>
        </form>
    </div>
</x-layouts::auth>
