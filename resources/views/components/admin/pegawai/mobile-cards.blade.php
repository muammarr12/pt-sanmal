@props([
    'employees',
])

{{-- Mobile & Tablet: Kartu Pegawai --}}
<div class="grid grid-cols-1 gap-3 lg:grid-cols-2 xl:hidden">
    @foreach ($employees as $employee)
        <article class="min-w-0">
            <x-ui.card padding="p-4" class="flex h-full min-w-0 flex-col gap-3">
                <div class="flex min-w-0 items-start justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <x-ui.avatar
                            :name="$employee->user->name"
                            :initials="$employee->user->initials()"
                            :src="$employee->user->profilePhotoUrl()"
                            size="sm"
                        />

                        <div class="min-w-0">
                            <h2 class="break-words text-sm font-semibold leading-snug text-[var(--sanmal-text-primary)]">
                                <a
                                    href="{{ route('admin.pegawai.show', $employee) }}"
                                    class="rounded-sm transition-colors hover:text-sanmal-brand-blue focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:hover:text-[var(--color-sanmal-brand-blue-light)]"
                                >
                                    {{ $employee->user->name }}
                                </a>
                            </h2>
                            <p class="mt-0.5 break-all text-xs text-[var(--sanmal-text-muted)]">
                                {{ $employee->user->email }}
                            </p>
                        </div>
                    </div>

                    <x-admin.pegawai.status-badge :user="$employee->user" class="shrink-0" />
                </div>

                <dl class="grid grid-cols-2 gap-x-3 gap-y-2.5 rounded-lg bg-sanmal-surface-secondary/50 p-3 text-sm dark:bg-sanmal-surface-secondary-dark/45">
                    <x-ui.metadata-item
                        :label="__('Nomor pegawai')"
                        label-class="text-xs text-[var(--sanmal-text-muted)]"
                        value-class="mt-0.5 break-words font-medium text-[var(--sanmal-text-primary)] sanmal-numeric"
                    >{{ $employee->employee_number ?: '—' }}</x-ui.metadata-item>
                    <x-ui.metadata-item
                        :label="__('Role')"
                        label-class="text-xs text-[var(--sanmal-text-muted)]"
                        value-class="mt-0.5 break-words font-medium text-[var(--sanmal-text-primary)]"
                    >{{ $employee->user->role->label() }}</x-ui.metadata-item>
                    <x-ui.metadata-item
                        :label="__('Jabatan')"
                        label-class="text-xs text-[var(--sanmal-text-muted)]"
                        value-class="mt-0.5 break-words font-medium text-[var(--sanmal-text-primary)]"
                    >{{ $employee->positionLabel() ?: '—' }}</x-ui.metadata-item>
                    <x-ui.metadata-item
                        :label="__('Nomor telepon')"
                        label-class="text-xs text-[var(--sanmal-text-muted)]"
                        value-class="mt-0.5 break-all font-medium text-[var(--sanmal-text-primary)] sanmal-numeric"
                    >{{ $employee->phone ?: '—' }}</x-ui.metadata-item>
                </dl>

                <div class="mt-auto flex items-center gap-2 border-t border-sanmal-border pt-3 dark:border-sanmal-border-dark/60">
                    <x-ui.button
                        size="sm"
                        variant="ghost"
                        class="flex-1 justify-center"
                        href="{{ route('admin.pegawai.show', $employee) }}"
                    >
                        {{ __('Detail') }}
                    </x-ui.button>
                    <x-ui.button
                        size="sm"
                        variant="outline"
                        class="flex-1 justify-center"
                        href="{{ route('admin.pegawai.edit', $employee) }}"
                    >
                        {{ __('Edit akun') }}
                    </x-ui.button>
                </div>
            </x-ui.card>
        </article>
    @endforeach

    <div class="col-span-full pt-2">
        {{ $employees->links('pagination::tailwind', ['variant' => 'minimal']) }}
    </div>
</div>
