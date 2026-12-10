@props([
    'employee',
])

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
