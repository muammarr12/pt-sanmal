<x-layouts::app :title="__('Permintaan Reset Password')">
    <x-ui.page>
        <x-admin.page-header
            :title="__('Permintaan Reset Password')"
            :description="__('Tinjau permintaan reset password akun dan catat keputusan admin.')"
        >
            <x-ui.button href="{{ route('admin.employees.index') }}" variant="outline" icon="arrow-left">
                {{ __('Manajemen akun') }}
            </x-ui.button>
        </x-admin.page-header>
        <x-admin.flash-message />

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="divide-y divide-sanmal-border/60 dark:divide-sanmal-border-dark/40">
                @forelse ($requests as $resetRequest)
                    <div class="flex flex-col gap-4 p-4 transition-colors hover:bg-sanmal-surface-secondary/40 sm:flex-row sm:items-start sm:justify-between sm:p-5">
                        <div class="min-w-0 flex-1 space-y-3">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <p class="text-base font-semibold text-[var(--sanmal-text-primary)]">{{ $resetRequest->user->name }}</p>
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
                                <x-ui.badge :color="$statusColor">{{ $statusLabel }}</x-ui.badge>
                            </div>
                            <p class="break-all font-mono text-xs text-[var(--sanmal-text-muted)]">{{ $resetRequest->user->email }}</p>
                            <dl class="grid gap-2.5 rounded-xl bg-sanmal-surface-secondary/50 p-3 text-xs text-[var(--sanmal-text-muted)] dark:bg-sanmal-surface-secondary-dark/40 sm:grid-cols-2">
                                <div>
                                    <dt class="font-medium text-[var(--sanmal-text-secondary)]">{{ __('Diajukan') }}</dt>
                                    <dd class="mt-0.5 font-medium font-mono tabular-nums text-[var(--sanmal-text-primary)]">{{ $resetRequest->created_at->format('d M Y H:i') }}</dd>
                                </div>
                                @if ($resetRequest->reviewed_at)
                                    <div>
                                        <dt class="font-medium text-[var(--sanmal-text-secondary)]">{{ __('Ditinjau') }}</dt>
                                        <dd class="mt-0.5 font-medium font-mono tabular-nums text-[var(--sanmal-text-primary)]">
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
                                        <dd class="mt-0.5 font-medium font-mono tabular-nums text-[var(--sanmal-text-primary)]">{{ $resetRequest->expires_at->format('d M Y H:i') }}</dd>
                                    </div>
                                @endif
                            </dl>
                            @if ($resetRequest->review_note)
                                <div class="rounded-xl bg-sanmal-surface-secondary/70 p-3 text-sm dark:bg-sanmal-surface-secondary-dark/60">
                                    <p class="text-xs font-semibold text-[var(--sanmal-text-muted)]">{{ __('Catatan admin') }}</p>
                                    <p class="mt-1 whitespace-pre-line text-sm text-[var(--sanmal-text-secondary)]">{{ $resetRequest->review_note }}</p>
                                </div>
                            @endif
                        </div>

                        @if ($resetRequest->status === 'pending')
                            <div class="grid w-full shrink-0 gap-3 sm:max-w-sm sm:grid-cols-2">
                                <form method="POST" action="{{ route('admin.password-reset-requests.approve', $resetRequest) }}" class="flex flex-col gap-2">
                                    @csrf
                                    <x-ui.textarea name="review_note" :label="__('Catatan (opsional)')" rows="2" />
                                    <x-ui.button type="submit" variant="primary">{{ __('Setujui & kirim tautan') }}</x-ui.button>
                                </form>
                                <form method="POST" action="{{ route('admin.password-reset-requests.reject', $resetRequest) }}" class="flex flex-col gap-2">
                                    @csrf
                                    <x-ui.textarea name="review_note" :label="__('Alasan penolakan')" rows="2" required />
                                    <x-ui.button type="submit" variant="outline">{{ __('Tolak permintaan') }}</x-ui.button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <x-ui.empty-state dashed :message="__('Belum ada permintaan reset password.')" />
                @endforelse
            </div>
        </x-ui.card>

        {{ $requests->links() }}
    </x-ui.page>
</x-layouts::app>