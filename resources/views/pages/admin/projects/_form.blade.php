<form method="POST" action="{{ $action }}" class="space-y-6">
    <x-ui.card padding="p-5 sm:p-6" class="space-y-7">
        @csrf
        @if ($method === 'PUT')
            @method('PUT')
        @endif

        <section aria-labelledby="project-identity-heading" class="space-y-5">
            <div>
                <flux:heading id="project-identity-heading" level="2" size="lg" class="text-sanmal-text-primary">{{ __('Identitas proyek') }}</flux:heading>
                <flux:text class="mt-1 text-sm leading-relaxed text-sanmal-text-secondary">{{ __('Kode dan nama proyek menjadi rujukan tim saat mencatat absensi.') }}</flux:text>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 sm:gap-5">
                <x-ui.input
                    name="code"
                    :label="__('Kode proyek')"
                    :value="old('code', $project?->code)"
                    required
                />
                <x-ui.input
                    name="name"
                    :label="__('Nama proyek')"
                    :value="old('name', $project?->name)"
                    required
                />
            </div>

            <div class="grid gap-4 sm:grid-cols-2 sm:gap-5">
                @if ($project !== null)
                    <x-ui.field name="client_id" :label="__('Client')">
                        <flux:select disabled>
                            <flux:select.option value="{{ $project->client_id }}">{{ $project->client->name }} ({{ $project->client->code }})</flux:select.option>
                        </flux:select>
                        <input type="hidden" name="client_id" value="{{ $project->client_id }}">
                    </x-ui.field>
                @else
                    <x-ui.select name="client_id" :label="__('Client')" required>
                        <flux:select.option value="">{{ __('Pilih Client') }}</flux:select.option>
                        @foreach ($clients as $client)
                            <flux:select.option value="{{ $client->id }}" :selected="(string) old('client_id') === (string) $client->id">{{ $client->name }} ({{ $client->code }})</flux:select.option>
                        @endforeach
                    </x-ui.select>
                @endif

                <x-ui.select name="project_type" :label="__('Jenis layanan')" required>
                    @foreach ($projectTypes as $type)
                        <flux:select.option value="{{ $type->value }}" :selected="old('project_type', $project?->project_type?->value ?? \App\Enums\ProjectType::Service->value) === $type->value">{{ $type->label() }}</flux:select.option>
                    @endforeach
                </x-ui.select>
            </div>
        </section>

        <section aria-labelledby="project-site-heading" class="space-y-5">
            <div>
                <flux:heading id="project-site-heading" level="2" size="lg" class="text-sanmal-text-primary">{{ __('Lokasi Site') }}</flux:heading>
                <flux:text class="mt-1 text-sm leading-relaxed text-sanmal-text-secondary">{{ __('Lokasi wajib merupakan Site milik Client proyek. Lokasi dapat diperbarui; riwayat absensi tetap menyimpan lokasi saat absensi dilakukan. Lokasi nonaktif hanya ditampilkan untuk mempertahankan data proyek lama.') }}</flux:text>
            </div>

            <x-ui.select name="location_id" :label="__('Lokasi Site')" required>
                <flux:select.option value="">{{ __('Pilih lokasi Site') }}</flux:select.option>
                @foreach ($locations as $location)
                    <flux:select.option value="{{ $location->id }}" :selected="(string) old('location_id', $project?->location_id) === (string) $location->id">
                        {{ $location->name }} — {{ $location->client?->name }}{{ $location->is_active ? '' : ' (Nonaktif)' }}
                    </flux:select.option>
                @endforeach
            </x-ui.select>
        </section>

        <section aria-labelledby="project-schedule-heading" class="space-y-5">
            <div>
                <flux:heading id="project-schedule-heading" level="2" size="lg" class="text-sanmal-text-primary">{{ __('Jadwal dan status') }}</flux:heading>
                <flux:text class="mt-1 text-sm leading-relaxed text-sanmal-text-secondary">{{ __('Tentukan periode pekerjaan dan status yang berlaku saat ini.') }}</flux:text>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 sm:gap-5">
                <x-ui.date-picker
                    mode="single"
                    name="start_date"
                    :label="__('Tanggal mulai')"
                    :value="old('start_date', $project?->start_date?->format('Y-m-d'))"
                />
                <x-ui.date-picker
                    mode="single"
                    name="end_date"
                    :label="__('Tanggal selesai')"
                    :value="old('end_date', $project?->end_date?->format('Y-m-d'))"
                />
            </div>

            <x-ui.select name="status" :label="__('Status')" required>
                @foreach ($statuses as $status)
                    <flux:select.option value="{{ $status->value }}" :selected="old('status', $project?->status?->value ?? \App\Enums\ProjectStatus::Pending->value) === $status->value">{{ $status->label() }}</flux:select.option>
                @endforeach
            </x-ui.select>

            <x-ui.textarea
                name="description"
                :label="__('Keterangan')"
                :rows="3"
            >{{ old('description', $project?->description) }}</x-ui.textarea>
        </section>

        <div class="flex flex-col-reverse justify-end gap-2 pt-2 sm:flex-row">
            <x-ui.button href="{{ route('admin.projects.index') }}" variant="outline" size="sm" class="w-full sm:w-auto">{{ __('Batal') }}</x-ui.button>
            <x-ui.button type="submit" size="sm" variant="primary" class="w-full sm:w-auto">{{ $method === 'PUT' ? __('Simpan perubahan') : __('Simpan proyek') }}</x-ui.button>
        </div>
    </x-ui.card>
</form>
