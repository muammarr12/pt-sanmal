@if (session()->has('status'))
    <flux:callout variant="success" icon="check-circle" class="w-full">
        {{ session('status') }}
    </flux:callout>
@endif

@if ($errors->any())
    <flux:callout variant="danger" icon="exclamation-triangle" class="w-full">
        <ul class="space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </flux:callout>
@endif
