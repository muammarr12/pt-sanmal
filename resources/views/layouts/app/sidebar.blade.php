<!DOCTYPE html>
<html lang="id" @include('partials.html-attributes')>
    <head>
        @include('partials.head')
    </head>
    @php
    $employeeDialect = ($isEmployee ?? false) || request()->routeIs('my-dashboard', 'absensi', 'riwayat-absensi.*', 'permohonan.*', 'lembur.*', 'koreksi-absensi.*', 'profile.edit');
    $hasMobileDock = ($sidebarEmployee ?? null) !== null || $employeeDialect;
@endphp
    <body class="min-h-dvh bg-sanmal-surface-page dark:bg-sanmal-surface-page-dark dialect-{{ $employeeDialect ? 'employee' : 'admin' }} {{ $hasMobileDock ? 'pb-28 lg:pb-0' : '' }}">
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
                        x-on:click="window.sanmalTheme ? window.sanmalTheme.toggle() : ($flux.appearance = $flux.dark ? 'light' : 'dark')"
                        x-bind:aria-label="$flux.dark ? '{{ __('Ganti ke tema terang') }}' : '{{ __('Ganti ke tema gelap') }}'"
                        aria-label="{{ __('Ganti tema') }}"
                    >
                        <flux:icon name="sun" class="size-4.5" x-show="!$flux.dark" x-cloak />
                        <flux:icon name="moon" class="size-4.5" x-show="$flux.dark" x-cloak />
                    </x-ui.button>

                    <flux:sidebar.collapse class="!opacity-100 !static size-8 rounded-lg transition-all duration-150 hover:bg-black/5 dark:hover:bg-white/10 in-data-flux-sidebar-collapsed-desktop:!opacity-100 in-data-flux-sidebar-collapsed-desktop:!static in-data-flux-sidebar-collapsed-desktop:size-10 in-data-flux-sidebar-collapsed-desktop:rounded-xl" />
                </div>
            </flux:sidebar.header>

            <flux:sidebar.nav aria-label="{{ __('Navigasi utama') }}" @class(['flex-1', 'justify-between gap-0' => $isManager, 'gap-1' => ! $isManager, 'in-data-flux-sidebar-collapsed-desktop:gap-0'])>
                @if ($isManager)
                    <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('notifikasi.*') ? 'sanmal-sidebar-active' : '' }}" icon="bell" :href="route('notifikasi.index')" :current="request()->routeIs('notifikasi.*')" wire:navigate aria-label="{{ __('Lihat notifikasi (:count belum dibaca)', ['count' => $unreadSystemNotifications]) }}">
                        {{ __('Notifikasi') }}
                        @if ($unreadSystemNotifications > 0)
                            <span aria-hidden="true" class="ms-auto rounded-full bg-sanmal-brand-yellow px-1.5 text-xs font-medium text-sanmal-brand-blue-deep">{{ $unreadSystemNotifications }}</span>
                        @endif
                    </flux:sidebar.item>
                @endif
                <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('dashboard') ? 'sanmal-sidebar-active' : '' }}" icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                    {{ $isEmployee ? __('Beranda') : __('Dashboard') }}
                </flux:sidebar.item>
                @if ($isManager)
                    @if ($sidebarEmployee)
                        <x-ui.sidebar-section :heading="__('Aktivitas Saya')">
                            <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('my-dashboard') ? 'sanmal-sidebar-active' : '' }}" icon="user-circle" :href="route('my-dashboard')" :current="request()->routeIs('my-dashboard')" wire:navigate>
                                {{ __('Dashboard Pribadi') }}
                            </flux:sidebar.item>
                            <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('absensi') ? 'sanmal-sidebar-active' : '' }}" icon="clock" :href="route('absensi')" :current="request()->routeIs('absensi')" wire:navigate>
                                {{ __('Absensi') }}
                            </flux:sidebar.item>
                            <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('riwayat-absensi.*') ? 'sanmal-sidebar-active' : '' }}" icon="calendar" :href="route('riwayat-absensi.index')" :current="request()->routeIs('riwayat-absensi.*')" wire:navigate>
                                {{ __('Riwayat') }}
                            </flux:sidebar.item>
                            <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('permohonan.*') ? 'sanmal-sidebar-active' : '' }}"
                                icon="document-text"
                                :href="route('permohonan.index')"
                                :current="request()->routeIs('permohonan.*')"
                                :badge="$unseenRequestDecisions > 0 ? $unseenRequestDecisions : null"
                                wire:navigate
                            >
                                {{ __('Permohonan Saya') }}
                            </flux:sidebar.item>
                            <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('lembur.*') ? 'sanmal-sidebar-active' : '' }}" icon="bolt" :href="route('lembur.index') . '#riwayat-lembur'" :current="request()->routeIs('lembur.*')" wire:navigate>
                                {{ __('Lembur Saya') }}
                            </flux:sidebar.item>
                        </x-ui.sidebar-section>
                    @endif

                    <x-ui.sidebar-section :heading="__('Administrasi')">
                        <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('admin.rekap-harian*') ? 'sanmal-sidebar-active' : '' }}" icon="calendar-days" :href="route('admin.rekap-harian')" :current="request()->routeIs('admin.rekap-harian*')" wire:navigate>
                            {{ __('Rekap Harian') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('admin.kehadiran') ? 'sanmal-sidebar-active' : '' }}" icon="clipboard-document-check" :href="route('admin.kehadiran')" :current="request()->routeIs('admin.kehadiran')" wire:navigate>
                            {{ __('Kehadiran') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('admin.proyek.*') ? 'sanmal-sidebar-active' : '' }}" icon="briefcase" :href="route('admin.proyek.index')" :current="request()->routeIs('admin.proyek.*')" wire:navigate>
                            {{ __('Proyek') }}
                        </flux:sidebar.item>
                    </x-ui.sidebar-section>

                    <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('admin.pengajuan', 'admin.pengajuan.*') ? 'sanmal-sidebar-active' : '' }}" icon="inbox-stack" :href="route('admin.pengajuan')" :current="request()->routeIs('admin.pengajuan', 'admin.pengajuan.*')" wire:navigate>
                        {{ __('Pengajuan') }}
                    </flux:sidebar.item>

                    <x-ui.sidebar-section :heading="__('Data Master')">
                        <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('admin.klien.*', 'admin.lokasi.*') ? 'sanmal-sidebar-active' : '' }}" icon="building-office-2" :href="route('admin.klien.index')" :current="request()->routeIs('admin.klien.*', 'admin.lokasi.*')" wire:navigate>
                            {{ __('Klien') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('admin.pegawai.*') ? 'sanmal-sidebar-active' : '' }}" icon="users" :href="route('admin.pegawai.index')" :current="request()->routeIs('admin.pegawai.*')" wire:navigate>
                            {{ __('Pegawai') }}
                        </flux:sidebar.item>
                    </x-ui.sidebar-section>

                    <x-ui.sidebar-section :heading="__('Sistem')">
                        <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('admin.audit-log.*') ? 'sanmal-sidebar-active' : '' }}" icon="document-magnifying-glass" :href="route('admin.audit-log.index')" :current="request()->routeIs('admin.audit-log.*')" wire:navigate>
                            {{ __('Audit Log') }}
                        </flux:sidebar.item>
                    </x-ui.sidebar-section>
                @elseif ($sidebarEmployee)
                    <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('absensi') ? 'sanmal-sidebar-active' : '' }}" icon="clock" :href="route('absensi')" :current="request()->routeIs('absensi')" wire:navigate>
                        {{ __('Absensi') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('riwayat-absensi.*') ? 'sanmal-sidebar-active' : '' }}" icon="calendar" :href="route('riwayat-absensi.index')" :current="request()->routeIs('riwayat-absensi.*')" wire:navigate>
                        {{ __('Riwayat') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('permohonan.*') ? 'sanmal-sidebar-active' : '' }}"
                        icon="document-text"
                        :href="route('permohonan.index')"
                        :current="request()->routeIs('permohonan.*')"
                        :badge="$unseenRequestDecisions > 0 ? $unseenRequestDecisions : null"
                        wire:navigate
                    >
                        {{ __('Permohonan') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item class="sanmal-sidebar-item {{ request()->routeIs('lembur.*') ? 'sanmal-sidebar-active' : '' }}" icon="bolt" :href="route('lembur.index') . '#riwayat-lembur'" :current="request()->routeIs('lembur.*')" wire:navigate>
                        {{ __('Lembur') }}
                    </flux:sidebar.item>
                @endif
            </flux:sidebar.nav>

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :user="$sidebarUser" />
        </flux:sidebar>

        @if ($sidebarUser)
            <flux:header
                x-data="{
                    visible: true,
                    lastY: 0,
                    init() {
                        this.lastY = window.scrollY || 0;
                    },
                    onScroll() {
                        const y = Math.max(0, window.scrollY || 0);
                        if (y <= 16) {
                            this.visible = true;
                            this.lastY = y;
                            return;
                        }
                        const delta = y - this.lastY;
                        if (delta < -6) {
                            this.visible = true;
                            this.lastY = y;
                        } else if (delta > 10) {
                            this.visible = false;
                            this.lastY = y;
                        }
                    },
                }"
                x-on:scroll.window.passive="onScroll()"
                x-bind:class="visible ? 'translate-y-0' : '-translate-y-full'"
                class="sticky top-0 z-30 border-b border-sanmal-border bg-sanmal-surface-primary transition-transform duration-200 ease-out motion-reduce:transition-none dark:border-sanmal-border-dark dark:bg-sanmal-surface-primary-dark lg:hidden"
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
                        x-on:click="window.sanmalTheme ? window.sanmalTheme.toggle() : ($flux.appearance = $flux.dark ? 'light' : 'dark')"
                        x-bind:aria-label="$flux.dark ? '{{ __('Ganti ke tema terang') }}' : '{{ __('Ganti ke tema gelap') }}'"
                        aria-label="{{ __('Ganti tema') }}"
                    >
                        <flux:icon name="sun" class="size-5" x-show="!$flux.dark" x-cloak />
                        <flux:icon name="moon" class="size-5" x-show="$flux.dark" x-cloak />
                    </x-ui.button>
                    <x-ui.notification-dropdown
                        :notifications="$latestSystemNotifications"
                        :unread-count="$unreadSystemNotifications"
                        :total-count="$totalSystemNotifications"
                    />
                    <flux:dropdown position="bottom" align="end">
                        <flux:profile
                            circle
                            :initials="$sidebarUser->initials()"
                            :avatar="$sidebarUser->profilePhotoUrl()"
                            :chevron="false"
                        />
                        <flux:menu>
                            <div class="flex items-center gap-2.5 px-2 py-2 text-start text-sm">
                                <x-ui.avatar
                                    :name="$sidebarUser->name"
                                    :initials="$sidebarUser->initials()"
                                    :src="$sidebarUser->profilePhotoUrl()"
                                    size="sm"
                                />
                                <div class="grid min-w-0 flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ $sidebarUser->name }}</flux:heading>
                                    <flux:text class="truncate text-xs">{{ $sidebarUser->email }}</flux:text>
                                    <span class="mt-0.5 inline-flex w-fit items-center rounded-md bg-sanmal-brand-blue/10 px-1.5 py-0.5 text-[11px] font-semibold text-sanmal-brand-blue dark:bg-sanmal-brand-blue/25 dark:text-sanmal-brand-blue-light">
                                        {{ $sidebarUser->role?->label() ?? __('Pegawai') }}
                                    </span>
                                </div>
                            </div>
                            <flux:menu.separator />
                            <flux:menu.item :href="route('profile.edit')" icon="user-circle" wire:navigate>{{ __('Profil') }}</flux:menu.item>
                            <flux:menu.item :href="route('ekspor.index')" icon="arrow-down-tray" wire:navigate>{{ __('Pusat Unduhan') }}</flux:menu.item>
                            <flux:menu.item :href="route('security.edit')" icon="shield-check" wire:navigate>{{ __('Keamanan Akun') }}</flux:menu.item>
                            <flux:menu.separator />
                            <form method="POST" action="{{ route('logout') }}" class="w-full">
                                @csrf
                                <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full cursor-pointer text-sanmal-danger-text hover:bg-sanmal-danger-surface hover:text-sanmal-danger-text" data-test="logout-button">
                                    {{ __('Keluar') }}
                                </flux:menu.item>
                            </form>
                        </flux:menu>
                    </flux:dropdown>
                </div>
            </flux:header>
        @endif

        {{ $slot }}

        @if ($hasMobileDock)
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
