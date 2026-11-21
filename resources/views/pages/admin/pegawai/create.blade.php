<x-layouts::app :title="__('Tambah Akun')">
    <x-ui.page max-width="2xl">
        <x-admin.page-header
            :title="__('Tambah Akun')"
            :description="__('Buat akun login sekaligus data kepegawaiannya.')"
        >
            <x-ui.button href="{{ route('admin.pegawai.index') }}" variant="outline" icon="arrow-left">
                {{ __('Kembali ke Daftar Akun') }}
            </x-ui.button>
        </x-admin.page-header>

        <x-admin.flash-message />

        <x-ui.card padding="p-5 sm:p-6" class="overflow-hidden">
            <form method="POST" action="{{ route('admin.pegawai.store') }}" class="space-y-8" x-data="{ accountRole: @js(old('role', 'employee')), position: @js(old('position', 'technician')) }" novalidate>
                @csrf

                <fieldset class="grid min-w-0 gap-4 sm:gap-5">
                    <legend class="mb-1.5 text-base font-semibold text-[var(--sanmal-text-primary)]">
                        {{ __('Akun login') }}
                    </legend>

                    <x-ui.input
                        name="name"
                        :label="__('Nama lengkap')"
                        :value="old('name')"
                        required
                    />

                    <x-ui.input
                        name="email"
                        type="email"
                        :label="__('Email akun')"
                        :value="old('email')"
                        required
                    />
                    <x-ui.select
                        name="role"
                        :label="__('Jenis akun')"
                        x-on:change="accountRole = $event.target.value; position = accountRole === 'admin' ? 'staff_administration' : 'technician'"
                    >
                        <flux:select.option value="employee" :selected="old('role', 'employee') === 'employee'">{{ __('Employee') }}</flux:select.option>
                        <flux:select.option value="admin" :selected="old('role', 'employee') === 'admin'">{{ __('Admin') }}</flux:select.option>
                    </x-ui.select>
                </fieldset>

                <fieldset class="grid min-w-0 gap-4 sm:grid-cols-2 sm:gap-5">
                    <legend class="mb-1.5 text-base font-semibold text-[var(--sanmal-text-primary)] sm:col-span-2">
                        {{ __('Data kepegawaian') }}
                    </legend>

                    <x-ui.input
                        name="employee_number"
                        :label="__('Nomor pegawai')"
                        :value="$employeeNumberPreview"
                        readonly
                    />

                    <x-ui.input
                        name="phone"
                        type="tel"
                        autocomplete="tel"
                        inputmode="tel"
                        :label="__('Nomor telepon')"
                        :value="old('phone')"
                    />

                    <div x-show="accountRole === 'employee'" x-cloak>
                        <x-ui.select
                            name="position"
                            id="employee-position"
                            :label="__('Jabatan Employee')"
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
                            :label="__('Jabatan Admin')"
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
                </fieldset>

                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <x-ui.button size="sm" href="{{ route('admin.pegawai.index') }}" variant="outline" class="w-full sm:w-auto">
                        {{ __('Batal') }}
                    </x-ui.button>
                    <x-ui.button type="submit" size="sm" variant="primary" class="w-full sm:w-auto">
                        {{ __('Simpan akun') }}
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </x-ui.page>
</x-layouts::app>
