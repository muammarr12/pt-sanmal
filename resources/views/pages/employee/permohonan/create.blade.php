<x-layouts::app :title="__('Buat Permohonan')">
    <x-ui.page max-width="2xl" gap="5">
        <x-ui.page-header
            :title="__('Buat Permohonan')"
            :description="__('Lengkapi informasi berikut. Permohonan akan menunggu keputusan admin.')"
        >
            <x-ui.button href="{{ route('permohonan.index') }}" variant="ghost" icon="arrow-left" size="sm">
                {{ __('Kembali ke permohonan saya') }}
            </x-ui.button>
        </x-ui.page-header>

        @if ($errors->any())
            <flux:callout variant="danger" icon="exclamation-triangle">
                <flux:callout.heading>{{ __('Formulir belum dapat dikirim') }}</flux:callout.heading>
                <flux:callout.text>{{ __('Periksa kembali kolom yang ditandai dan coba kirim ulang.') }}</flux:callout.text>
            </flux:callout>
        @endif

        <flux:callout variant="info" icon="information-circle">
            <flux:callout.heading>{{ __('Sebelum mengirim') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Pastikan jenis permohonan, periode, dan alasan sudah tepat. Pengajuan akan menunggu keputusan admin dan statusnya dapat dipantau di Permohonan Saya.') }}</flux:callout.text>
        </flux:callout>

        <x-ui.card
            padding="p-5 sm:p-6"
            data-start-date="{{ old('start_date', '') }}"
            data-end-date="{{ old('end_date', '') }}"
            x-data="{
                startDate: $el.dataset.startDate || '',
                endDate: $el.dataset.endDate || '',
                fileName: '',
                fileOversized: false,
                syncDates() {
                    const start = this.$el.querySelector('input[name=start_date]');
                    const end = this.$el.querySelector('input[name=end_date]');
                    this.startDate = start ? start.value : '';
                    this.endDate = end ? end.value : '';
                },
                get durationDays() {
                    {{-- rumus sama dengan LeaveRequest::duration_days (inklusif) --}}
                    if (!this.startDate || !this.endDate) return null;
                    const s = new Date(this.startDate + 'T00:00:00');
                    const e = new Date(this.endDate + 'T00:00:00');
                    if (isNaN(s.getTime()) || isNaN(e.getTime()) || e < s) return null;
                    return Math.round((e - s) / 86400000) + 1;
                },
                handleFileChange(event) {
                    const file = event.target.files?.[0];
                    if (!file) {
                        this.fileName = '';
                        this.fileOversized = false;
                        return;
                    }
                    this.fileName = file.name;
                    this.fileOversized = file.size > 1024 * 1024;
                }
            }"
            x-on:change="syncDates()"
            x-on:input="syncDates()"
        >
            <form method="POST" action="{{ route('permohonan.store') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <x-ui.select name="leave_type_id" :label="__('Jenis permohonan')" required>
                    <flux:select.option value="">{{ __('Pilih jenis permohonan') }}</flux:select.option>
                    @foreach ($leaveTypes as $type)
                        <flux:select.option value="{{ $type->id }}" :selected="(string) old('leave_type_id') === (string) $type->id">
                            {{ $type->name }}
                        </flux:select.option>
                    @endforeach
                </x-ui.select>

                <div class="space-y-2">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5">
                        <x-ui.date-picker
                            mode="single"
                            name="start_date"
                            :label="__('Tanggal mulai')"
                            :value="old('start_date')"
                            required
                        />
                        <x-ui.date-picker
                            mode="single"
                            name="end_date"
                            :label="__('Tanggal selesai')"
                            :value="old('end_date')"
                            required
                        />
                    </div>

                    <p x-show="durationDays !== null" x-cloak class="text-xs font-medium text-sanmal-text-secondary sanmal-numeric">
                        {{ __('Durasi pengajuan:') }}
                        <span class="font-semibold text-sanmal-text-primary" x-text="durationDays + ' {{ __('hari') }}'"></span>
                    </p>
                </div>

                <x-ui.textarea
                    name="reason"
                    :label="__('Alasan permohonan')"
                    :description="__('Maksimal 5.000 karakter.')"
                    rows="4"
                    required
                    maxlength="5000"
                    :placeholder="__('Tuliskan alasan permohonan secara jelas...')"
                >{{ old('reason') }}</x-ui.textarea>

                <div class="space-y-1.5">
                    <x-ui.input
                        name="attachment"
                        :label="__('Lampiran (wajib)')"
                        :description="__('Wajib untuk semua permohonan Izin, Sakit, atau Cuti. Format JPG, PNG, atau PDF. Ukuran maksimal 1 MB.')"
                        type="file"
                        accept=".jpg,.jpeg,.png,.pdf"
                        required
                        x-on:change="handleFileChange($event)"
                    />
                    <p x-show="fileName && !fileOversized" x-cloak class="text-xs text-sanmal-text-secondary">
                        {{ __('File dipilih:') }} <span class="font-medium text-sanmal-text-primary" x-text="fileName"></span>
                    </p>
                    <p x-show="fileOversized" x-cloak class="text-xs font-medium text-sanmal-danger-text">
                        {{ __('Ukuran file melebihi batas 1 MB. Pilih file yang lebih kecil sebelum mengirim.') }}
                    </p>
                </div>

                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <x-ui.button href="{{ route('permohonan.index') }}" variant="ghost" class="w-full sm:w-auto">
                        {{ __('Batal') }}
                    </x-ui.button>
                    <x-ui.button type="submit" variant="primary" icon="paper-airplane" class="w-full sm:w-auto">
                        {{ __('Kirim permohonan') }}
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </x-ui.page>
</x-layouts::app>
