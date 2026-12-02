@props([
    'user' => null,
])

@php
    $user = $user ?? auth()->user();
@endphp

@if ($user)
    <div class="border-t border-white/12 pt-3 pb-2 in-data-flux-sidebar-collapsed-desktop:pb-0">
        <flux:dropdown position="top" align="start" class="w-full">
            <button
                type="button"
                data-test="sidebar-menu-button"
                class="group flex w-full items-center gap-3 rounded-lg border border-white/15 bg-white/10 p-1.5 text-start transition-colors duration-150 hover:bg-white/15 focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--sanmal-focus)] in-data-flux-sidebar-collapsed-desktop:mx-auto in-data-flux-sidebar-collapsed-desktop:!h-10 in-data-flux-sidebar-collapsed-desktop:!w-10 in-data-flux-sidebar-collapsed-desktop:shrink-0 in-data-flux-sidebar-collapsed-desktop:my-1 in-data-flux-sidebar-collapsed-desktop:justify-center in-data-flux-sidebar-collapsed-desktop:rounded-full in-data-flux-sidebar-collapsed-desktop:border-none in-data-flux-sidebar-collapsed-desktop:bg-transparent in-data-flux-sidebar-collapsed-desktop:p-0 in-data-flux-sidebar-collapsed-desktop:hover:bg-white/10"
                aria-label="{{ __('Menu pengguna: :name', ['name' => $user->name]) }}"
            >
                <div class="relative ms-0 flex size-8 shrink-0 items-center justify-center">
                    <x-ui.avatar
                        :name="$user->name"
                        :initials="$user->initials()"
                        :src="$user->profilePhotoUrl()"
                        size="sm"
                        class="ring-1 ring-white/20 in-data-flux-sidebar-collapsed-desktop:ring-0"
                    />
                    <span class="absolute -bottom-0.5 -right-0.5 size-2.5 rounded-full bg-emerald-500 ring-2 ring-sanmal-brand-blue-deep dark:ring-sanmal-surface-sidebar-dark" aria-hidden="true"></span>
                </div>

                <div class="min-w-0 flex-1 in-data-flux-sidebar-collapsed-desktop:hidden">
                    <div class="flex items-center justify-between gap-1">
                        <p class="truncate text-xs font-semibold text-white">{{ $user->name }}</p>
                        <flux:icon name="chevron-up-down" variant="micro" class="size-3.5 shrink-0 text-sanmal-text-sidebar-muted transition-colors group-hover:text-white" />
                    </div>
                    <div class="mt-0.5 flex items-center gap-1.5">
                        <span class="inline-flex items-center rounded-md border border-white/15 bg-white/10 px-1.5 py-0.5 text-xs font-semibold uppercase tracking-wider text-sanmal-text-sidebar">
                            {{ $user->role === \App\Enums\UserRole::Admin ? __('Administrator') : __('Pegawai') }}
                        </span>
                        <p class="truncate font-mono text-xs text-sanmal-text-sidebar-muted">{{ $user->email }}</p>
                    </div>
                </div>
            </button>

            <flux:menu class="w-64 rounded-xl shadow-2xl backdrop-blur-sm">
                <div class="flex items-center gap-3 p-3">
                    <x-ui.avatar
                        :name="$user->name"
                        :initials="$user->initials()"
                        :src="$user->profilePhotoUrl()"
                        size="md"
                    />
                    <div class="grid min-w-0 flex-1 leading-tight">
                        <p class="truncate text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ $user->name }}</p>
                        <p class="truncate font-mono text-xs text-[var(--sanmal-text-muted)]">{{ $user->email }}</p>
                        <div class="mt-1">
                            <span class="inline-flex items-center rounded-md bg-sanmal-brand-blue/10 px-1.5 py-0.5 text-xs font-semibold text-sanmal-brand-blue dark:bg-sanmal-brand-blue/25 dark:text-sanmal-brand-blue-light">
                                {{ $user->role === \App\Enums\UserRole::Admin ? __('Administrator') : __('Pegawai SanMal') }}
                            </span>
                        </div>
                    </div>
                </div>
                <flux:menu.separator />
                <flux:menu.item :href="route('profile.edit')" icon="user-circle" wire:navigate>
                    {{ __('Profil') }}
                </flux:menu.item>
                <flux:menu.item :href="route('ekspor.index')" icon="arrow-down-tray" wire:navigate>
                    {{ __('Pusat Unduhan') }}
                </flux:menu.item>
                <flux:menu.item :href="route('security.edit')" icon="shield-check" wire:navigate>
                    {{ __('Keamanan Akun') }}
                </flux:menu.item>
                <flux:menu.separator />
                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <flux:menu.item
                        as="button"
                        type="submit"
                        icon="arrow-right-start-on-rectangle"
                        class="w-full cursor-pointer text-sanmal-danger-text hover:bg-sanmal-danger-surface hover:text-sanmal-danger-text"
                        data-test="logout-button"
                    >
                        {{ __('Log out') }}
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </div>
@endif
