<?php

use App\Models\Employee;
use Flux\Flux;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Profil Pegawai')] class extends Component {
    use WithFileUploads;

    public string $phone = '';

    #[Validate('nullable|image|mimes:jpg,jpeg,png,webp|max:2048')]
    public $photo = null;

    public function mount(): void
    {
        $this->phone = auth()->user()->employee?->phone ?? '';
    }

    public function saveContactDetails(): void
    {
        $validated = $this->validate([
            'phone' => ['nullable', 'string', 'regex:/^(\+?[0-9\s\-()]{8,30})?$/'],
        ], [
            'phone.regex' => __('Nomor telepon harus 8–30 karakter dan hanya berisi angka, spasi, tanda +, -, atau kurung.'),
        ]);

        $employee = auth()->user()->employee;

        abort_unless($employee instanceof Employee, 404);

        $employee->phone = $validated['phone'] ?: null;
        $employee->save();

        Flux::toast(variant: 'success', text: __('Nomor telepon berhasil diperbarui.'));
    }

    public function saveProfilePhoto(): void
    {
        $this->validate();

        if (! $this->photo) {
            return;
        }

        $user = auth()->user();
        $oldPath = $user->profile_photo_path;
        $newPath = $this->photo->store('profile-photos', 'public');

        $user->profile_photo_path = $newPath;
        $user->save();

        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        $this->reset('photo');

        Flux::toast(variant: 'success', text: __('Foto profil berhasil diperbarui.'));
    }

    public function cancelPhotoSelection(): void
    {
        $this->reset('photo');
        $this->resetValidation('photo');
    }

    public function removeProfilePhoto(): void
    {
        $user = auth()->user();
        $oldPath = $user->profile_photo_path;

        $user->profile_photo_path = null;
        $user->save();

        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        $this->reset('photo');

        Flux::toast(variant: 'success', text: __('Foto profil berhasil dihapus.'));
    }
}; ?>

<x-ui.page max-width="3xl" gap="6" x-data="{ removePhotoOpen: false }">
    <x-ui.page-header
        :title="__('Profil Pegawai')"
        :description="__('Kelola foto profil dan informasi kontak Anda. Data identitas dan kepegawaian dikelola oleh admin.')"
    />

    @php
        $user = auth()->user();
        $employee = $user->employee;
        $notSet = __('Belum diatur');

        $profilePhotoSrc = $photo?->isPreviewable()
            ? $photo->temporaryUrl()
            : $user->profilePhotoUrl();
    @endphp

    <x-ui.card as="section" aria-labelledby="profile-photo-heading" padding="p-5 sm:p-6" class="space-y-5">
        <flux:heading level="2" id="profile-photo-heading">{{ __('Foto profil') }}</flux:heading>

        <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
            @if ($profilePhotoSrc)
                <x-ui.photo-preview
                    :src="$profilePhotoSrc"
                    :alt="__('Foto profil')"
                    :title="__('Foto profil')"
                    :trigger-label="__('Perbesar foto profil')"
                    class="rounded-full"
                >
                    <x-ui.avatar
                        :src="$profilePhotoSrc"
                        :name="$user->name"
                        :initials="$user->initials()"
                        size="xl"
                        class="cursor-zoom-in"
                    />
                </x-ui.photo-preview>
            @else
                <x-ui.avatar
                    :name="$user->name"
                    :initials="$user->initials()"
                    size="xl"
                />
            @endif

            <div class="min-w-0 flex-1">
                <flux:heading level="3">{{ $user->name }}</flux:heading>
                <flux:text class="mt-1">{{ $user->email }}</flux:text>
            </div>
        </div>

        <form wire:submit="saveProfilePhoto" class="space-y-4">
            <x-ui.field
                name="photo"
                id="photo"
                :label="__('Foto profil')"
                :description="__('JPG, PNG, atau WEBP, maksimal 2 MB.')"
            >
                <div x-data class="flex flex-wrap items-center gap-3">
                    <input
                        x-ref="photoInput"
                        id="photo"
                        name="photo"
                        type="file"
                        wire:model="photo"
                        accept="image/jpeg,image/png,image/webp"
                        tabindex="-1"
                        class="sr-only"
                    />

                    <x-ui.button
                        type="button"
                        variant="outline"
                        size="sm"
                        x-on:click="$refs.photoInput.click()"
                    >
                        {{ __('Pilih file') }}
                    </x-ui.button>

                    @if ($photo)
                        <span class="min-w-0 truncate text-sm text-[var(--sanmal-text-secondary)]">
                            {{ $photo->getClientOriginalName() }}
                        </span>
                    @endif
                </div>
            </x-ui.field>

            <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:flex-wrap">
                @if ($photo)
                    <x-ui.button type="submit" variant="primary" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="photo,saveProfilePhoto">
                        {{ __('Simpan foto') }}
                    </x-ui.button>

                    <x-ui.button type="button" variant="outline" class="w-full sm:w-auto" wire:click="cancelPhotoSelection">
                        {{ __('Batal') }}
                    </x-ui.button>
                @endif

                @if ($user->profile_photo_path)
                    <x-ui.button type="button" variant="ghost" class="w-full sm:w-auto" x-on:click="removePhotoOpen = true">
                        {{ __('Hapus foto') }}
                    </x-ui.button>
                @endif
            </div>

            <flux:text wire:loading wire:target="photo" class="text-sm text-[var(--sanmal-text-muted)]">{{ __('Mengunggah foto...') }}</flux:text>
            <flux:text wire:loading wire:target="saveProfilePhoto" class="text-sm text-[var(--sanmal-text-muted)]">{{ __('Menyimpan foto...') }}</flux:text>
        </form>
    </x-ui.card>

    <x-ui.card as="section" aria-labelledby="personal-information-heading" padding="p-5 sm:p-6" class="space-y-5">
        <flux:heading level="2" id="personal-information-heading" size="lg">{{ __('Informasi pribadi') }}</flux:heading>

        @if ($employee)
            <form wire:submit="saveContactDetails" class="space-y-5">
                <x-ui.input
                    name="phone"
                    :label="__('Nomor telepon')"
                    wire:model="phone"
                    type="tel"
                    inputmode="tel"
                    autocomplete="tel"
                    :placeholder="__('Contoh: 081234567890')"
                    maxlength="30"
                    class:input="sanmal-control-text"
                />

                <dl class="grid gap-4 rounded-lg bg-sanmal-surface-secondary/50 p-4 dark:bg-sanmal-surface-secondary-dark/40 sm:grid-cols-2 sm:gap-5">
                    <x-ui.metadata-item :label="__('Nomor pegawai')">{{ $employee->employee_number ?: $notSet }}</x-ui.metadata-item>
                    <x-ui.metadata-item :label="__('Jabatan')">{{ $employee->positionLabel() ?? $employee->title?->name ?? $notSet }}</x-ui.metadata-item>
                    <x-ui.metadata-item :label="__('Status kepegawaian')">{{ $employee->employment_status?->label() ?: $notSet }}</x-ui.metadata-item>
                    <x-ui.metadata-item :label="__('Tanggal bergabung')">{{ $employee->joined_at?->format('d M Y') ?? $notSet }}</x-ui.metadata-item>
                </dl>

                <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:justify-end">
                    <x-ui.button type="submit" variant="primary" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="saveContactDetails">
                        {{ __('Simpan perubahan') }}
                    </x-ui.button>
                </div>
            </form>
        @else
            <flux:callout icon="information-circle" variant="info">
                {{ __('Akun ini belum terhubung dengan data kepegawaian. Data identitas dan kontak resmi dikelola admin; hubungi admin jika Anda perlu melengkapinya.') }}
            </flux:callout>
        @endif
    </x-ui.card>

    @if ($user->profile_photo_path)
        <x-ui.modal
            id="remove-profile-photo-dialog"
            :title="__('Hapus foto profil?')"
            model="removePhotoOpen"
            max-width="max-w-md"
        >
            <p class="text-sm text-[var(--sanmal-text-secondary)]">
                {{ __('Foto profil Anda akan dihapus dan tidak dapat dikembalikan.') }}
            </p>

            <x-slot:actions>
                <x-ui.button type="button" variant="outline" x-on:click="removePhotoOpen = false">
                    {{ __('Batal') }}
                </x-ui.button>
                <x-ui.button type="button" variant="danger" wire:click="removeProfilePhoto" x-on:click="removePhotoOpen = false">
                    {{ __('Hapus foto') }}
                </x-ui.button>
            </x-slot:actions>
        </x-ui.modal>
    @endif
</x-ui.page>
