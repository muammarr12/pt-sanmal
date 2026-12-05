@if (session()->has('status'))
    <flux:callout variant="success" icon="check-circle" role="status" class="w-full">
        <flux:callout.text>{{ session('status') }}</flux:callout.text>
    </flux:callout>
@endif

@if ($errors->any())
    <flux:callout variant="danger" icon="exclamation-triangle" role="alert" class="w-full">
        <flux:callout.heading>{{ __('Periksa kembali isian berikut sebelum menyimpan:') }}</flux:callout.heading>
        <flux:callout.text>
            <ul class="mt-1 list-disc space-y-0.5 ps-5 text-xs leading-relaxed">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </flux:callout.text>
    </flux:callout>
@endif
