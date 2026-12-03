<x-layouts::app :title="__('Tambah Akun')">
    <x-ui.page max-width="3xl" class="pb-[env(safe-area-inset-bottom,0px)] lg:pb-0">
        <x-admin.page-header
            :title="__('Tambah Akun')"
            :description="__('Buat akun login sekaligus data kepegawaiannya.')"
        >
            <x-ui.button href="{{ route('admin.pegawai.index') }}" variant="outline" size="base" icon="arrow-left" class="w-full justify-center sm:w-auto">
                {{ __('Kembali ke Daftar Akun') }}
            </x-ui.button>
        </x-admin.page-header>

        <x-admin.flash-message />

        <x-ui.card padding="p-5 sm:p-6" class="overflow-hidden">
            <form
                method="POST"
                action="{{ route('admin.pegawai.store') }}"
                class="space-y-6"
                x-data="{ accountRole: @js(old('role', 'employee')), position: @js(old('position', 'technician')) }"
                novalidate
            >
                @csrf

                @if ($errors->any())
                    <div
                        role="alert"
                        class="rounded-lg border border-sanmal-danger/30 bg-sanmal-danger-surface px-4 py-3 text-sm text-[var(--sanmal-danger-text)]"
                    >
                        <p class="font-semibold">{{ __('Periksa kembali isian berikut sebelum menyimpan:') }}</p>
                        <ul class="mt-1.5 list-disc space-y-0.5 ps-5 text-xs leading-relaxed">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <fieldset class="grid min-w-0 gap-4 sm:grid-cols-2 sm:gap-5">
                    <div class="sm:col-span-2">
                        <legend class="text-base font-semibold text-[var(--sanmal-text-primary)]">
                            {{ __('Akun login') }}
                        </legend>
                        <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">
                            {{ __('Identitas login dan hak akses pengguna di portal internal SanMal.') }}
                        </p>
                    </div>

                    <x-ui.input
                        name="name"
                        :label="__('Nama lengkap')"
                        :value="old('name')"
                        placeholder="Contoh: Budi Santoso"
                        autocomplete="name"
                        required
                    />

                    <x-ui.input
                        name="email"
                        type="email"
                        :label="__('Email akun')"
                        :value="old('email')"
                        placeholder="nama@perusahaan.co.id"
                        autocomplete="email"
                        required
                    />

                    <div>
                        <x-ui.select
                            name="role"
                            :label="__('Jenis akun')"
                            x-on:change="accountRole = $event.target.value; position = accountRole === 'admin' ? 'staff_administration' : 'technician'"
                        >
                            <flux:select.option value="employee" :selected="old('role', 'employee') === 'employee'">{{ __('Pegawai') }}</flux:select.option>
                            <flux:select.option value="admin" :selected="old('role', 'employee') === 'admin'">{{ __('Administrator') }}</flux:select.option>
                        </x-ui.select>
                    </div>
                </fieldset>

                <div class="border-t border-sanmal-border dark:border-sanmal-border-dark/60"></div>

                <fieldset class="grid min-w-0 gap-4 sm:grid-cols-2 sm:gap-5">
                    <div class="sm:col-span-2">
                        <legend class="text-base font-semibold text-[var(--sanmal-text-primary)]">
                            {{ __('Data kepegawaian') }}
                        </legend>
                        <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">
                            {{ __('Nomor induk otomatis, kontak telepon, jabatan, dan tanggal mulai bergabung.') }}
                        </p>
                    </div>

                    <x-ui.input
                        name="employee_number"
                        :label="__('Nomor pegawai')"
                        :value="$employeeNumberPreview"
                        class="sanmal-numeric"
                        readonly
                    />

                    <x-ui.input
                        name="phone"
                        type="tel"
                        autocomplete="tel"
                        inputmode="tel"
                        :label="__('Nomor telepon')"
                        :value="old('phone')"
                        placeholder="Contoh: 0812-3456-7890"
                        class="sanmal-numeric"
                    />

                    <div x-show="accountRole === 'employee'" x-cloak>
                        <x-ui.select
                            name="position"
                            id="employee-position"
                            :label="__('Jabatan Pegawai')"
                            :value="old('position')"
                            x-bind:value="position"
                            x-on:change="position = $event.target.value"
                            x-bind:disabled="accountRole !== 'employee'"
                        >
                            @foreach ($employeePositions as $position)
                                <flux:select.option value="{{ $position->value }}">
                                    {{ $position->label() }}
                                </flux:select.option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <div x-show="accountRole === 'admin'" x-cloak>
                        <x-ui.select
                            name="position"
                            id="admin-position"
                            :label="__('Jabatan Administrator')"
                            :value="old('position')"
                            x-bind:value="position"
                            x-on:change="position = $event.target.value"
                            x-bind:disabled="accountRole !== 'admin'"
                        >
                            @foreach ($adminPositions as $position)
                                <flux:select.option value="{{ $position->value }}">
                                    {{ $position->label() }}
                                </flux:select.option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <x-ui.date-picker
                        name="joined_at"
                        :label="__('Tanggal bergabung')"
                        :value="old('joined_at')"
                        required
                    />

                    <x-ui.select
                        name="employment_status"
                        :label="__('Status kepegawaian')"
                        required
                    >
                        @foreach ($employmentStatuses as $status)
                            <flux:select.option value="{{ $status->value }}"
                                :selected="old('employment_status') === $status->value">
                                {{ $status->label() }}
                            </flux:select.option>
                        @endforeach
                    </x-ui.select>
                </fieldset>

                <div class="flex flex-col-reverse gap-2.5 border-t border-sanmal-border pt-5 dark:border-sanmal-border-dark/60 sm:flex-row sm:items-center sm:justify-end">
                    <x-ui.button size="base" href="{{ route('admin.pegawai.index') }}" variant="outline" class="w-full justify-center sm:w-auto">
                        {{ __('Batal') }}
                    </x-ui.button>
                    <x-ui.button type="submit" size="base" variant="primary" icon="check" class="w-full justify-center sm:w-auto">
                        {{ __('Simpan akun') }}
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </x-ui.page>
</x-layouts::app>
