const MOBILE_BREAKPOINT = 1024;
const TOP_RESET_THRESHOLD = 24;
const DOWNWARD_THRESHOLD = 8;
const UPWARD_THRESHOLD = 18;
const REVEAL_DELAY = 220;

export default function adminMobileHeader() {
    return {
        hidden: false,
        lastScrollY: 0,
        upwardDistance: 0,
        downwardDistance: 0,
        revealTimer: null,
        scrollHandler: null,
        focusHandler: null,
        mediaQuery: null,
        mediaChangeHandler: null,

        init() {
            this.lastScrollY = window.scrollY;

            this.scrollHandler = () => this.handleScroll();
            this.focusHandler = () => {
                this.cancelReveal();
                this.hidden = false;
            };
            this.mediaQuery = window.matchMedia(`(min-width: ${MOBILE_BREAKPOINT}px)`);
            this.mediaChangeHandler = () => {
                if (this.mediaQuery.matches) {
                    this.cancelReveal();
                    this.hidden = false;
                }
            };

            window.addEventListener('scroll', this.scrollHandler, { passive: true });
            window.addEventListener('resize', this.mediaChangeHandler, { passive: true });
            this.mediaQuery.addEventListener?.('change', this.mediaChangeHandler);
            this.$el.addEventListener('focusin', this.focusHandler);
        },

        handleScroll() {
            const currentY = window.scrollY;
            const delta = currentY - this.lastScrollY;
            this.lastScrollY = currentY;

            if (this.mediaQuery?.matches || currentY <= TOP_RESET_THRESHOLD) {
                this.cancelReveal();
                this.upwardDistance = 0;
                this.downwardDistance = 0;
                this.hidden = false;

                return;
            }

            if (delta > 0) {
                this.cancelReveal();
                this.upwardDistance = 0;
                this.downwardDistance += delta;

                if (this.downwardDistance >= DOWNWARD_THRESHOLD && !this.$el.contains(document.activeElement)) {
                    this.hidden = true;
                }

                return;
            }

            if (delta < 0) {
                this.downwardDistance = 0;
                this.upwardDistance += Math.abs(delta);

                if (this.upwardDistance >= UPWARD_THRESHOLD && this.revealTimer === null) {
                    const revealFromY = currentY;

                    this.revealTimer = window.setTimeout(() => {
                        if (window.scrollY <= revealFromY && window.scrollY > TOP_RESET_THRESHOLD) {
                            this.hidden = false;
                        }

                        this.revealTimer = null;
                        this.upwardDistance = 0;
                    }, REVEAL_DELAY);
                }
            }
        },

        cancelReveal() {
            if (this.revealTimer !== null) {
                window.clearTimeout(this.revealTimer);
                this.revealTimer = null;
            }
        },

        destroy() {
            this.cancelReveal();

            if (this.scrollHandler) {
                window.removeEventListener('scroll', this.scrollHandler);
            }

            if (this.mediaChangeHandler) {
                window.removeEventListener('resize', this.mediaChangeHandler);
                this.mediaQuery?.removeEventListener?.('change', this.mediaChangeHandler);
            }

            if (this.focusHandler) {
                this.$el.removeEventListener('focusin', this.focusHandler);
            }
        },
    };
}
