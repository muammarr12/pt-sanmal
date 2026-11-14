@props([
    'count' => null,
])

@php
    $dialogId = 'notification-clear-'.\Illuminate\Support\Str::uuid();
@endphp

<div
    x-data="{ confirmOpen: false, submitting: false }"
    x-effect="if (confirmOpen) { $nextTick(() => $refs.cancelClear?.focus()) }"
    {{ $attributes->class(['inline-flex shrink-0']) }}
>
    <x-ui.button
        type="button"
        variant="ghost"
        icon="trash"
        class="!size-10 !min-h-10 !min-w-10 !shrink-0 !rounded-full !border-transparent !bg-sanmal-danger/10 !p-0 !text-sanmal-danger transition-colors [&.sanmal-button-ghost:hover]:!bg-sanmal-danger/15 [&.sanmal-button-ghost:hover]:!text-sanmal-danger [&.sanmal-button-ghost:active]:!bg-sanmal-danger/20 [&_svg]:!size-4"
        aria-label="{{ __('Hapus semua notifikasi') }}"
        title="{{ __('Hapus semua notifikasi') }}"
        x-on:click="confirmOpen = true"
    />

    <x-ui.modal
        :id="$dialogId"
        :title="__('Hapus semua notifikasi?')"
        model="confirmOpen"
        :describedby="$dialogId.'-description'"
        :dismissible-backdrop="false"
    >
        <div class="space-y-2 text-sm leading-relaxed text-sanmal-text-secondary">
            <p id="{{ $dialogId }}-description">
                @if ($count !== null)
                    {{ __('Anda akan menghapus :count notifikasi dari inbox akun ini secara permanen. Tindakan ini tidak dapat dibatalkan.', ['count' => number_format($count)]) }}
                @else
                    {{ __('Semua notifikasi yang tersimpan di inbox akun ini akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.') }}
                @endif
            </p>
            <p>
                {{ __('Riwayat absensi, pengajuan, jadwal, dan data operasional lainnya tidak akan terhapus.') }}
            </p>
        </div>

        <x-slot:actions>
            <x-ui.button
                type="button"
                variant="outline"
                class="shrink-0 whitespace-nowrap"
                x-ref="cancelClear"
                x-on:click="confirmOpen = false"
            >
                {{ __('Batal') }}
            </x-ui.button>
            <form
                class="shrink-0"
                method="POST"
                action="{{ route('notifications.destroy-all') }}"
                x-on:submit="submitting = true"
            >
                @csrf
                @method('DELETE')
                <x-ui.button type="submit" variant="danger" icon="trash" class="min-w-[9rem] shrink-0 justify-center whitespace-nowrap" x-bind:disabled="submitting" x-bind:aria-busy="submitting.toString()">
                    <span x-show="! submitting">{{ __('Hapus semua') }}</span>
                    <span x-cloak x-show="submitting">{{ __('Menghapus...') }}</span>
                </x-ui.button>
            </form>
        </x-slot:actions>
    </x-ui.modal>
</div>
