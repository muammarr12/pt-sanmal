@props([
    'record',
    'employeeName',
    'modalName',
])

@php
    use App\Enums\AppTimezone;
    use App\Enums\DriveBackupStatus;

    $effectiveLocal = $record->effectiveRecordedAtLocal();
    $tzAbbr = AppTimezone::abbreviationFor($record->effectiveTimezone());
    $workLabel = $record->effectiveWorkType()->label();
    $selfieUrl = route('admin.attendance.selfie', $record);
    $downloadUrl = route('admin.attendance.selfie.download', $record);
    $driveEnabled = (bool) config('services.google_drive.enabled', false);
@endphp

<flux:modal :name="$modalName" class="w-full max-w-3xl text-left">
    <div class="space-y-4 text-left">
        <div class="pr-8">
            <flux:heading size="lg">{{ $employeeName }} — {{ $record->type->label() }}</flux:heading>
            <flux:text class="mt-1 text-sm">
                <span class="font-mono tabular-nums">{{ $effectiveLocal->locale('id')->translatedFormat('d M Y, H:i') }} {{ $tzAbbr }}</span>
                <span aria-hidden="true">·</span>
                {{ $workLabel }}
            </flux:text>
        </div>

        <div class="overflow-hidden rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-surface-secondary">
            <img
                src="{{ $selfieUrl }}"
                alt="{{ __('Foto selfie :type :name', ['type' => $record->type->label(), 'name' => $employeeName]) }}"
                class="block max-h-[75dvh] w-full object-contain"
                loading="lazy"
            />
        </div>

        <dl class="space-y-1.5 rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary px-3.5 py-2.5 text-xs">
            <div class="flex flex-wrap justify-between gap-2">
                <dt class="text-sanmal-text-muted">{{ __('Status GPS') }}</dt>
                <dd class="font-medium text-sanmal-text-primary">{{ $record->location_status->label() }}</dd>
            </div>
            @if ($record->latitude !== null && $record->longitude !== null)
                <div class="flex flex-wrap justify-between gap-2">
                    <dt class="text-sanmal-text-muted">{{ __('Koordinat') }}</dt>
                    <dd class="font-mono tabular-nums text-sanmal-text-primary">
                        {{ $record->latitude }}, {{ $record->longitude }}
                        @if ($record->accuracy_m !== null)
                            (±{{ number_format((float) $record->accuracy_m, 0) }}m)
                        @endif
                    </dd>
                </div>
            @endif
            @if (filled($record->address_snapshot))
                <div class="flex flex-col gap-0.5 pt-1">
                    <dt class="text-sanmal-text-muted">{{ __('Alamat') }}</dt>
                    <dd class="text-sanmal-text-primary">{{ $record->address_snapshot }}</dd>
                </div>
            @endif
        </dl>

        @if ($driveEnabled)
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border px-3 py-2 text-xs">
                <span class="text-sanmal-text-secondary">
                    {{ __('Backup Drive:') }}
                    <strong class="text-sanmal-text-primary">{{ $record->drive_backup_status->label() }}</strong>
                </span>
                <div class="flex items-center gap-2">
                    @if ($record->drive_backup_status !== DriveBackupStatus::BackedUp)
                        <form method="POST" action="{{ route('admin.attendance.selfie.backup', $record) }}">
                            @csrf
                            <x-ui.button type="submit" size="sm" variant="outline">{{ __('Cadangkan ke Drive') }}</x-ui.button>
                        </form>
                    @elseif ($record->local_deleted_at === null)
                        <form method="POST" action="{{ route('admin.attendance.selfie.delete-local', $record) }}">
                            @csrf
                            @method('DELETE')
                            <x-ui.button type="submit" size="sm" variant="ghost">{{ __('Hapus salinan lokal') }}</x-ui.button>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-end gap-2">
            <a
                href="{{ $downloadUrl }}"
                class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-sanmal-border bg-sanmal-surface-card px-3 text-sm font-medium text-sanmal-text-primary transition hover:bg-sanmal-surface-secondary"
            >
                <flux:icon name="arrow-down-tray" variant="micro" />
                {{ __('Unduh foto') }}
            </a>
            <flux:modal.close>
                <x-ui.button type="button" variant="primary" size="sm">{{ __('Tutup') }}</x-ui.button>
            </flux:modal.close>
        </div>
    </div>
</flux:modal>
