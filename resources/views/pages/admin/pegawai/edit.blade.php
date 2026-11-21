<x-layouts::app :title="__('Ubah Akun')">
    <x-ui.page max-width="2xl">
        <x-admin.page-header
            :title="__('Pengelolaan Akun')"
            :description="$employee->user->email"
        >
            <x-ui.button href="{{ route('admin.pegawai.index') }}" variant="outline" icon="arrow-left">
                {{ __('Daftar akun') }}
            </x-ui.button>
        </x-admin.page-header>

        <x-admin.flash-message />

        <div x-data="{
            rotateConfirmOpen: false,
            saveConfirmOpen: false,
            accountRole: @js(old('role', $employee->user->role->value)),
            initialRole: @js($employee->user->role->value),
            initialIsActive: @js((bool) $employee->user->is_active),
            accountActive: @js((string) old('is_active', (int) $employee->user->is_active) === '1'),
            position: @js(old('position', $employee->position)),
        }">
            <x-ui.card padding="p-5 sm:p-6" class="overflow-hidden">
                <section aria-labelledby="employee-account-status-heading" class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="employee-account-status-heading" class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Ringkasan akun') }}</h2>
                        <x-admin.employee-status-badge :user="$employee->user" long />
                    </div>

                    <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm sm:grid-cols-3">
                        <x-ui.metadata-item
                            :label="__('Verifikasi email')"
                            label-class="text-sm text-[var(--sanmal-text-muted)]"
                            value-class="mt-1.5 font-medium"
                        >
                            <x-ui.badge :color="$employee->user->hasVerifiedEmail() ? 'green' : 'zinc'">
                                {{ $employee->user->hasVerifiedEmail() ? __('Terverifikasi') : __('Belum terverifikasi') }}
                            </x-ui.badge>
                        </x-ui.metadata-item>

                        <x-ui.metadata-item
                            :label="__('Aktivasi akun')"
                            label-class="text-sm text-[var(--sanmal-text-muted)]"
                            value-class="mt-1.5 font-medium"
                        >
                            @if (! $employee->user->must_change_password)
                                {{ __('Selesai') }}
                            @elseif ($employee->user->accountActivation?->consumed_at)
                                {{ __('Tautan digunakan') }}
                            @elseif ($employee->user->accountActivation?->isUsable())
                                <time class="sanmal-numeric" datetime="{{ $employee->user->accountActivation->expires_at->toIso8601String() }}">{{ __('Aktif sampai :date', ['date' => $employee->user->accountActivation->expires_at->format('d M Y H:i')]) }}</time>
                            @elseif ($employee->user->is_active)
                                {{ __('Tautan tidak tersedia') }}
                            @else
                                {{ __('Nonaktif') }}
                            @endif
                        </x-ui.metadata-item>
                    </dl>
                </section>

                <div class="my-6 border-t border-sanmal-border dark:border-sanmal-border-dark/60"></div>

                <form x-ref="employeeUpdateForm" x-on:submit.prevent="saveConfirmOpen = true" method="POST" action="{{ route('admin.pegawai.update', $employee) }}" class="space-y-6" novalidate>
                    @csrf
                    @method('PUT')

                    <section aria-labelledby="employee-login-data-heading" class="space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 id="employee-login-data-heading" class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Data akun') }}</h2>
                            <span class="sr-only">{{ __('Status akses') }}</span>
                        </div>

                        <div class="grid min-w-0 gap-4 sm:grid-cols-2 sm:gap-5">
                            <x-ui.input
                                name="name"
                                :label="__('Nama lengkap')"
                                :value="old('name', $employee->user->name)"
                                autocomplete="name"
                                required
                            />

                            <x-ui.input
                                name="email"
                                type="email"
                                :label="__('Email akun')"
                                :value="old('email', $employee->user->email)"
                                autocomplete="email"
                                required
                            />

                            @if ($canManageRole)
                                <x-ui.select
                                    name="role"
                                    :label="__('Role aplikasi')"
                                    x-bind:value="accountRole"
                                    x-on:change="accountRole = $event.target.value; position = accountRole === 'admin' ? 'staff_administration' : 'technician'"
                                >
                                    <flux:select.option value="employee">{{ __('Employee') }}</flux:select.option>
                                    <flux:select.option value="admin">{{ __('Admin') }}</flux:select.option>
                                </x-ui.select>
                            @else
                                <x-ui.input
                                    id="role_display"
                                    :label="__('Role aplikasi')"
                                    :value="$employee->user->role->label()"
                                    readonly
                                    aria-readonly="true"
                                />
                            @endif

                            <x-ui.select
                                name="is_active"
                                :label="__('Status akun')"
                                x-on:change="accountActive = $event.target.value === '1'"
                            >
                                <flux:select.option
                                    value="1"
                                    :selected="(string) old('is_active', (int) $employee->user->is_active) === '1'"
                                >
                                    {{ __('Aktif') }}
                                </flux:select.option>
                                <flux:select.option
                                    value="0"
                                    :selected="(string) old('is_active', (int) $employee->user->is_active) === '0'"
                                >
                                    {{ __('Nonaktif') }}
                                </flux:select.option>
                            </x-ui.select>
                        </div>
                    </section>

                    <div class="border-t border-sanmal-border dark:border-sanmal-border-dark/60"></div>

                    <section aria-labelledby="employee-profile-data-heading" class="space-y-4">
                        <h2 id="employee-profile-data-heading" class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Data kepegawaian') }}</h2>

                        <div class="grid min-w-0 gap-4 sm:grid-cols-2 sm:gap-5">
                            <x-ui.input
                                name="employee_number"
                                :label="__('Nomor pegawai')"
                                :value="$employee->employee_number"
                                readonly
                                class="sanmal-numeric"
                            />

                            <x-ui.input
                                name="phone"
                                type="tel"
                                autocomplete="tel"
                                inputmode="tel"
                                :label="__('Nomor telepon')"
                                :value="old('phone', $employee->phone)"
                            />

                            <div x-show="accountRole === 'employee'" x-cloak>
                                <x-ui.select
                                    name="position"
                                    id="employee-position"
                                    :label="__('Jabatan')"
                                    :value="old('position', $employee->position)"
                                    x-bind:value="position"
                                    x-on:change="position = $event.target.value"
                                    x-bind:disabled="accountRole !== 'employee'"
                                >
                                    @if ($employee->user->role === \App\Enums\UserRole::Employee && $employee->position && ! collect($employeePositions)->contains(fn ($item) => $item->value === $employee->position))
                                        <flux:select.option value="{{ $employee->position }}">
                                            {{ __('Jabatan historis: :position', ['position' => $employee->positionLabel()]) }}
                                        </flux:select.option>
                                    @endif
                                    @foreach ($employeePositions as $positionOption)
                                        <flux:select.option value="{{ $positionOption->value }}">
                                            {{ $positionOption->label() }}
                                        </flux:select.option>
                                    @endforeach
                                </x-ui.select>
                            </div>
                            <div x-show="accountRole === 'admin'" x-cloak>
                                <x-ui.select
                                    name="position"
                                    id="admin-position"
                                    :label="__('Jabatan')"
                                    :value="old('position', $employee->position)"
                                    x-bind:value="position"
                                    x-on:change="position = $event.target.value"
                                    x-bind:disabled="accountRole !== 'admin'"
                                >
                                    @if ($employee->user->role === \App\Enums\UserRole::Admin && $employee->position && ! collect($adminPositions)->contains(fn ($item) => $item->value === $employee->position))
                                        <flux:select.option value="{{ $employee->position }}">
                                            {{ __('Jabatan historis: :position', ['position' => $employee->positionLabel()]) }}
                                        </flux:select.option>
                                    @endif
                                    @foreach ($adminPositions as $positionOption)
                                        <flux:select.option value="{{ $positionOption->value }}">
                                            {{ $positionOption->label() }}
                                        </flux:select.option>
                                    @endforeach
                                </x-ui.select>
                            </div>

                            <x-ui.date-picker
                                name="joined_at"
                                :label="__('Tanggal bergabung')"
                                :value="old('joined_at', $employee->joined_at?->format('Y-m-d'))"
                                required
                            />
                        </div>
                    </section>

                    <div class="flex flex-col-reverse gap-2 pt-4 border-t border-sanmal-border dark:border-sanmal-border-dark/60 sm:flex-row sm:justify-end">
                        <x-ui.button size="sm" href="{{ route('admin.pegawai.index') }}" variant="outline" class="w-full sm:w-auto">
                            {{ __('Batal') }}
                        </x-ui.button>
                        <x-ui.button type="submit" size="sm" variant="primary" class="w-full sm:w-auto">
                            {{ __('Simpan perubahan') }}
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>

            @if ($employee->user->is_active && $employee->user->must_change_password)
                <x-ui.card padding="p-4 sm:p-5" class="mt-4 border-dashed bg-sanmal-surface-secondary/40 dark:bg-sanmal-surface-elevated-dark/40">
                    <section
                        aria-labelledby="temporary-password-heading"
                        class="space-y-3.5"
                        x-data="temporaryPasswordCopy({
                            url: @js(route('admin.pegawai.temporary-password', $employee)),
                            csrf: @js(csrf_token()),
                        })"
                    >
                        <div class="flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between">
                            <h2 id="temporary-password-heading" class="text-sm font-semibold text-[var(--sanmal-text-primary)]">
                                {{ __('Password Sementara & Aktivasi') }}
                            </h2>
                            <span class="text-xs text-[var(--sanmal-text-muted)]">
                                {{ __('Untuk onboarding jika pegawai belum menerima email aktivasi') }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if ($employee->user->accountCredential)
                                <x-ui.button
                                    type="button"
                                    size="sm"
                                    variant="primary"
                                    icon="clipboard-document"
                                    x-on:click="copyTemporaryPassword()"
                                    x-bind:disabled="copying"
                                >
                                    <span x-show="!copying">{{ __('Salin password') }}</span>
                                    <span x-cloak x-show="copying">{{ __('Menyalin...') }}</span>
                                </x-ui.button>
                            @endif

                            <form
                                method="POST"
                                action="{{ route('admin.pegawai.resend-activation', $employee) }}"
                                class="inline"
                            >
                                @csrf
                                <x-ui.button type="submit" size="sm" variant="outline">
                                    {{ __('Kirim ulang tautan') }}
                                </x-ui.button>
                            </form>

                            @if ($employee->user->accountCredential)
                                <x-ui.button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    x-on:click="rotateConfirmOpen = true"
                                >
                                    {{ __('Rotasi password') }}
                                </x-ui.button>
                            @endif
                        </div>

                        <p
                            x-cloak
                            x-show="message"
                            x-text="message"
                            class="text-xs text-[var(--sanmal-text-secondary)]"
                            role="status"
                            aria-live="polite"
                        ></p>

                        <div x-cloak x-show="revealed && manualPassword" class="space-y-1.5 pt-2 border-t border-sanmal-border dark:border-sanmal-border-dark/60">
                            <label for="temporary-password-manual" class="text-xs font-medium text-[var(--sanmal-text-muted)]">
                                {{ __('Password sementara (salin manual):') }}
                            </label>

                            <div class="flex max-w-sm items-center gap-2">
                                <div class="relative min-w-0 flex-1">
                                    <input
                                        id="temporary-password-manual"
                                        x-ref="manualPasswordInput"
                                        x-model="manualPassword"
                                        x-bind:type="passwordVisible ? 'text' : 'password'"
                                        type="password"
                                        readonly
                                        autocomplete="off"
                                        spellcheck="false"
                                        class="h-9 w-full min-w-0 rounded-lg border border-[var(--sanmal-control-border)] bg-sanmal-surface-primary py-1.5 pl-3 pr-10 font-mono text-xs tabular-nums text-[var(--sanmal-text-primary)] transition-shadow duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:bg-sanmal-surface-inset-dark"
                                    />
                                    <button
                                        type="button"
                                        class="absolute inset-y-0 right-0 inline-flex min-h-9 min-w-9 items-center justify-center rounded-r-lg text-[var(--sanmal-text-secondary)] transition-colors hover:text-[var(--sanmal-text-primary)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--sanmal-focus)]"
                                        x-on:click="passwordVisible = !passwordVisible"
                                        x-bind:aria-label="passwordVisible ? 'Sembunyikan password' : 'Tampilkan password sementara'"
                                        x-bind:aria-pressed="passwordVisible"
                                        x-bind:title="passwordVisible ? 'Sembunyikan password' : 'Tampilkan password sementara'"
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
                                    x-on:click="copyManualPassword()"
                                >
                                    {{ __('Salin') }}
                                </x-ui.button>
                            </div>
                        </div>
                    </section>
                </x-ui.card>
            @endif

            <x-ui.modal
                id="save-employee-changes-dialog"
                :title="__('Simpan perubahan?')"
                model="saveConfirmOpen"
                max-width="max-w-md"
                describedby="save-employee-changes-description"
            >
                <p id="save-employee-changes-description" class="text-sm text-[var(--sanmal-text-secondary)]">
                    <span x-cloak x-show="initialIsActive && !accountActive">{{ __('Akun akan dinonaktifkan sehingga pengguna tidak dapat login atau menggunakan aplikasi. Tautan aktivasi dan reset password yang masih berlaku juga akan dibatalkan.') }}</span>
                    <span x-cloak x-show="accountActive && accountRole !== initialRole">{{ __('Role akun akan diubah. Hak akses pengguna akan mengikuti role baru.') }}</span>
                    <span x-cloak x-show="accountActive && accountRole === initialRole && !(initialIsActive && !accountActive)">{{ __('Perubahan data akun akan disimpan.') }}</span>
                </p>

                <x-slot:actions>
                    <x-ui.button type="button" size="sm" variant="outline" class="w-full sm:w-auto" x-on:click="saveConfirmOpen = false">
                        {{ __('Periksa kembali') }}
                    </x-ui.button>
                    <x-ui.button type="button" size="sm" variant="primary" class="w-full sm:w-auto" x-on:click="$refs.employeeUpdateForm.submit()">
                        {{ __('Simpan perubahan') }}
                    </x-ui.button>
                </x-slot:actions>
            </x-ui.modal>

            @if ($employee->user->is_active && $employee->user->must_change_password && $employee->user->accountCredential)
                <x-ui.modal
                    id="rotate-temporary-password-dialog"
                    :title="__('Konfirmasi rotasi password')"
                    model="rotateConfirmOpen"
                    max-width="max-w-lg"
                    describedby="rotate-temporary-password-description"
                >
                    <div class="space-y-3">
                        <p id="rotate-temporary-password-description" class="text-sm text-[var(--sanmal-text-secondary)]">
                            {{ __('Password sementara yang lama akan langsung tidak berlaku. Password baru akan dibuat dan tautan aktivasi baru dikirim ke email pegawai.') }}
                        </p>
                        <p class="text-sm font-medium text-[var(--sanmal-text-primary)]">
                            {{ __('Pastikan Anda siap menyampaikan password baru melalui saluran yang aman jika email tidak diterima.') }}
                        </p>
                    </div>

                    <x-slot:actions>
                        <x-ui.button type="button" size="sm" variant="outline" class="w-full sm:w-auto" x-on:click="rotateConfirmOpen = false">
                            {{ __('Batal') }}
                        </x-ui.button>
                        <form method="POST" action="{{ route('admin.pegawai.rotate-temporary-password', $employee) }}">
                            @csrf
                            <x-ui.button type="submit" size="sm" variant="primary" class="w-full sm:w-auto">
                                {{ __('Rotasi password') }}
                            </x-ui.button>
                        </form>
                    </x-slot:actions>
                </x-ui.modal>
            @endif
        </div>
    </x-ui.page>
</x-layouts::app>
