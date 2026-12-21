// Publishes the live header height as --hdr-h (spec 11.5). Sticky bars pin
// themselves under the header with `top: var(--hdr-h)`, so the offset is
// measured instead of guessed: the phone header wraps to two rows and is
// taller than the desktop one, and a hard-coded offset left the listing
// filter bar floating over it (owner report, 22 Dec 2026).
function measureHeader() {
    try {
        const header = document.querySelector('[data-header]');
        if (!header) return;
        const height = Math.round(header.getBoundingClientRect().height);
        if (height > 0) {
            document.documentElement.style.setProperty('--hdr-h', height + 'px');
        }
    } catch (e) { /* never throw */ }
}

let observer = null;

function initHeaderHeight() {
    measureHeader();
    try {
        if ('ResizeObserver' in window && !observer) {
            const header = document.querySelector('[data-header]');
            if (header) {
                observer = new ResizeObserver(measureHeader);
                observer.observe(header);
            }
        }
    } catch (e) { /* never throw */ }
    // The webfont can change the row height after first paint.
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(measureHeader).catch(() => {});
    }
}

window.addEventListener('resize', measureHeader, { passive: true });
window.addEventListener('orientationchange', measureHeader, { passive: true });
document.addEventListener('DOMContentLoaded', initHeaderHeight);
document.addEventListener('livewire:navigated', initHeaderHeight);
