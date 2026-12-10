<x-layouts::app :title="__('Detail Permintaan Reset Kata Sandi')">
    <x-ui.page gap="6">
        <x-ui.page-header
            :title="__('Detail Permintaan Reset Kata Sandi')"
            :description="$passwordResetRequest->user?->name ?? 'User #' . $passwordResetRequest->user_id"
        >
            <x-ui.status-badge :status="$passwordResetRequest->status" />

            <x-ui.button
                href="{{ route('admin.pengajuan', ['tab' => 'reset-password']) }}"
                variant="outline"
                icon="arrow-left"
            >
                {{ __('Kembali') }}
            </x-ui.button>
        </x-ui.page-header>

        <x-admin.shared.flash-message />

        <x-ui.card padding="p-5 sm:p-6" class="space-y-5">
            <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Rincian permintaan') }}</h2>

            <dl class="grid gap-4 sm:grid-cols-2 sm:gap-5">
                <x-ui.metadata-item
                    :label="__('User')"
                    value-class="mt-1 font-medium text-[var(--sanmal-text-primary)]"
                >
                    {{ $passwordResetRequest->user?->name ?? 'User #' . $passwordResetRequest->user_id }}
                </x-ui.metadata-item>
                <x-ui.metadata-item
                    :label="__('Email')"
                    value-class="mt-1 text-[var(--sanmal-text-primary)]"
                >
                    {{ $passwordResetRequest->user?->email ?? '—' }}
                </x-ui.metadata-item>
                <x-ui.metadata-item
                    :label="__('Status')"
                    value-class="mt-1 font-medium text-[var(--sanmal-text-primary)]"
                >
                    {{ $passwordResetRequest->status?->label() ?? $passwordResetRequest->status ?? '—' }}
                </x-ui.metadata-item>
                <x-ui.metadata-item
                    :label="__('Diajukan pada')"
                    value-class="mt-1 sanmal-numeric text-xs text-[var(--sanmal-text-muted)]"
                >
                    {{ \App\Support\DisplayDateTime::numeric($passwordResetRequest->created_at) }}
                </x-ui.metadata-item>

                @if ($passwordResetRequest->reviewed_at)
                    <x-ui.metadata-item
                        :label="__('Diproses pada')"
                        value-class="mt-1 sanmal-numeric text-xs text-[var(--sanmal-text-muted)]"
                    >
                        {{ \App\Support\DisplayDateTime::numeric($passwordResetRequest->reviewed_at) }}
                    </x-ui.metadata-item>
                @endif

                @if ($passwordResetRequest->reviewer)
                    <x-ui.metadata-item
                        :label="__('Diproses oleh')"
                        value-class="mt-1 text-[var(--sanmal-text-primary)]"
                    >
                        {{ $passwordResetRequest->reviewer->name ?? 'Admin' }}
                    </x-ui.metadata-item>
                @endif

                @if (filled($passwordResetRequest->review_note))
                    <x-ui.metadata-item
                        :label="__('Catatan peninjau')"
                        value-class="mt-1 text-sm italic text-[var(--sanmal-text-secondary)]"
                        class="sm:col-span-2"
                    >
                        {{ $passwordResetRequest->review_note }}
                    </x-ui.metadata-item>
                @endif
            </dl>
        </x-ui.card>
    </x-ui.page>
</x-layouts::app>
