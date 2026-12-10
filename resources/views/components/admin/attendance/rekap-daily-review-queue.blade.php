@props([
    'items',
    'activeMonthLabel',
    'search' => '',
    'headerClass' => '',
    'variant' => 'desktop',
])

@php
    use App\Enums\DailyAttendanceStatus;
    use Carbon\CarbonImmutable;
@endphp

@if ($variant === 'desktop')
    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-sanmal-warning-border bg-sanmal-warning-surface/40 px-4 py-2.5 text-xs sm:px-5 lg:border-t-0 {{ $items->count() > 0 ? 'lg:border-b' : 'border-b' }}">
        <p class="font-medium text-sanmal-text-primary">
            {{ __('Menampilkan') }}
            <strong class="sanmal-numeric text-sanmal-warning-text">{{ number_format($items->count()) }}</strong>
            {{ __('catatan perlu ditinjau sepanjang :month.', ['month' => $activeMonthLabel]) }}
        </p>
        <button
            type="button"
            x-on:click="$wire.toggleMonthlyNeedsReviewFilter()"
            class="sanmal-link shrink-0 font-semibold"
        >
            {{ __('Kembali ke rekap tanggal terpilih') }}
        </button>
    </div>

    @if ($items->count() > 0)
        <div class="hidden overflow-x-auto lg:block" role="region" aria-label="{{ __('Daftar catatan perlu ditinjau bulan ini') }}" tabindex="0">
            <table aria-label="{{ __('Daftar catatan perlu ditinjau bulan ini') }}" class="sanmal-table w-full min-w-0 border-collapse text-left text-sm">
                <thead class="bg-sanmal-surface-secondary/40 dark:bg-sanmal-surface-secondary-dark/40">
                    <tr>
                        <th scope="col" class="whitespace-nowrap {{ $headerClass }}">{{ __('Pegawai') }}</th>
                        <th scope="col" class="whitespace-nowrap {{ $headerClass }}">{{ __('Tanggal') }}</th>
                        <th scope="col" class="{{ $headerClass }}">{{ __('Status & Alasan') }}</th>
                        <th scope="col" class="whitespace-nowrap text-right {{ $headerClass }}">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sanmal-border/60 dark:divide-sanmal-border-dark/40">
                    @foreach ($items as $reviewItem)
                        @php
                            $qEmployee = $reviewItem['employee'];
                            $qName = $qEmployee->user?->name ?? 'Pegawai #'.$qEmployee->id;
                            $qDateLabel = CarbonImmutable::parse($reviewItem['date'])->locale('id')->translatedFormat('d M Y');
                        @endphp
                        <tr wire:key="monthly-review-desktop-{{ $qEmployee->id }}-{{ $reviewItem['date'] }}" class="align-middle transition-colors duration-150 hover:bg-sanmal-surface-secondary/60 dark:hover:bg-sanmal-surface-elevated-dark/60">
                            <th scope="row" class="px-3 first:!ps-5 py-3.5 font-medium">
                                <div class="flex min-w-0 items-center gap-3">
                                    <x-ui.avatar :name="$qName" size="sm" />
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-sanmal-text-primary">{{ $qName }}</p>
                                        <p class="text-xs text-sanmal-text-muted">{{ __('ID Pegawai:') }} <span class="tabular-nums">{{ $qEmployee->employee_number ?? $qEmployee->id }}</span></p>
                                    </div>
                                </div>
                            </th>
                            <td class="whitespace-nowrap px-3 py-3.5 font-mono text-sm tabular-nums text-sanmal-text-primary">
                                {{ $qDateLabel }}
                            </td>
                            <td class="px-3 py-3.5">
                                <x-ui.status-badge :status="DailyAttendanceStatus::NeedsReview" size="sm" />
                                @if (filled($reviewItem['reason']))
                                    <p class="mt-1 max-w-md text-xs text-sanmal-text-secondary">{{ $reviewItem['reason'] }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 last:!pe-5 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <x-ui.button type="button" variant="outline" size="sm" wire:click="openMonthlyFor({{ $qEmployee->id }})">
                                        {{ __('1 Bulan') }}
                                    </x-ui.button>
                                    <x-ui.button type="button" variant="primary" size="sm" wire:click="jumpToReview('{{ $reviewItem['date'] }}')">
                                        {{ __('Tinjau') }}
                                    </x-ui.button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="px-4 py-6 sm:px-5">
            <x-ui.empty-state dashed class="w-full">
                @if ($search !== '')
                    {{ __('Tidak ada catatan perlu ditinjau yang sesuai dengan pencarian.') }}
                @else
                    {{ __('Tidak ada catatan perlu ditinjau sepanjang :month.', ['month' => $activeMonthLabel]) }}
                @endif
                <x-slot:action>
                    <x-ui.button type="button" variant="outline" wire:click="resetFilters">{{ __('Kembali ke rekap tanggal terpilih') }}</x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        </div>
    @endif
@elseif ($items->count() > 0)
    <div class="grid gap-3 lg:hidden">
        @foreach ($items as $reviewItem)
            @php
                $qEmployee = $reviewItem['employee'];
                $qName = $qEmployee->user?->name ?? 'Pegawai #'.$qEmployee->id;
                $qDateLabel = CarbonImmutable::parse($reviewItem['date'])->locale('id')->translatedFormat('d M Y');
            @endphp
            <x-ui.card as="article" wire:key="monthly-review-mobile-{{ $qEmployee->id }}-{{ $reviewItem['date'] }}" padding="p-4" class="min-w-0">
                <div class="flex min-w-0 flex-wrap items-center justify-between gap-x-2 gap-y-1">
                    <h2 class="min-w-0 truncate text-sm font-semibold text-sanmal-text-primary">{{ $qName }}</h2>
                    <div class="flex shrink-0 items-center gap-1.5">
                        <x-ui.badge size="sm" color="warning" class="sanmal-numeric">{{ $qDateLabel }}</x-ui.badge>
                        <x-ui.status-badge :status="DailyAttendanceStatus::NeedsReview" size="sm" />
                    </div>
                </div>
                <p class="mt-0.5 text-xs text-sanmal-text-muted">{{ __('ID Pegawai:') }} <span class="tabular-nums">{{ $qEmployee->employee_number ?? $qEmployee->id }}</span></p>
                @if (filled($reviewItem['reason']))
                    <p class="mt-1.5 text-xs leading-relaxed text-sanmal-text-secondary">{{ $reviewItem['reason'] }}</p>
                @endif
                <div class="mt-3 flex items-center justify-end gap-2 border-t border-sanmal-border pt-3">
                    <x-ui.button type="button" variant="outline" size="sm" wire:click="openMonthlyFor({{ $qEmployee->id }})">
                        {{ __('1 Bulan') }}
                    </x-ui.button>
                    <x-ui.button type="button" variant="primary" size="sm" wire:click="jumpToReview('{{ $reviewItem['date'] }}')">
                        {{ __('Tinjau') }}
                    </x-ui.button>
                </div>
            </x-ui.card>
        @endforeach
    </div>
@endif
