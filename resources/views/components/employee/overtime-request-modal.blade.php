@props([
    'modalId' => 'request-overtime',
    'action' => 'requestOvertime',
    'errorBag' => 'default',
    'startAt' => '',
])

{{-- Satu-satunya definisi modal "Ajukan lembur", dipakai halaman lembur dan absensi. --}}
<flux:modal :name="$modalId" class="max-w-lg">
    <form wire:submit="{{ $action }}" class="flex flex-col gap-5">
        <div>
            <flux:heading size="lg">{{ __('Ajukan lembur') }}</flux:heading>
            <flux:subheading>{{ __('Pengajuan dapat dibuat sebelum clock-in. Tentukan waktu mulai; alasan bersifat opsional. Waktu selesai dicatat dari clock-out aktual. Jika jadwal tiba sebelum admin menyetujui, Anda tetap harus mengambil foto konfirmasi lembur.') }}</flux:subheading>
        </div>
        <x-ui.date-picker
            mode="datetime"
            name="overtimeStartAt"
            start-model="overtimeStartAt"
            :value="$startAt"
            :label="__('Waktu mulai lembur')"
            :description="trim((string) ($description ?? '')) !== '' ? $description : null"
            required
        />
        <x-ui.textarea
            name="overtimeReason"
            wire:model="overtimeReason"
            :label="__('Alasan lembur (opsional)')"
            rows="3"
            maxlength="2000"
            :placeholder="__('Jika diperlukan, jelaskan pekerjaan yang perlu diselesaikan...')"
        />
        {{-- Field-level errors: form akan segera ditutup/tampil; pesan ditampilkan tepat di bawah field masing-masing. --}}
        @error('overtimeStartAt', $errorBag)
            <flux:text class="text-sm text-sanmal-danger-text">{{ $message }}</flux:text>
        @enderror
        @error('overtimeReason', $errorBag)
            <flux:text class="text-sm text-sanmal-danger-text">{{ $message }}</flux:text>
        @enderror
        <div class="flex justify-end gap-2">
            <flux:modal.close><x-ui.button variant="ghost">{{ __('Batal') }}</x-ui.button></flux:modal.close>
            <x-ui.button type="submit" variant="primary" class="min-h-12" wire:loading.attr="disabled" wire:target="{{ $action }}">{{ __('Kirim pengajuan') }}</x-ui.button>
        </div>
    </form>
</flux:modal>
