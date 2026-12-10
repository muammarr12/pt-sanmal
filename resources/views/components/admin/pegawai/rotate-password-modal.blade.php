@props([
    'employee',
])

@if ($employee->user->is_active && $employee->user->must_change_password && $employee->user->accountCredential)
    <x-ui.modal
        id="rotate-temporary-password-dialog"
        :title="__('Konfirmasi rotasi kata sandi')"
        model="rotateConfirmOpen"
        max-width="max-w-lg"
        describedby="rotate-temporary-password-description"
    >
        <div class="space-y-3">
            <p id="rotate-temporary-password-description" class="text-sm text-[var(--sanmal-text-secondary)]">
                {{ __('Kata sandi sementara yang lama akan langsung tidak berlaku. Kata sandi baru akan dibuat dan tautan aktivasi baru dikirim ke email pegawai.') }}
            </p>
            <p class="text-sm font-medium text-[var(--sanmal-text-primary)]">
                {{ __('Pastikan Anda siap menyampaikan kata sandi baru melalui saluran yang aman jika email tidak diterima.') }}
            </p>
        </div>

        <x-slot:actions>
            <x-ui.button type="button" size="sm" variant="outline" class="w-full sm:w-auto" x-on:click="rotateConfirmOpen = false">
                {{ __('Batal') }}
            </x-ui.button>
            <form method="POST" action="{{ route('admin.pegawai.rotate-temporary-password', $employee) }}">
                @csrf
                <x-ui.button type="submit" size="sm" variant="primary" class="w-full sm:w-auto">
                    {{ __('Rotasi kata sandi') }}
                </x-ui.button>
            </form>
        </x-slot:actions>
    </x-ui.modal>
@endif
