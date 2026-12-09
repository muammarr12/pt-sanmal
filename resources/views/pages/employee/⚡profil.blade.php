<?php

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use App\Notifications\AccountSecurityNotification;
use App\Support\Mail\MailDateTime;
use Flux\Flux;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Profil Pegawai')] class extends Component {
    use WithFileUploads;

    public string $phone = '';
    public string $bankAccountNumber = '';

    #[Validate('nullable|image|mimes:jpg,jpeg,png,webp|max:2048')]
    public $photo = null;

    #[Validate('nullable|file|mimes:pdf,jpg,jpeg,png|max:5120')]
    public $ktpDocument = null;

    #[Validate('nullable|file|mimes:pdf,jpg,jpeg,png|max:5120')]
    public $npwpDocument = null;

    public function mount(): void
    {
        $employee = auth()->user()->employee;
        $this->phone = $employee?->phone ?? '';
        $this->bankAccountNumber = $employee?->bank_account_number ?? '';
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

    public function savePersonalData(): void
    {
        $validated = $this->validate([
            'bankAccountNumber' => ['nullable', 'regex:/^[0-9]{6,30}$/'],
            'ktpDocument' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'npwpDocument' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'bankAccountNumber.regex' => __('Nomor rekening harus terdiri dari 6–30 angka.'),
            'ktpDocument.mimes' => __('KTP harus berupa PDF, JPG, atau PNG.'),
            'npwpDocument.mimes' => __('NPWP harus berupa PDF, JPG, atau PNG.'),
            'ktpDocument.max' => __('Ukuran file KTP maksimal 5 MB.'),
            'npwpDocument.max' => __('Ukuran file NPWP maksimal 5 MB.'),
        ]);

        $employee = auth()->user()->employee;
        abort_unless($employee instanceof Employee, 404);

        $uploads = [
            'ktpDocument' => 'ktp_document_path',
            'npwpDocument' => 'npwp_document_path',
        ];
        $oldPaths = [];
        $newPaths = [];

        $oldBankAccountNumber = $employee->bank_account_number;
        $newBankAccountNumber = $validated['bankAccountNumber'] ?: null;

        try {
            foreach ($uploads as $property => $column) {
                $file = $this->{$property};
                if ($file === null) {
                    continue;
                }

                $path = $file->store('employee-documents/'.$employee->id, 'local');
                if (! is_string($path)) {
                    throw new \RuntimeException('Berkas dokumen pegawai gagal disimpan.');
                }

                $oldPaths[$column] = $employee->{$column};
                $newPaths[$column] = $path;
            }

            $employee->bank_account_number = $newBankAccountNumber;
            foreach ($newPaths as $column => $path) {
                $employee->{$column} = $path;
            }
            $employee->save();
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete(array_values($newPaths));
            throw $exception;
        }

        $this->recordPersonalDataAudit($employee, $oldBankAccountNumber, $newBankAccountNumber, $oldPaths, $newPaths);

        foreach ($oldPaths as $column => $path) {
            if (is_string($path) && $path !== $newPaths[$column]) {
                Storage::disk('local')->delete($path);
            }
        }

        if ($oldBankAccountNumber !== $newBankAccountNumber) {
            $this->notifyBankAccountChange($employee, $newBankAccountNumber);
        }

        $this->reset('ktpDocument', 'npwpDocument');
        Flux::toast(variant: 'success', text: __('Data pribadi berhasil diperbarui.'));
    }

    /**
     * Catat perubahan data pribadi tanpa menyimpan nomor rekening atau isi dokumen mentah.
     *
     * @param  array<string, string|null>  $oldPaths
     * @param  array<string, string>  $newPaths
     */
    private function recordPersonalDataAudit(
        Employee $employee,
        ?string $oldBankAccountNumber,
        ?string $newBankAccountNumber,
        array $oldPaths,
        array $newPaths,
    ): void {
        $oldValues = [];
        $newValues = [];

        if ($oldBankAccountNumber !== $newBankAccountNumber) {
            $oldValues['bank_account_number'] = $oldBankAccountNumber === null ? null : 'changed';
            $newValues['bank_account_number'] = $newBankAccountNumber === null ? null : 'changed';

            if ($oldBankAccountNumber !== null) {
                $oldValues['bank_account_number_last4'] = substr($oldBankAccountNumber, -4);
            }

            if ($newBankAccountNumber !== null) {
                $newValues['bank_account_number_last4'] = substr($newBankAccountNumber, -4);
            }
        }

        $documentLabels = [
            'ktp_document_path' => 'ktp_document',
            'npwp_document_path' => 'npwp_document',
        ];

        foreach ($newPaths as $column => $path) {
            $newValues[$documentLabels[$column]] = is_string($oldPaths[$column] ?? null) ? 'replaced' : 'uploaded';
        }

        if ($newValues === []) {
            return;
        }

        AuditLog::record(
            auditable: $employee,
            action: 'employee.personal_data_updated',
            oldValues: $oldValues === [] ? null : $oldValues,
            newValues: $newValues,
        );
    }

    private function notifyBankAccountChange(Employee $employee, ?string $newBankAccountNumber): void
    {
        $occurredAt = MailDateTime::format(now());
        $last4 = $newBankAccountNumber === null ? null : substr($newBankAccountNumber, -4);

        $this->sendAccountSecurityNotification($employee->user, new AccountSecurityNotification(
            subject: 'Nomor rekening Anda diperbarui',
            message: $last4 === null
                ? 'Nomor rekening Anda telah dihapus dari profil.'
                : "Nomor rekening Anda yang berakhiran {$last4} telah diperbarui.",
            recipientName: $employee->user->name,
            occurredAt: $occurredAt,
        ));

        User::query()
            ->whereIn('role', [UserRole::Admin, UserRole::Superadmin])
            ->where('is_active', true)
            ->where('id', '!=', $employee->user_id)
            ->get()
            ->each(function (User $admin) use ($employee, $last4, $occurredAt): void {
                $this->sendAccountSecurityNotification($admin, new AccountSecurityNotification(
                    subject: 'Perubahan nomor rekening pegawai',
                    message: 'Pegawai '.$employee->user->name.' memperbarui nomor rekening'
                        .($last4 === null ? '' : " yang berakhiran {$last4}")
                        .'.',
                    recipientName: $admin->name,
                    occurredAt: $occurredAt,
                    closingLine: 'Perubahan ini juga dicatat dalam audit log.',
                ));
            });
    }

    private function sendAccountSecurityNotification(User $recipient, AccountSecurityNotification $notification): void
    {
        try {
            $recipient->notify($notification);
        } catch (\Throwable $exception) {
            report($exception);
            Log::warning('Bank account change security notification could not be sent.', [
                'user_id' => $recipient->id,
                'exception' => $exception::class,
            ]);
        }
    }

    public function saveProfilePhoto(): void
    {
        $this->validate();

        if (! $this->photo) {
            return;
        }

        $user = auth()->user();
        $oldPath = $user->profile_photo_path;
        $newPath = $this->photo->store('profile-photos', 'local');

        if (! is_string($newPath) || ! Storage::disk('local')->exists($newPath)) {
            throw new \RuntimeException('Foto profil gagal disimpan.');
        }

        $user->profile_photo_path = $newPath;
        $user->save();

        if ($oldPath) {
            Storage::disk('local')->delete($oldPath);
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
            Storage::disk('local')->delete($oldPath);
        }

        $this->reset('photo');

        Flux::toast(variant: 'success', text: __('Foto profil berhasil dihapus.'));
    }
}; ?>

<x-ui.page max-width="3xl" gap="6" x-data="{ removePhotoOpen: false }">
    <x-ui.page-header
        :title="__('Profil Pegawai')"
        :description="__('Kelola foto profil, informasi kontak, dokumen identitas, dan nomor rekening Anda.')"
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
                    <x-ui.metadata-item :label="__('Jabatan')">{{ $employee->positionLabel() ?? $notSet }}</x-ui.metadata-item>
                    <x-ui.metadata-item :label="__('Status kepegawaian')">{{ $employee->employment_status?->label() ?: $notSet }}</x-ui.metadata-item>
                    <x-ui.metadata-item :label="__('Tanggal bergabung')">{{ \App\Support\DisplayDateTime::date($employee->joined_at, full: true) ?? $notSet }}</x-ui.metadata-item>
                </dl>

                <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:justify-end">
                    <x-ui.button type="submit" variant="primary" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="saveContactDetails">
                        {{ __('Simpan perubahan') }}
                    </x-ui.button>
                </div>
            </form>
        @else
            <flux:callout icon="information-circle" variant="info">
                {{ __('Akun ini belum terhubung dengan data kepegawaian. Hubungi admin untuk memperbarui data pegawai.') }}
            </flux:callout>
        @endif
    </x-ui.card>

    @if ($employee)
        <x-ui.card as="section" aria-labelledby="sensitive-information-heading" padding="p-5 sm:p-6" class="space-y-5">
            <div class="space-y-1">
                <flux:heading level="2" id="sensitive-information-heading" size="lg">{{ __('Dokumen identitas & rekening') }}</flux:heading>
                <flux:text>{{ __('Berkas disimpan secara privat. Nomor rekening akan disertakan pada export daftar pegawai admin.') }}</flux:text>
            </div>

            <form wire:submit="savePersonalData" class="space-y-5">
                <x-ui.input
                    name="bankAccountNumber"
                    :label="__('Nomor rekening')"
                    wire:model="bankAccountNumber"
                    type="text"
                    inputmode="numeric"
                    autocomplete="off"
                    maxlength="30"
                    :placeholder="__('Masukkan nomor rekening')"
                    class:input="sanmal-control-text"
                />

                @foreach ([['ktpDocument', 'ktp_document_path', 'ktp', 'KTP'], ['npwpDocument', 'npwp_document_path', 'npwp', 'NPWP']] as [$property, $column, $type, $label])
                    <x-ui.field
                        :name="$property"
                        :label="__('Dokumen :label', ['label' => $label])"
                        :description="__('PDF, JPG, atau PNG. Maksimal 5 MB.')"
                    >
                        <input
                            :id="$property"
                            :name="$property"
                            type="file"
                            wire:model="{{ $property }}"
                            accept=".pdf,.jpg,.jpeg,.png"
                            class="block w-full text-sm text-[var(--sanmal-text-secondary)] file:mr-3 file:rounded-md file:border file:border-[var(--sanmal-border)] file:bg-[var(--sanmal-surface)] file:px-3 file:py-2 file:text-sm file:font-medium file:text-[var(--sanmal-text-primary)]"
                        />
                    </x-ui.field>

                    @if ($employee->{$column})
                        <p class="-mt-3 text-sm text-[var(--sanmal-text-secondary)]">
                            {{ __('Dokumen :label sudah tersimpan.', ['label' => $label]) }}
                            <a class="font-medium underline underline-offset-4" href="{{ route('profile.document.download', ['employee' => $employee, 'type' => $type]) }}">{{ __('Unduh') }}</a>
                        </p>
                    @endif
                @endforeach

                <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:justify-end">
                    <x-ui.button type="submit" variant="primary" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="savePersonalData,ktpDocument,npwpDocument">
                        {{ __('Simpan data pribadi') }}
                    </x-ui.button>
                </div>

                <flux:text wire:loading wire:target="ktpDocument,npwpDocument" class="text-sm text-[var(--sanmal-text-muted)]">{{ __('Mengunggah dokumen...') }}</flux:text>
                <flux:text wire:loading wire:target="savePersonalData" class="text-sm text-[var(--sanmal-text-muted)]">{{ __('Menyimpan data pribadi...') }}</flux:text>
            </form>
        </x-ui.card>
    @endif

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
