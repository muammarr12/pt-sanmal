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

        <x-admin.flash-message />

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
                        <x-admin.employee-status-badge :user="$employee->user" long />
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
        @php
            $showActivationPanel = $employee->user->is_active && $employee->user->must_change_password;
            $credential = $employee->user->accountCredential;
            $activation = $employee->user->accountActivation;
            $passwordExpired = $credential?->isExpired() ?? true;
            $fmtDate = fn ($date) => \App\Support\DisplayDateTime::dateTime($date);
        @endphp

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3 lg:items-start">
            <x-ui.card as="section" aria-labelledby="employee-detail-heading" padding="p-5 sm:p-6" class="space-y-5 lg:col-span-2">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-sanmal-border pb-4 dark:border-sanmal-border-dark/60">
                    <div>
                        <flux:heading id="employee-detail-heading" level="2" size="lg">{{ __('Detail Kepegawaian') }}</flux:heading>
                        <flux:text class="mt-0.5 text-sm text-[var(--sanmal-text-muted)]">
                            {{ __('Informasi identitas akun, kontak, dan kepegawaian di sistem SanMal.') }}
                        </flux:text>
                    </div>
                </div>

                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 text-sm min-[440px]:grid-cols-2 sm:grid-cols-3">
                    <x-ui.metadata-item
                        :label="__('Nama lengkap')"
                        label-class="text-xs font-medium text-[var(--sanmal-text-muted)]"
                        value-class="mt-1 font-medium text-[var(--sanmal-text-primary)]"
                    >{{ $employee->user->name }}</x-ui.metadata-item>

                    <x-ui.metadata-item
                        :label="__('Email akun')"
                        label-class="text-xs font-medium text-[var(--sanmal-text-muted)]"
                        value-class="mt-1 break-all font-medium text-[var(--sanmal-text-primary)]"
                    >{{ $employee->user->email }}</x-ui.metadata-item>

                    <x-ui.metadata-item
                        :label="__('Nomor pegawai')"
                        label-class="text-xs font-medium text-[var(--sanmal-text-muted)]"
                        value-class="mt-1 break-all font-medium sanmal-numeric text-[var(--sanmal-text-primary)]"
                    >{{ $employee->employee_number ?: __('—') }}</x-ui.metadata-item>

                    <x-ui.metadata-item
                        :label="__('Nomor telepon')"
                        label-class="text-xs font-medium text-[var(--sanmal-text-muted)]"
                        value-class="mt-1 break-all font-medium sanmal-numeric text-[var(--sanmal-text-primary)]"
                    >{{ $employee->phone ?: __('—') }}</x-ui.metadata-item>

                    <x-ui.metadata-item
                        :label="__('Role')"
                        label-class="text-xs font-medium text-[var(--sanmal-text-muted)]"
                        value-class="mt-1 font-medium text-[var(--sanmal-text-primary)]"
                    >{{ $employee->user->role->label() }}</x-ui.metadata-item>

                    <x-ui.metadata-item
                        :label="__('Jabatan')"
                        label-class="text-xs font-medium text-[var(--sanmal-text-muted)]"
                        value-class="mt-1 break-words font-medium text-[var(--sanmal-text-primary)]"
                    >{{ $employee->positionLabel() ?: __('—') }}</x-ui.metadata-item>

                    <x-ui.metadata-item
                        :label="__('Tanggal bergabung')"
                        label-class="text-xs font-medium text-[var(--sanmal-text-muted)]"
                        value-class="mt-1 font-medium sanmal-numeric text-[var(--sanmal-text-primary)]"
                    >{{ \App\Support\DisplayDateTime::date($employee->joined_at, full: true) ?: __('—') }}</x-ui.metadata-item>

                    <x-ui.metadata-item
                        :label="__('Status kepegawaian')"
                        label-class="text-xs font-medium text-[var(--sanmal-text-muted)]"
                        value-class="mt-1 font-medium text-[var(--sanmal-text-primary)]"
                    >{{ $employee->employment_status?->label() ?: __('—') }}</x-ui.metadata-item>

                    <x-ui.metadata-item
                        :label="__('KTP')"
                        label-class="text-xs font-medium text-[var(--sanmal-text-muted)]"
                        value-class="mt-1 font-medium text-[var(--sanmal-text-primary)]"
                    >
                        @if ($employee->ktp_document_path)
                            <a class="underline underline-offset-4" href="{{ route('profile.document.download', ['employee' => $employee, 'type' => 'ktp']) }}">{{ __('Unduh berkas') }}</a>
                        @else
                            {{ __('Belum diunggah') }}
                        @endif
                    </x-ui.metadata-item>

                    <x-ui.metadata-item
                        :label="__('NPWP')"
                        label-class="text-xs font-medium text-[var(--sanmal-text-muted)]"
                        value-class="mt-1 font-medium text-[var(--sanmal-text-primary)]"
                    >
                        @if ($employee->npwp_document_path)
                            <a class="underline underline-offset-4" href="{{ route('profile.document.download', ['employee' => $employee, 'type' => 'npwp']) }}">{{ __('Unduh berkas') }}</a>
                        @else
                            {{ __('Belum diunggah') }}
                        @endif
                    </x-ui.metadata-item>

                    <x-ui.metadata-item
                        :label="__('Perlu ganti kata sandi')"
                        label-class="text-xs font-medium text-[var(--sanmal-text-muted)]"
                        value-class="mt-1 font-medium text-[var(--sanmal-text-primary)]"
                    >
                        <x-ui.badge :color="$employee->user->must_change_password ? 'amber' : 'green'">
                            {{ $employee->user->must_change_password ? __('Ya') : __('Tidak') }}
                        </x-ui.badge>
                    </x-ui.metadata-item>

                    <x-ui.metadata-item
                        :label="__('Dibuat pada')"
                        label-class="text-xs font-medium text-[var(--sanmal-text-muted)]"
                        value-class="mt-1 text-xs sm:text-sm sanmal-numeric text-[var(--sanmal-text-secondary)]"
                    >{{ \App\Support\DisplayDateTime::dateTime($employee->user->created_at) }}</x-ui.metadata-item>

                    <x-ui.metadata-item
                        :label="__('Diperbarui pada')"
                        label-class="text-xs font-medium text-[var(--sanmal-text-muted)]"
                        value-class="mt-1 text-xs sm:text-sm sanmal-numeric text-[var(--sanmal-text-secondary)]"
                    >{{ \App\Support\DisplayDateTime::dateTime($employee->user->updated_at) }}</x-ui.metadata-item>
                </dl>
            </x-ui.card>

            {{-- Panel Samping: Aktivasi & Keamanan --}}
            <aside class="space-y-4">
                <x-ui.card padding="p-5" class="space-y-4">
                    <div class="border-b border-sanmal-border pb-3 dark:border-sanmal-border-dark/60">
                        <h2 class="text-base font-semibold text-[var(--sanmal-text-primary)]">
                            {{ __('Status Aktivasi & Keamanan') }}
                        </h2>
                        <p class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">
                            {{ __('Status tautan aktivasi awal dan keamanan akses akun.') }}
                        </p>
                    </div>

                    <dl class="space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Aktivasi akun') }}</dt>
                            <dd class="font-medium sanmal-numeric text-[var(--sanmal-text-primary)]">
                                @if (! $employee->user->must_change_password)
                                    {{ __('Selesai') }}
                                @elseif ($activation?->consumed_at)
                                    {{ __('Telah digunakan') }}
                                @elseif ($activation?->isUsable())
                                    {{ __('Aktif sampai :date', ['date' => \App\Support\DisplayDateTime::dateTime($activation->expires_at)]) }}
                                @elseif ($employee->user->is_active)
                                    {{ __('Kedaluwarsa') }}
                                @else
                                    {{ __('Nonaktif') }}
                                @endif
                            </dd>
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Verifikasi email') }}</dt>
                            <dd>
                                <x-ui.badge :color="$employee->user->hasVerifiedEmail() ? 'green' : 'zinc'">
                                    {{ $employee->user->hasVerifiedEmail() ? __('Terverifikasi') : __('Belum terverifikasi') }}
                                </x-ui.badge>
                            </dd>
                        </div>
                    </dl>

                    @if (! $showActivationPanel)
                        <div class="rounded-lg bg-sanmal-surface-secondary/60 p-3 text-xs leading-relaxed text-[var(--sanmal-text-secondary)] dark:bg-sanmal-surface-secondary-dark/60">
                            @if (! $employee->user->is_active)
                                {{ __('Akun ini sedang dinonaktifkan dan tidak dapat mengakses portal SanMal.') }}
                            @else
                                {{ __('Aktivasi awal akun telah selesai dan pegawai menggunakan kata sandi pribadi.') }}
                            @endif
                        </div>

                        <x-ui.button
                            href="{{ route('admin.pegawai.edit', $employee) }}"
                            variant="outline"
                            size="sm"
                            icon="pencil"
                            class="w-full justify-center"
                        >
                            {{ __('Kelola Akun & Hak Akses') }}
                        </x-ui.button>
                    @endif
                </x-ui.card>

                @if ($showActivationPanel)
                    <div
                        x-data="temporaryPasswordCopy({
                            url: @js(route('admin.pegawai.temporary-password', $employee)),
                            csrf: @js(csrf_token()),
                        })"
                        x-bind:aria-busy="copying"
                    >
                    <x-ui.card padding="p-5" class="space-y-4">
                        <div>
                            <h2 id="employee-activation-heading" class="text-sm font-semibold text-[var(--sanmal-text-primary)]">
                                {{ __('Tindakan Aktivasi & Kata Sandi') }}
                            </h2>
                            <p class="mt-1 text-xs leading-relaxed text-[var(--sanmal-text-muted)]">
                                {{ __('Jika email aktivasi belum diterima, kirim ulang tautan atau salin kata sandi sementara melalui saluran yang aman.') }}
                            </p>
                        </div>

                        <div class="space-y-2.5 rounded-lg border border-sanmal-border p-3 dark:border-sanmal-border-dark/60">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-medium text-[var(--sanmal-text-primary)]">{{ __('Tautan aktivasi') }}</span>
                                @if ($activation?->consumed_at)
                                    <x-ui.badge color="green">{{ __('Sudah digunakan') }}</x-ui.badge>
                                @elseif ($activation?->isUsable())
                                    <x-ui.badge color="green">{{ __('Terkirim') }}</x-ui.badge>
                                @else
                                    <x-ui.badge color="red">{{ __('Kedaluwarsa') }}</x-ui.badge>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('admin.pegawai.resend-activation', $employee) }}">
                                @csrf
                                <x-ui.button type="submit" size="sm" variant="outline" class="w-full justify-center">
                                    {{ __('Kirim ulang tautan aktivasi') }}
                                </x-ui.button>
                            </form>
                        </div>

                        @if ($credential)
                            <div class="space-y-3 rounded-lg border border-sanmal-border p-3 dark:border-sanmal-border-dark/60">
                                <div class="flex items-center justify-between gap-2">
                                    <label for="temporary-password-mask" class="text-xs font-medium text-[var(--sanmal-text-primary)]">
                                        {{ __('Kata sandi sementara') }}
                                    </label>
                                    @if ($passwordExpired)
                                        <x-ui.badge color="red">{{ __('Kedaluwarsa') }}</x-ui.badge>
                                    @else
                                        <x-ui.badge color="green">{{ __('Berlaku') }}</x-ui.badge>
                                    @endif
                                </div>

                                <output
                                    id="temporary-password-mask"
                                    class="flex h-10 w-full items-center rounded-lg border border-[var(--sanmal-control-border)] bg-sanmal-surface-primary px-3 font-mono text-sm tracking-widest dark:bg-sanmal-surface-inset-dark {{ $passwordExpired ? 'text-[var(--sanmal-text-muted)] line-through' : 'text-[var(--sanmal-text-primary)]' }}"
                                >••••••••</output>

                                <input
                                    type="text"
                                    x-ref="manualPassword"
                                    x-show="fallbackPassword"
                                    x-cloak
                                    readonly
                                    x-bind:value="fallbackPassword"
                                    aria-label="{{ __('Kata sandi sementara (salin manual)') }}"
                                    class="h-10 w-full rounded-lg border border-[var(--sanmal-control-border)] bg-sanmal-surface-primary px-3 font-mono text-sm dark:bg-sanmal-surface-inset-dark"
                                />

                                <p class="text-xs text-[var(--sanmal-text-muted)]">
                                    @if ($passwordExpired)
                                        {{ __('Sudah kedaluwarsa. Buat kata sandi baru dan kirim tautan aktivasi baru.') }}
                                    @else
                                        {{ __('Berlaku sampai') }}
                                        <time class="sanmal-numeric font-medium" datetime="{{ $credential->temporary_password_expires_at->toIso8601String() }}">{{ $fmtDate($credential->temporary_password_expires_at) }}</time>
                                    @endif
                                </p>

                                <div class="flex flex-col gap-2">
                                    @unless ($passwordExpired)
                                        <x-ui.button
                                            type="button"
                                            size="sm"
                                            variant="primary"
                                            icon="clipboard-document"
                                            class="w-full justify-center"
                                            x-on:click="copyTemporaryPassword()"
                                            x-bind:disabled="copying"
                                        >
                                            <span x-text="copied ? 'Tersalin' : 'Salin kata sandi'">{{ __('Salin kata sandi') }}</span>
                                        </x-ui.button>
                                    @endunless

                                    <x-ui.button
                                        type="button"
                                        size="sm"
                                        :variant="$passwordExpired ? 'primary' : 'outline'"
                                        class="w-full justify-center"
                                        x-on:click="rotateConfirmOpen = true"
                                    >
                                        {{ $passwordExpired ? __('Buat kata sandi baru') : __('Rotasi kata sandi sementara') }}
                                    </x-ui.button>
                                </div>

                                <p
                                    x-cloak
                                    x-show="message"
                                    x-text="message"
                                    class="text-xs text-[var(--sanmal-text-secondary)]"
                                    role="status"
                                    aria-live="polite"
                                ></p>
                            </div>
                        @endif
                    </x-ui.card>
                    </div>
                @endif
            </aside>
        </div>

        @if ($showActivationPanel && $credential)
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
    </x-ui.page>
</x-layouts::app>
