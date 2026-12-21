// One travelling speed for every looping row (owner request, 22 Dec 2026):
// the brand strip and both product rows move at exactly the same pixels per
// second. Their widths differ (the brand strip is wider than a product row,
// and both change with the viewport), so a shared duration would not give a
// shared speed: the duration is computed from each row's own half-width.
const SPEED = 30; // pixels per second

const TRACKS = ['.ds-brands__track', '.ds-pmarq__track'];

function applySpeed(track) {
    const half = track.firstElementChild;
    if (!half) return;
    const width = half.getBoundingClientRect().width;
    if (width > 0) {
        // The stylesheet states a fallback duration with !important, so this
        // has to be important as well.
        track.style.setProperty('animation-duration', (width / SPEED).toFixed(2) + 's', 'important');
    }
}

function syncSpeeds() {
    try {
        document.querySelectorAll(TRACKS.join(',')).forEach(applySpeed);
    } catch (e) { /* never throw */ }
}

let observing = false;

function initSpeeds() {
    syncSpeeds();
    if (observing) return;
    observing = true;
    // Logos and product photos load after the first paint and change the row
    // width; re-measure when they do.
    window.addEventListener('resize', syncSpeeds, { passive: true });
    window.addEventListener('load', syncSpeeds);
    document.addEventListener('livewire:navigated', syncSpeeds);
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(syncSpeeds).catch(() => {});
    }
    if ('ResizeObserver' in window) {
        const observer = new ResizeObserver(syncSpeeds);
        document.querySelectorAll(TRACKS.join(',')).forEach((track) => {
            const half = track.firstElementChild;
            if (half) observer.observe(half);
        });
    }
}

document.addEventListener('DOMContentLoaded', initSpeeds);
document.addEventListener('livewire:navigated', initSpeeds);
