<div x-show="activeTab === 'confirm_present'" class="space-y-2 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-surface-secondary/40 p-3.5 text-xs">
    @if ($presentation->blockingOvertime !== null)
        <div class="rounded-lg border border-sanmal-warning-border bg-sanmal-warning-bg px-3 py-2 text-xs">
            <p class="font-semibold text-sanmal-warning-text">{{ __('Terdapat lembur yang belum selesai ditinjau/disetujui') }}</p>
            <p class="mt-0.5 text-sanmal-text-secondary">
                {{ __('Selesaikan persetujuan atau peninjauan lembur terlebih dahulu di halaman Detail Lembur sebelum mengonfirmasi Hadir.') }}
            </p>
            <a href="{{ route('admin.lembur.show', $presentation->blockingOvertime) }}" class="sanmal-link mt-1.5 inline-flex font-semibold">
                {{ __('Buka Detail Lembur') }} &rarr;
            </a>
        </div>
    @endif
    <p class="font-semibold text-sanmal-text-primary">{{ __('Konfirmasi jam aktual sebagai Hadir sah') }}</p>
    <p class="text-sanmal-text-secondary">
        {{ __('Pasangan Clock In') }} (<span class="font-mono font-medium">{{ $presentation->beforeSummary['clockIn'] }}</span>)
        {{ __('dan Clock Out') }} (<span class="font-mono font-medium">{{ $presentation->beforeSummary['clockOut'] }}</span>)
        {{ __('sudah lengkap. Status akan ditutup menjadi Hadir tanpa mengubah jam aktual.') }}
    </p>
</div>
