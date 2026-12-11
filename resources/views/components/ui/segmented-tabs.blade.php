@props([
    'navLabel',
    'tablistLabel',
    'activeTab',
    'tabs' => [],
])

<nav
    aria-label="{{ $navLabel }}"
    {{ $attributes->class(['w-full max-w-full overflow-x-auto overscroll-x-contain py-0.5 no-scrollbar [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden']) }}
>
    <div
        role="tablist"
        aria-label="{{ $tablistLabel }}"
        data-active-tab="{{ $activeTab }}"
        class="inline-flex flex-nowrap items-center gap-1 rounded-xl border border-sanmal-border bg-sanmal-surface-card p-1 shadow-xs dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark"
        x-data="{
            activeTab: @js($activeTab),
            pendingTab: null,
            _observer: null,
            _cleanupCommit: null,
            isTabActive(key) {
                return (this.pendingTab ?? this.activeTab) === key;
            },
            syncFromDom() {
                const next = this.$el.dataset.activeTab;
                if (next) {
                    this.activeTab = next;
                }
                this.pendingTab = null;
                this.$nextTick(() => this.scrollTabIntoView(this.$el.querySelector('[aria-selected=true]')));
            },
            init() {
                this.$nextTick(() => this.scrollTabIntoView(this.$el.querySelector('[aria-selected=true]')));

                this._observer = new MutationObserver(() => this.syncFromDom());
                this._observer.observe(this.$el, { attributes: true, attributeFilter: ['data-active-tab'] });

                if (window.Livewire && typeof window.Livewire.hook === 'function') {
                    const livewireRoot = this.$el.closest('[wire\\:id]');
                    const cleanup = window.Livewire.hook('commit', ({ component, succeed, fail }) => {
                        if (!livewireRoot || component.id !== livewireRoot.getAttribute('wire:id')) return;
                        succeed(() => queueMicrotask(() => this.syncFromDom()));
                        fail(() => { this.pendingTab = null; });
                    });
                    if (typeof cleanup === 'function') {
                        this._cleanupCommit = cleanup;
                    }
                }
            },
            destroy() {
                if (this._observer) this._observer.disconnect();
                if (typeof this._cleanupCommit === 'function') this._cleanupCommit();
            },
            scrollTabIntoView(el) {
                if (!el) return;
                const scroller = this.$el.parentElement;
                if (!scroller) return;
                const left = el.offsetLeft - scroller.offsetLeft;
                const right = left + el.offsetWidth;
                if (left < scroller.scrollLeft || right > scroller.scrollLeft + scroller.clientWidth) {
                    scroller.scrollTo({ left: Math.max(0, left - 16), behavior: 'smooth' });
                }
            },
            onKeydown(event) {
                const key = event.key;
                if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(key)) return;
                const tabButtons = Array.from(this.$el.querySelectorAll('[role=tab]'));
                if (tabButtons.length === 0) return;
                const currentIndex = tabButtons.indexOf(document.activeElement);
                if (currentIndex === -1) return;
                event.preventDefault();
                let nextIndex = currentIndex;
                if (key === 'ArrowRight') nextIndex = (currentIndex + 1) % tabButtons.length;
                else if (key === 'ArrowLeft') nextIndex = (currentIndex - 1 + tabButtons.length) % tabButtons.length;
                else if (key === 'Home') nextIndex = 0;
                else if (key === 'End') nextIndex = tabButtons.length - 1;
                tabButtons.forEach((button, index) => { button.tabIndex = index === nextIndex ? 0 : -1; });
                tabButtons[nextIndex].focus();
                this.scrollTabIntoView(tabButtons[nextIndex]);
            }
        }"
        x-on:keydown="onKeydown($event)"
    >
        @foreach ($tabs as $tab)
            @php
                $key = (string) ($tab['key'] ?? '');
                $isActive = $activeTab === $key;
                $count = isset($tab['count']) ? (int) $tab['count'] : 0;
            @endphp
            <button
                type="button"
                role="tab"
                wire:key="segmented-tab-{{ $key }}"
                @if (! empty($tab['id'])) id="{{ $tab['id'] }}" @endif
                @if (! empty($tab['testId'])) data-test="{{ $tab['testId'] }}" @endif
                @if (! empty($tab['wireClick'])) wire:click="{{ $tab['wireClick'] }}" @endif
                x-on:click="if (activeTab !== '{{ $key }}') { pendingTab = '{{ $key }}'; } scrollTabIntoView($el)"
                aria-selected="{{ $isActive ? 'true' : 'false' }}"
                x-bind:aria-selected="isTabActive('{{ $key }}').toString()"
                tabindex="{{ $isActive ? '0' : '-1' }}"
                @class([
                    'inline-flex min-h-11 shrink-0 cursor-pointer items-center justify-center gap-2 rounded-lg border border-transparent px-3.5 py-1.5 text-sm font-semibold whitespace-nowrap transition-colors duration-150 ease-out motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--sanmal-focus)] sm:px-4',
                    'bg-sanmal-brand-blue text-white shadow-xs dark:border-sanmal-brand-blue-light/30 forced-colors:border-[Highlight]' => $isActive,
                    'text-[var(--sanmal-text-secondary)] hover:bg-sanmal-surface-secondary/70 hover:text-[var(--sanmal-text-primary)] dark:hover:bg-sanmal-surface-elevated-dark/70' => ! $isActive,
                ])
                x-bind:class="{
                    'bg-sanmal-brand-blue text-white shadow-xs dark:border-sanmal-brand-blue-light/30 forced-colors:border-[Highlight]': isTabActive('{{ $key }}'),
                    'text-[var(--sanmal-text-secondary)] hover:bg-sanmal-surface-secondary/70 hover:text-[var(--sanmal-text-primary)] dark:hover:bg-sanmal-surface-elevated-dark/70': ! isTabActive('{{ $key }}')
                }"
            >
                @if (! empty($tab['icon']))
                    <span class="inline-flex size-4 shrink-0 items-center justify-center" aria-hidden="true">
                        <flux:icon
                            :name="$tab['icon']"
                            class="size-4 shrink-0"
                            x-show="pendingTab !== '{{ $key }}'"
                            aria-hidden="true"
                        />
                        <svg
                            x-cloak
                            x-show="pendingTab === '{{ $key }}'"
                            class="size-4 shrink-0 animate-spin motion-reduce:animate-none"
                            viewBox="0 0 24 24"
                            fill="none"
                            aria-hidden="true"
                        >
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z" />
                        </svg>
                    </span>
                @endif
                <span>{{ $tab['label'] }}</span>
                @if ($count > 0)
                    <span
                        @class([
                            'inline-flex min-w-5 items-center justify-center rounded-full px-2 py-0.5 text-xs font-semibold sanmal-numeric',
                            'bg-white/20 text-white' => $isActive,
                            'bg-sanmal-warning-surface text-[var(--sanmal-warning-text)]' => ! $isActive,
                        ])
                        x-bind:class="{
                            'bg-white/20 text-white': isTabActive('{{ $key }}'),
                            'bg-sanmal-warning-surface text-[var(--sanmal-warning-text)]': ! isTabActive('{{ $key }}')
                        }"
                    >
                        {{ number_format($count) }}
                    </span>
                @endif
            </button>
        @endforeach
    </div>
</nav>
