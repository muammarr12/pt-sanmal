<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    @php
    $employeeDialect = ($isEmployee ?? false) || request()->routeIs('my-dashboard', 'attendance', 'attendance-history.*', 'leave-requests.*', 'overtime-requests.*', 'attendance-corrections.*', 'profile.edit');
    $adminMobileShell = $isManager ?? false;
    $showEmployeeMobileDock = $employeeDialect && ! $adminMobileShell;
@endphp
    <body class="min-h-dvh w-full min-w-0 bg-sanmal-surface-page dark:bg-sanmal-surface-page-dark dialect-{{ $employeeDialect ? 'employee' : 'admin' }} {{ $showEmployeeMobileDock ? 'pb-28 lg:pb-0' : '' }}">
        <flux:sidebar
            sticky
            collapsible
            class="h-dvh min-h-dvh overflow-x-hidden overflow-y-auto bg-sanmal-surface-sidebar dark:bg-sanmal-surface-sidebar-dark no-scrollbar [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden !gap-2 !p-3 in-data-flux-sidebar-collapsed-desktop:!p-2 in-data-flux-sidebar-collapsed-desktop:!gap-1.5"
        >
            <flux:sidebar.header class="in-data-flux-sidebar-collapsed-desktop:justify-center in-data-flux-sidebar-collapsed-desktop:px-0">
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate class="in-data-flux-sidebar-collapsed-desktop:hidden" />

                <div class="flex items-center gap-1 in-data-flux-sidebar-collapsed-desktop:w-full in-data-flux-sidebar-collapsed-desktop:justify-center">
                    <x-ui.button
                        variant="ghost"
                        size="sm"
                        square
                        class="size-8 shrink-0 rounded-lg text-sanmal-text-sidebar transition-all duration-150 hover:bg-black/5 hover:text-sanmal-text-primary dark:text-sanmal-text-sidebar dark:hover:bg-white/10 dark:hover:text-white in-data-flux-sidebar-collapsed-desktop:hidden"
                        data-test="sidebar-theme-toggle"
                        x-on:click="$flux.appearance = $flux.dark ? 'light' : 'dark'"
                        x-bind:aria-label="$flux.dark ? '{{ __('Ganti ke tema terang') }}' : '{{ __('Ganti ke tema gelap') }}'"
                        aria-label="{{ __('Ganti tema') }}"
                    >
                        <flux:icon name="sun" class="size-4.5" x-show="!$flux.dark" x-cloak />
                        <flux:icon name="moon" class="size-4.5" x-show="$flux.dark" x-cloak />
                    </x-ui.button>

                    <flux:sidebar.collapse class="!opacity-100 !static size-8 rounded-lg transition-all duration-150 hover:bg-black/5 dark:hover:bg-white/10 in-data-flux-sidebar-collapsed-desktop:!opacity-100 in-data-flux-sidebar-collapsed-desktop:!static in-data-flux-sidebar-collapsed-desktop:size-10 in-data-flux-sidebar-collapsed-desktop:rounded-xl" />
                </div>
            </flux:sidebar.header>

            <flux:sidebar.nav aria-label="{{ __('Navigasi utama') }}" class="gap-1 in-data-flux-sidebar-collapsed-desktop:gap-0.5">
                @if ($isManager)
                    <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('notifications.*') ? 'sanmal-sidebar-active' : '' }}" icon="bell" :href="route('notifications.index')" :current="request()->routeIs('notifications.*')" wire:navigate aria-label="{{ __('Lihat notifikasi (:count belum dibaca)', ['count' => $unreadSystemNotifications]) }}">
                        {{ __('Notifikasi') }}
                        <span aria-hidden="true" class="ms-auto rounded-full bg-sanmal-brand-yellow px-1.5 text-xs text-sanmal-text-primary">{{ $unreadSystemNotifications }}</span>
                    </flux:sidebar.item>
                @endif
                <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('dashboard') ? 'sanmal-sidebar-active' : '' }}" icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                    {{ $isEmployee ? __('Beranda') : __('Dashboard') }}
                </flux:sidebar.item>
                @if ($isManager)
                    @if ($sidebarEmployee)
                        <x-ui.sidebar-section :heading="__('Aktivitas Saya')">
                            <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('my-dashboard') ? 'sanmal-sidebar-active' : '' }}" icon="home" :href="route('my-dashboard')" :current="request()->routeIs('my-dashboard')" wire:navigate>
                                {{ __('Dashboard Pribadi') }}
                            </flux:sidebar.item>
                            <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('attendance') ? 'sanmal-sidebar-active' : '' }}" icon="clock" :href="route('attendance')" :current="request()->routeIs('attendance')" wire:navigate>
                                {{ __('Absensi') }}
                            </flux:sidebar.item>
                            <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('attendance-history.*') ? 'sanmal-sidebar-active' : '' }}" icon="calendar" :href="route('attendance-history.index')" :current="request()->routeIs('attendance-history.*')" wire:navigate>
                                {{ __('Riwayat') }}
                            </flux:sidebar.item>
                            <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('leave-requests.*') ? 'sanmal-sidebar-active' : '' }}"
                                icon="clipboard-document-list"
                                :href="route('leave-requests.index')"
                                :current="request()->routeIs('leave-requests.*')"
                                :badge="$unseenRequestDecisions > 0 ? $unseenRequestDecisions : null"
                                wire:navigate
                            >
                                {{ __('Permohonan Saya') }}
                            </flux:sidebar.item>
                            <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('overtime-requests.*') ? 'sanmal-sidebar-active' : '' }}" icon="clock" :href="route('overtime-requests.index') . '#riwayat-lembur'" :current="request()->routeIs('overtime-requests.*')" wire:navigate>
                                {{ __('Lembur Saya') }}
                            </flux:sidebar.item>
                        </x-ui.sidebar-section>
                    @endif

                    <x-ui.sidebar-section :heading="__('Operasional')">
                        <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('admin.kehadiran') ? 'sanmal-sidebar-active' : '' }}" icon="clipboard-document-list" :href="route('admin.kehadiran')" :current="request()->routeIs('admin.kehadiran')" wire:navigate>
                            {{ __('Kehadiran') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('admin.daily-attendance*') ? 'sanmal-sidebar-active' : '' }}" icon="calendar-days" :href="route('admin.daily-attendance')" :current="request()->routeIs('admin.daily-attendance*')" wire:navigate>
                            {{ __('Rekap Harian') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('admin.projects.*') ? 'sanmal-sidebar-active' : '' }}" icon="briefcase" :href="route('admin.projects.index')" :current="request()->routeIs('admin.projects.*')" wire:navigate>
                            {{ __('Proyek') }}
                        </flux:sidebar.item>
                    </x-ui.sidebar-section>

                    <x-ui.sidebar-section :heading="__('Persetujuan')">
                        <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('admin.leave-requests.*') ? 'sanmal-sidebar-active' : '' }}" icon="calendar" :href="route('admin.leave-requests.index')" :current="request()->routeIs('admin.leave-requests.*')" wire:navigate>
                            {{ __('Izin & Cuti') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('admin.overtime-requests.*') ? 'sanmal-sidebar-active' : '' }}" icon="clock" :href="route('admin.overtime-requests.index')" :current="request()->routeIs('admin.overtime-requests.*')" wire:navigate>
                            {{ __('Lembur') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('admin.attendance-corrections.*') ? 'sanmal-sidebar-active' : '' }}" icon="document-check" :href="route('admin.attendance-corrections.index')" :current="request()->routeIs('admin.attendance-corrections.*')" wire:navigate>
                            {{ __('Koreksi') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('admin.password-reset-requests.*') ? 'sanmal-sidebar-active' : '' }}" icon="key" :href="route('admin.password-reset-requests.index')" :current="request()->routeIs('admin.password-reset-requests.*')" wire:navigate>
                            {{ __('Reset Password') }}
                        </flux:sidebar.item>
                    </x-ui.sidebar-section>

                    <x-ui.sidebar-section :heading="__('Data Master')">
                        <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('admin.clients.*', 'admin.locations.*') ? 'sanmal-sidebar-active' : '' }}" icon="building-office-2" :href="route('admin.clients.index')" :current="request()->routeIs('admin.clients.*', 'admin.locations.*')" wire:navigate>
                            {{ __('Klien') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('admin.employees.*') ? 'sanmal-sidebar-active' : '' }}" icon="users" :href="route('admin.employees.index')" :current="request()->routeIs('admin.employees.*')" wire:navigate>
                            {{ __('Pegawai') }}
                        </flux:sidebar.item>
                    </x-ui.sidebar-section>

                    <x-ui.sidebar-section :heading="__('Sistem')">
                        <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('admin.audit-logs.*') ? 'sanmal-sidebar-active' : '' }}" icon="clipboard-document-list" :href="route('admin.audit-logs.index')" :current="request()->routeIs('admin.audit-logs.*')" wire:navigate>
                            {{ __('Audit Log') }}
                        </flux:sidebar.item>
                    </x-ui.sidebar-section>
                @elseif ($sidebarEmployee)
                    <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('attendance') ? 'sanmal-sidebar-active' : '' }}" icon="clock" :href="route('attendance')" :current="request()->routeIs('attendance')" wire:navigate>
                        {{ __('Absensi') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('attendance-history.*') ? 'sanmal-sidebar-active' : '' }}" icon="calendar" :href="route('attendance-history.index')" :current="request()->routeIs('attendance-history.*')" wire:navigate>
                        {{ __('Riwayat') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('leave-requests.*') ? 'sanmal-sidebar-active' : '' }}"
                        icon="clipboard-document-list"
                        :href="route('leave-requests.index')"
                        :current="request()->routeIs('leave-requests.*')"
                        :badge="$unseenRequestDecisions > 0 ? $unseenRequestDecisions : null"
                        wire:navigate
                    >
                        {{ __('Permohonan') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('overtime-requests.*') ? 'sanmal-sidebar-active' : '' }}" icon="clock" :href="route('overtime-requests.index') . '#riwayat-lembur'" :current="request()->routeIs('overtime-requests.*')" wire:navigate>
                        {{ __('Lembur') }}
                    </flux:sidebar.item>
                @endif
            </flux:sidebar.nav>

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :user="$sidebarUser" />
        </flux:sidebar>

        @if ($sidebarUser)
            <div class="w-full min-w-0 {{ $adminMobileShell ? 'relative z-30 lg:hidden' : '' }}">
                <flux:header
                    x-data="{{ $adminMobileShell ? 'adminMobileHeader' : '{ hidden: false }' }}"
                    x-bind:class="{ '-translate-y-full': hidden, 'translate-y-0': !hidden }"
                    x-bind:inert="hidden"
                    x-bind:aria-hidden="hidden.toString()"
                    data-test="{{ $adminMobileShell ? 'admin-mobile-header' : '' }}"
                    class="w-full min-w-0 border-b border-sanmal-border bg-sanmal-surface-primary dark:border-sanmal-border-dark dark:bg-sanmal-surface-primary-dark lg:hidden {{ $adminMobileShell ? 'fixed inset-x-0 top-0 z-30 h-16 transform transition-transform duration-200 ease-out motion-reduce:transition-none' : '' }}"
                >
                <flux:sidebar.toggle class="lg:hidden min-h-11" icon="bars-2" inset="left" />
                <x-app-logo href="{{ route('dashboard') }}" wire:navigate />
                <flux:spacer />
                <div class="flex shrink-0 items-center gap-1">
                    <x-ui.button
                        variant="ghost"
                        size="sm"
                        square
                        class="shrink-0"
                        data-test="mobile-theme-toggle"
                        x-on:click="$flux.appearance = $flux.dark ? 'light' : 'dark'"
                        x-bind:aria-label="$flux.dark ? '{{ __('Ganti ke tema terang') }}' : '{{ __('Ganti ke tema gelap') }}'"
                        aria-label="{{ __('Ganti tema') }}"
                    >
                        <flux:icon name="sun" class="size-5" x-show="!$flux.dark" x-cloak />
                        <flux:icon name="moon" class="size-5" x-show="$flux.dark" x-cloak />
                    </x-ui.button>
                    <flux:dropdown position="bottom" align="start">
                        <flux:profile
                            :initials="$sidebarUser->initials()"
                            :avatar="$sidebarUser->profilePhotoUrl()"
                            :chevron="false"
                            class="rounded-full [&_img]:rounded-full"
                        />
                        <flux:menu>
                            @if ($isManager)
                                <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                    <x-ui.avatar :name="$sidebarUser->name" :initials="$sidebarUser->initials()" size="sm" />
                                    <div class="grid flex-1 text-start text-sm leading-tight">
                                        <flux:heading class="truncate">{{ $sidebarUser->name }}</flux:heading>
                                        <flux:text class="truncate">{{ $sidebarUser->email }}</flux:text>
                                    </div>
                                </div>
                                <flux:menu.separator />
                            @endif
                            <flux:menu.item :href="route('profile.edit')" icon="user-circle" wire:navigate>{{ __('Profil') }}</flux:menu.item>
                            <flux:menu.item :href="route('security.edit')" icon="shield-check" wire:navigate>{{ __('Keamanan Akun') }}</flux:menu.item>
                            <flux:menu.separator />
                            <form method="POST" action="{{ route('logout') }}" class="w-full">
                                @csrf
                                <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full cursor-pointer" data-test="logout-button">
                                    {{ __('Log out') }}
                                </flux:menu.item>
                            </form>
                        </flux:menu>
                    </flux:dropdown>
                    <x-ui.notification-dropdown
                        :notifications="$latestSystemNotifications"
                        :unread-count="$unreadSystemNotifications"
                    />
                </div>
                </flux:header>
                @if ($adminMobileShell)
                    <div aria-hidden="true" class="h-16"></div>
                @endif
            </div>
        @endif

        {{ $slot }}

        @if ($showEmployeeMobileDock)
            <x-ui.mobile-nav :unread-decisions="$unseenRequestDecisions ?? 0" />
        @endif

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
