// Day/night toggle wiring (spec 11.5).
//
// The pre-paint script in the layout only applies the saved choice to <html>.
// The button itself is wired here, on the document, because wire:navigate
// swaps the header for a new node: a listener bound to the old button died
// with it, which is why the toggle stopped responding after a client-side
// navigation until a full reload re-ran the binding.
const KEY = 'safa.theme';
const root = document.documentElement;

function syncButtons() {
    const dark = root.hasAttribute('data-dark');
    document.querySelectorAll('.ds-theme').forEach((button) => {
        button.setAttribute('aria-pressed', dark ? 'true' : 'false');
        button.setAttribute('aria-label', dark ? 'الوضع النهاري' : 'الوضع الليلي');
    });
}

function paint(theme) {
    root.setAttribute('data-theme', theme);
    if (theme === 'dark') {
        root.setAttribute('data-dark', '');
    } else {
        root.removeAttribute('data-dark');
    }
}

function stored() {
    try { return localStorage.getItem(KEY); } catch (e) { return null; }
}

function apply(theme) {
    // Store first: the observer below re-adds data-dark whenever the saved
    // choice is dark, so the saved choice must already read light before the
    // attribute is removed.
    try { localStorage.setItem(KEY, theme); } catch (e) { /* private mode */ }
    paint(theme);
    syncButtons();
}

// wire:navigate morphs the document, and the incoming page's <html> carries no
// data-dark, so the attribute is dropped on every client-side navigation: the
// page fell back to light while the saved choice was still dark. Re-paint from
// the saved choice after each swap, and keep watching the attribute in case a
// morph drops it mid-flight.
function restore() {
    const theme = stored();
    if (theme === 'dark' || theme === 'light') paint(theme);
    syncButtons();
}

document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : null;
    const button = target ? target.closest('.ds-theme') : null;
    if (!button) return;
    event.preventDefault();
    apply(root.hasAttribute('data-dark') ? 'light' : 'dark');
});

document.addEventListener('DOMContentLoaded', restore);
document.addEventListener('livewire:navigated', restore);

new MutationObserver(() => {
    if (stored() === 'dark' && !root.hasAttribute('data-dark')) {
        paint('dark');
        syncButtons();
    }
}).observe(root, { attributes: true, attributeFilter: ['data-dark'] });

restore();
