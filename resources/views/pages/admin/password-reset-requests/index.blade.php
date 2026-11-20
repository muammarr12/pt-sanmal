<x-layouts::app :title="__('Permintaan Reset Password')">
    <x-ui.page gap="6">
        <x-admin.page-header
            :title="__('Permintaan Reset Password')"
            :description="__('Tinjau permintaan reset password akun dan catat keputusan admin.')"
        >
            <x-ui.button href="{{ route('admin.employees.index') }}" variant="outline" icon="arrow-left">
                {{ __('Manajemen akun') }}
            </x-ui.button>
        </x-admin.page-header>

        <x-admin.flash-message />

        <div class="space-y-3">
            @forelse ($requests as $resetRequest)
                @php
                    $isExpiredApproval = $resetRequest->status === 'approved' && $resetRequest->expires_at?->isPast();
                    $statusLabel = $isExpiredApproval ? __('Tautan kedaluwarsa') : match ($resetRequest->status) {
                        'pending' => __('Menunggu tinjauan'),
                        'approved' => __('Disetujui'),
                        'rejected' => __('Ditolak'),
                        'used' => __('Selesai'),
                        'expired' => __('Kedaluwarsa / dibatalkan'),
                        default => ucfirst($resetRequest->status),
                    };
                    $statusColor = $isExpiredApproval ? 'zinc' : match ($resetRequest->status) {
                        'pending' => 'amber',
                        'approved', 'used' => 'green',
                        'rejected', 'expired' => 'zinc',
                        default => 'zinc',
                    };
                @endphp

                <x-ui.card padding="p-4 sm:p-5" class="transition-all duration-200 hover:-translate-y-0.5">
                    <article class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0 flex-1 space-y-4">
                            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1.5">
                                <h2 class="break-words text-base font-semibold text-[var(--sanmal-text-primary)]">{{ $resetRequest->user->name }}</h2>
                                <x-ui.badge :color="$statusColor">{{ $statusLabel }}</x-ui.badge>
                            </div>

                            <p class="break-all font-mono text-xs text-[var(--sanmal-text-muted)]">{{ $resetRequest->user->email }}</p>

                            <dl class="grid gap-3 rounded-lg bg-sanmal-surface-secondary/50 p-3.5 text-xs dark:bg-sanmal-surface-secondary-dark/40 sm:grid-cols-2 sm:gap-4">
                                <div>
                                    <dt class="font-medium text-[var(--sanmal-text-secondary)]">{{ __('Diajukan') }}</dt>
                                    <dd class="mt-0.5 font-mono font-medium tabular-nums text-[var(--sanmal-text-primary)]">{{ $resetRequest->created_at->format('d M Y H:i') }}</dd>
                                </div>
                                @if ($resetRequest->reviewed_at)
                                    <div>
                                        <dt class="font-medium text-[var(--sanmal-text-secondary)]">{{ __('Ditinjau') }}</dt>
                                        <dd class="mt-0.5 font-mono font-medium tabular-nums text-[var(--sanmal-text-primary)]">
                                            {{ $resetRequest->reviewed_at->format('d M Y H:i') }}
                                            @if ($resetRequest->reviewer)
                                                · {{ $resetRequest->reviewer->name }}
                                            @endif
                                        </dd>
                                    </div>
                                @endif
                                @if ($resetRequest->expires_at && $resetRequest->status === 'approved')
                                    <div>
                                        <dt class="font-medium text-[var(--sanmal-text-secondary)]">{{ __('Tautan berlaku sampai') }}</dt>
                                        <dd class="mt-0.5 font-mono font-medium tabular-nums text-[var(--sanmal-text-primary)]">{{ $resetRequest->expires_at->format('d M Y H:i') }}</dd>
                                    </div>
                                @endif
                            </dl>

                            @if ($resetRequest->review_note)
                                <div class="rounded-lg bg-sanmal-surface-secondary/70 p-3.5 text-sm dark:bg-sanmal-surface-secondary-dark/60">
                                    <p class="text-xs font-semibold text-[var(--sanmal-text-muted)]">{{ __('Catatan admin') }}</p>
                                    <p class="mt-1 whitespace-pre-line leading-relaxed text-[var(--sanmal-text-secondary)]">{{ $resetRequest->review_note }}</p>
                                </div>
                            @endif
                        </div>

                        @if ($resetRequest->status === 'pending')
                            <div class="grid w-full shrink-0 gap-4 sm:grid-cols-2 lg:w-auto lg:max-w-md">
                                <form method="POST" action="{{ route('admin.password-reset-requests.approve', $resetRequest) }}" class="flex flex-col gap-2">
                                    @csrf
                                    <x-ui.textarea name="review_note" :label="__('Catatan (opsional)')" rows="2" />
                                    <x-ui.button type="submit" variant="primary" class="w-full">{{ __('Setujui & kirim tautan') }}</x-ui.button>
                                </form>
                                <form method="POST" action="{{ route('admin.password-reset-requests.reject', $resetRequest) }}" class="flex flex-col gap-2">
                                    @csrf
                                    <x-ui.textarea name="review_note" :label="__('Alasan penolakan')" rows="2" required />
                                    <x-ui.button type="submit" variant="outline" class="w-full">{{ __('Tolak permintaan') }}</x-ui.button>
                                </form>
                            </div>
                        @endif
                    </article>
                </x-ui.card>
            @empty
                <x-ui.card padding="p-5">
                    <x-ui.empty-state :message="__('Belum ada permintaan reset password.')" />
                </x-ui.card>
            @endforelse
        </div>

        {{ $requests->links('pagination::tailwind', ['variant' => 'minimal']) }}
    </x-ui.page>
</x-layouts::app>
