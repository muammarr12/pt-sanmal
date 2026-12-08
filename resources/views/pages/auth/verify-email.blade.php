<x-layouts::auth :title="__('Verifikasi email')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Verifikasi alamat email')"
            :description="__('Konfirmasi alamat email yang terhubung ke akun SanMal Anda.')"
        />

        @if (auth()->check())
            <x-auth.identity-badge
                :name="auth()->user()->name"
                :email="auth()->user()->email"
                :code="auth()->user()->employee?->employee_number"
                :avatar="auth()->user()->profilePhotoUrl()"
            />
        @endif

        @if (session('status') == 'verification-link-sent')
            <flux:callout variant="success" icon="check-circle">
                <flux:callout.heading>{{ __('Tautan verifikasi terkirim') }}</flux:callout.heading>
                <flux:callout.text>{{ __('Periksa kotak masuk email Anda dan buka tautan untuk menyelesaikan verifikasi.') }}</flux:callout.text>
            </flux:callout>
        @elseif ($errors->has('email'))
            <flux:callout variant="danger" icon="exclamation-triangle" role="alert">
                <flux:callout.heading>{{ __('Tautan verifikasi gagal dikirim') }}</flux:callout.heading>
                <flux:callout.text>{{ $errors->first('email') }}</flux:callout.text>
            </flux:callout>
        @else
            <flux:callout variant="info" icon="envelope">
                <flux:callout.heading>{{ __('Email belum diverifikasi') }}</flux:callout.heading>
                <flux:callout.text>{{ __('Kirim tautan verifikasi, lalu buka tautan yang kami kirim ke email Anda.') }}</flux:callout.text>
            </flux:callout>
        @endif

        <x-auth.card class="space-y-3">
            <form
                method="POST"
                action="{{ route('verification.send') }}"
                x-data="authForm()"
                x-on:submit="handleSubmit()"
            >
                @csrf
                <x-ui.button
                    type="submit"
                    variant="primary"
                    class="w-full min-h-12 text-base font-semibold"
                    x-bind:disabled="submitting"
                >
                    <span x-show="!submitting">{{ __('Kirim ulang tautan verifikasi') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('Mengirim tautan…') }}</span>
                </x-ui.button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-ui.button type="submit" variant="ghost" class="w-full min-h-12" data-test="logout-button">
                    {{ __('Keluar') }}
                </x-ui.button>
            </form>
        </x-auth.card>
    </div>
</x-layouts::auth>
