<x-layouts::app :title="$employee->user->name">
    <x-ui.page
        gap="5"
        class="pb-[env(safe-area-inset-bottom,0px)] lg:pb-0"
        x-data="{ rotateConfirmOpen: false }"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <x-ui.button size="sm" variant="ghost" icon="arrow-left" href="{{ route('admin.pegawai.index') }}">
                {{ __('Kembali ke Daftar Akun') }}
            </x-ui.button>
        </div>

        <x-admin.shared.flash-message />

        {{-- Header Identitas Pegawai --}}
        <x-ui.card as="header" padding="p-5 sm:p-6">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="grid min-w-0 flex-1 grid-cols-[auto_minmax(0,1fr)] items-center gap-x-4 gap-y-3 sm:gap-y-2">
                    <x-ui.avatar
                        :name="$employee->user->name"
                        :initials="$employee->user->initials()"
                        :src="$employee->user->profilePhotoUrl()"
                        size="lg"
                        class="shrink-0 ring-2 ring-sanmal-border dark:ring-sanmal-border-dark sm:row-span-2 sm:self-center"
                    />

                    <div class="flex min-w-0 flex-wrap items-center gap-2">
                        <x-ui.badge size="sm" color="neutral" class="sanmal-numeric">
                            {{ $employee->employee_number ?: __('Belum ada nomor pegawai') }}
                        </x-ui.badge>
                        <x-ui.badge size="sm" :color="$employee->user->isAdmin() ? 'info' : 'neutral'">
                            {{ $employee->user->role->label() }}
                        </x-ui.badge>
                        <x-admin.pegawai.status-badge :user="$employee->user" long />
                    </div>

                    <div class="col-span-2 min-w-0 sm:col-span-1 sm:col-start-2">
                        <flux:heading level="1" size="2xl" class="break-words text-[var(--sanmal-text-primary)]">
                            {{ $employee->user->name }}
                        </flux:heading>

                        <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-[var(--sanmal-text-secondary)]">
                            <span class="break-all">{{ $employee->user->email }}</span>
                            @if ($employee->positionLabel())
                                <span aria-hidden="true" class="text-[var(--sanmal-text-muted)]">·</span>
                                <span>{{ $employee->positionLabel() }}</span>
                            @endif
                            @if ($employee->phone)
                                <span aria-hidden="true" class="text-[var(--sanmal-text-muted)]">·</span>
                                <span class="sanmal-numeric">{{ $employee->phone }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex w-full shrink-0 flex-wrap items-center gap-2 sm:w-auto sm:justify-end">
                    <x-ui.button
                        href="{{ route('admin.pegawai.edit', $employee) }}"
                        variant="primary"
                        size="base"
                        icon="pencil"
                        class="w-full justify-center sm:w-auto"
                    >
                        {{ __('Edit Akun') }}
                    </x-ui.button>
                </div>
            </div>
        </x-ui.card>

        {{-- Ringkasan Status & Aktivitas --}}
        <section aria-labelledby="employee-summary-heading" class="space-y-3">
            <flux:heading id="employee-summary-heading" level="2" size="lg">{{ __('Ringkasan Akun') }}</flux:heading>

            <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4 sm:gap-3">
                <x-ui.card padding="p-3 sm:p-4">
                    <p class="flex min-h-8 items-center text-sm font-medium leading-5 text-sanmal-text-muted">{{ __('Status Akun') }}</p>
                    <div class="mt-1.5 flex min-h-8 items-center">
                        <x-ui.badge :color="$employee->user->is_active ? 'green' : 'neutral'">
                            {{ $employee->user->is_active ? __('Aktif') : __('Nonaktif') }}
                        </x-ui.badge>
                    </div>
                </x-ui.card>

                <x-ui.card padding="p-3 sm:p-4">
                    <p class="flex min-h-8 items-center text-sm font-medium leading-5 text-sanmal-text-muted">{{ __('Verifikasi Email') }}</p>
                    <div class="mt-1.5 flex min-h-8 items-center">
                        <x-ui.badge :color="$employee->user->hasVerifiedEmail() ? 'green' : 'zinc'">
                            {{ $employee->user->hasVerifiedEmail() ? __('Terverifikasi') : __('Belum terverifikasi') }}
                        </x-ui.badge>
                    </div>
                </x-ui.card>

                <x-ui.metric
                    :label="__('Catatan Absensi')"
                    :value="number_format($employee->attendance_records_count ?? 0)"
                    icon="clock"
                    tone="brand"
                />

                <x-ui.metric
                    :label="__('Pengajuan')"
                    :value="number_format(($employee->leave_requests_count ?? 0) + ($employee->overtime_requests_count ?? 0))"
                    icon="document-text"
                    tone="info"
                />
            </div>
        </section>

        {{-- Detail Kepegawaian & Kredensial Aktivasi --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3 lg:items-start">
            <x-admin.pegawai.detail-card :employee="$employee" />

            <x-admin.pegawai.activation-panel :employee="$employee" variant="sidebar" />
        </div>

        <x-admin.pegawai.rotate-password-modal :employee="$employee" />
    </x-ui.page>
</x-layouts::app>
