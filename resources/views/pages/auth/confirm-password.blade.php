<x-layouts::auth :title="__('Konfirmasi kata sandi')">
    <div class="flex flex-col gap-8 max-w-md mx-auto">
        <x-auth-header
            :title="__('Konfirmasi identitas')"
            :description="__('Masukkan kata sandi saat ini untuk melanjutkan tindakan yang dilindungi.')"
        />

        <x-auth-session-status :status="session('status')" />

        <div class="bg-sanmal-surface-card border border-sanmal-border rounded-lg p-6 shadow-sm w-full">
            <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-5">
                @csrf

                <x-ui.input
                    name="password"
                    :label="__('Kata sandi')"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('Kata sandi')"
                    class:input="!h-12"
                    viewable
                />

                <x-ui.button variant="primary" type="submit" class="w-full min-h-12 text-base font-semibold" data-test="confirm-password-button">
                    {{ __('Konfirmasi kata sandi') }}
                </x-ui.button>
            </form>
        </div>
    </div>
</x-layouts::auth>
