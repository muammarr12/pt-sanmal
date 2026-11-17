<x-layouts::app :title="$employee->user->name">
    <x-ui.page>
        <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <x-ui.button size="sm" variant="ghost" icon="arrow-left" href="{{ route('admin.employees.index') }}">
                    {{ __('Kembali ke Daftar Akun') }}
                </x-ui.button>
                <x-ui.avatar :name="$employee->user->name" class="mt-2 shrink-0" />
                <div>
                    <p class="mt-1 sanmal-numeric text-xs font-medium tracking-wide text-sanmal-text-muted">{{ $employee->employee_number ?: __('Belum ada nomor pegawai') }}</p>
                    <flux:heading level="1" size="2xl" class="mt-1 text-sanmal-text-primary">{{ $employee->user->name }}</flux:heading>
                    <flux:text class="mt-2 max-w-3xl text-sm leading-relaxed text-sanmal-text-secondary">{{ $employee->user->email }} <span aria-hidden="true">·</span> {{ $employee->user->role->label() }}</flux:text>
                </div>
            </div>
            <div class="flex w-full flex-wrap gap-2 sm:w-auto">
                <x-admin.employee-status-badge :user="$employee->user" long />
                <x-ui.button href="{{ route('admin.employees.edit', $employee) }}" variant="outline" icon="pencil">
                    {{ __('Edit Akun') }}
                </x-ui.button>
                @if (auth()->user()?->isSuperadmin() && $employee->user->is_active && $employee->user->must_change_password && $employee->user->accountCredential)
                    <x-ui.button type="button" size="sm" variant="outline" icon="key" x-on:click="revealTemporaryPassword()">
                        {{ __('Tampilkan Password Sementara') }}
                    </x-ui.button>
                @endif
            </div>
        </header>

        <x-admin.flash-message />

        <section aria-labelledby="employee-summary-heading" class="space-y-2">
            <flux:heading id="employee-summary-heading" level="2" size="lg">{{ __('Ringkasan Akun') }}</flux:heading>
            <dl class="grid grid-cols-2 gap-x-4 gap-y-3 sm:grid-cols-4">
                <div class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 dark:bg-sanmal-surface-elevated-dark">
                    <dt class="text-sm text-sanmal-text-muted">{{ __('Status Akun') }}</dt>
                    <dd class="mt-1 flex items-center gap-1.5">
                        <x-ui.badge :color="$employee->user->is_active ? 'green' : 'neutral'">
                            {{ $employee->user->is_active ? __('Aktif') : __('Nonaktif') }}
                        </x-ui.badge>
                    </dd>
                </div>
                <div class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 dark:bg-sanmal-surface-elevated-dark">
                    <dt class="text-sm text-sanmal-text-muted">{{ __('Role') }}</dt>
                    <dd class="mt-1 text-sm font-semibold sanmal-numeric text-[var(--sanmal-text-primary)]">{{ $employee->user->role->label() }}</dd>
                </div>
                <div class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 dark:bg-sanmal-surface-elevated-dark">
                    <dt class="text-sm text-sanmal-text-muted">{{ __('Verifikasi Email') }}</dt>
                    <dd class="mt-1 flex items-center gap-1.5">
                        <x-ui.badge :color="$employee->user->hasVerifiedEmail() ? 'green' : 'zinc'">
                            {{ $employee->user->hasVerifiedEmail() ? __('Terverifikasi') : __('Belum terverifikasi') }}
                        </x-ui.badge>
                    </dd>
                </div>
                <div class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 dark:bg-sanmal-surface-elevated-dark">
                    <dt class="text-sm text-sanmal-text-muted">{{ __('Aktif sampai') }}</dt>
                    <dd class="mt-1 text-sm font-semibold sanmal-numeric text-[var(--sanmal-text-primary)]">
                        @if ($employee->user->accountActivation?->isUsable())
                            {{ $employee->user->accountActivation->expires_at->format('d M Y H:i') }}
                        @elseif ($employee->user->accountActivation?->consumed_at)
                            {{ __('Telah digunakan') }}
                        @else
                            {{ __('—') }}
                        @endif
                    </dd>
                </div>
            </dl>
        </section>

        <section aria-labelledby="employee-detail-heading" class="space-y-4">
            <flux:heading id="employee-detail-heading" level="2" size="lg">{{ __('Detail Kepegawaian') }}</flux:heading>
            <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm sm:grid-cols-3">
                <x-ui.metadata-item
                    :label="__('Nama lengkap')"
                    label-class="text-sm text-[var(--sanmal-text-muted)]"
                    value-class="mt-1.5 font-medium text-[var(--sanmal-text-primary)]"
                >{{ $employee->user->name }}</x-ui.metadata-item>

                <x-ui.metadata-item
                    :label="__('Email akun')"
                    label-class="text-sm text-[var(--sanmal-text-muted)]"
                    value-class="mt-1.5 break-all font-medium text-[var(--sanmal-text-primary)]"
                >{{ $employee->user->email }}</x-ui.metadata-item>

                <x-ui.metadata-item
                    :label="__('Nomor pegawai')"
                    label-class="text-sm text-[var(--sanmal-text-muted)]"
                    value-class="mt-1.5 break-all font-medium sanmal-numeric text-[var(--sanmal-text-primary)]"
                >{{ $employee->employee_number ?: __('—') }}</x-ui.metadata-item>

                <x-ui.metadata-item
                    :label="__('Nomor telepon')"
                    label-class="text-sm text-[var(--sanmal-text-muted)]"
                    value-class="mt-1.5 break-all font-medium sanmal-numeric text-[var(--sanmal-text-primary)]"
                >{{ $employee->phone ?: __('—') }}</x-ui.metadata-item>

                <x-ui.metadata-item
                    :label="__('Jabatan')"
                    label-class="text-sm text-[var(--sanmal-text-muted)]"
                    value-class="mt-1.5 break-all font-medium text-[var(--sanmal-text-primary)]"
                >{{ $employee->positionLabel() ?: __('—') }}</x-ui.metadata-item>

                <x-ui.metadata-item
                    :label="__('Tanggal bergabung')"
                    label-class="text-sm text-[var(--sanmal-text-muted)]"
                    value-class="mt-1.5 sanmal-numeric text-[var(--sanmal-text-primary)]"
                >{{ $employee->joined_at?->format('d M Y') ?: __('—') }}</x-ui.metadata-item>

                <x-ui.metadata-item
                    :label="__('Perlu ganti password')"
                    label-class="text-sm text-[var(--sanmal-text-muted)]"
                    value-class="mt-1.5 font-medium text-[var(--sanmal-text-primary)]"
                >
                    <x-ui.badge :color="$employee->user->must_change_password ? 'amber' : 'green'">
                        {{ $employee->user->must_change_password ? __('Ya') : __('Tidak') }}
                    </x-ui.badge>
                </x-ui.metadata-item>

                <x-ui.metadata-item
                    :label="__('Dibuat pada')"
                    label-class="text-sm text-[var(--sanmal-text-muted)]"
                    value-class="mt-1.5 sanmal-numeric text-[var(--sanmal-text-primary)] text-xs sm:text-sm"
                >{{ $employee->user->created_at?->format('d M Y H:i') }}</x-ui.metadata-item>

                <x-ui.metadata-item
                    :label="__('Diperbarui pada')"
                    label-class="text-sm text-[var(--sanmal-text-muted)]"
                    value-class="mt-1.5 sanmal-numeric text-[var(--sanmal-text-primary)] text-xs sm:text-sm"
                >{{ $employee->user->updated_at?->format('d M Y H:i') }}</x-ui.metadata-item>
            </dl>
        </section>

        @if ($employee->user->is_active && $employee->user->must_change_password && $employee->user->accountCredential)
            <section aria-labelledby="employee-activation-heading" class="space-y-4">
                <flux:heading level="2" size="lg">{{ __('Tindakan Aktivasi & Password') }}</flux:heading>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <form
                        method="POST"
                        action="{{ route('admin.employees.resend-activation', $employee) }}"
                    >
                        @csrf
                        <x-ui.button type="submit" size="sm" variant="outline" class="w-full">
                            {{ __('Kirim ulang tautan aktivasi') }}
                        </x-ui.button>
                    </form>

                    <x-ui.button
                        type="button"
                        size="sm"
                        variant="outline"
                        icon="key"
                        class="w-full"
                        x-on:click="revealTemporaryPassword()"
                    >
                        {{ __('Tampilkan password sementara') }}
                    </x-ui.button>

                    @if ($employee->user->accountCredential)
                        <form method="POST" action="{{ route('admin.employees.rotate-temporary-password', $employee) }}">
                            @csrf
                            <x-ui.button type="submit" size="sm" variant="outline" class="w-full">
                                {{ __('Rotasi password sementara') }}
                            </x-ui.button>
                        </form>
                    @endif
                </div>

                <x-ui.modal
                    id="reveal-temporary-password-dialog"
                    :title="__('Password Sementara')"
                    model="revealPasswordOpen"
                    max-width="max-w-md"
                    describedby="reveal-temporary-password-description"
                >
                    <p id="reveal-temporary-password-description" class="text-sm text-[var(--sanmal-text-secondary)]">
                        {{ __('Gunakan jika pegawai belum menerima email aktivasi. Salin melalui saluran aman.') }}
                    </p>

                    <div class="mt-4 space-y-3">
                        <label for="reveal-temporary-password-input" class="text-sm font-medium text-[var(--sanmal-text-primary)]">{{ __('Password sementara') }}</label>
                        <div class="relative min-w-0 flex-1">
                            <input
                                id="reveal-temporary-password-input"
                                type="password"
                                readonly
                                autocomplete="off"
                                spellcheck="false"
                                class="h-10 w-full min-w-0 rounded-lg border border-[var(--sanmal-control-border)] bg-sanmal-surface-primary py-2 pl-3 pr-12 font-mono text-sm tabular-nums text-[var(--sanmal-text-primary)] transition-shadow duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:bg-sanmal-surface-inset-dark"
                            />
                            <button
                                type="button"
                                class="absolute inset-y-0 right-0 inline-flex min-h-10 min-w-11 items-center justify-center rounded-r-lg text-[var(--sanmal-text-secondary)] transition-colors hover:bg-sanmal-surface-inset hover:text-[var(--sanmal-text-primary)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--sanmal-focus)]"
                                x-on:click="passwordVisible = !passwordVisible"
                                x-bind:aria-label="passwordVisible ? 'Sembunyikan password' : 'Tampilkan password'"
                            >
                                <flux:icon name="eye" x-show="!passwordVisible" variant="micro" />
                                <flux:icon name="eye-slash" x-cloak x-show="passwordVisible" variant="micro" />
                            </button>
                        </div>

                        <x-ui.button
                            type="button"
                            size="sm"
                            variant="outline"
                            icon="clipboard-document"
                            class="w-full"
                            x-on:click="copyManualPassword()"
                            x-bind:disabled="!manualPassword"
                        >
                            {{ __('Salin password') }}
                        </x-ui.button>
                    </div>

                    <x-slot:actions>
                        <x-ui.button type="button" size="sm" variant="outline" class="w-full sm:w-auto" x-on:click="revealPasswordOpen = false">
                            {{ __('Tutup') }}
                        </x-ui.button>
                    </x-slot:actions>
                </x-ui.modal>
            </section>
        @endif

        <script>
            let revealPasswordOpen = false;
            let passwordVisible = false;
            let manualPassword = '';
            let copying = false;

            function revealTemporaryPassword() {
                revealPasswordOpen = true;
                fetch('{{ route('admin.employees.temporary-password', $employee) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                })
                    .then(response => response.json())
                    .then(data => {
                        manualPassword = data.password || '';
                        const input = document.getElementById('reveal-temporary-password-input');
                        if (input) input.value = manualPassword;
                    })
                    .catch(() => {
                        manualPassword = '';
                    });
            }

            function copyManualPassword() {
                if (!manualPassword) return;
                copying = true;
                navigator.clipboard.writeText(manualPassword).then(() => {
                    copying = false;
                });
            }
        </script>
    </x-ui.page>
</x-layouts::app>
