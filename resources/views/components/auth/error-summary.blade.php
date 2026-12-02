@if ($errors->any())
    <div
        role="alert"
        {{ $attributes->class('flex items-start gap-3 rounded-xl border border-sanmal-danger/30 bg-sanmal-danger-surface px-4 py-3 text-sm text-[var(--sanmal-danger-text)]') }}
    >
        <flux:icon name="exclamation-triangle" class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        <div class="min-w-0 flex-1">
            <p class="font-semibold leading-snug">{{ __('Periksa kembali isian berikut:') }}</p>
            <ul class="mt-1 list-disc space-y-0.5 ps-4 text-xs leading-relaxed">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
