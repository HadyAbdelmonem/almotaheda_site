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

function apply(theme) {
    root.setAttribute('data-theme', theme);
    if (theme === 'dark') {
        root.setAttribute('data-dark', '');
    } else {
        root.removeAttribute('data-dark');
    }
    try { localStorage.setItem(KEY, theme); } catch (e) { /* private mode */ }
    syncButtons();
}

document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : null;
    const button = target ? target.closest('.ds-theme') : null;
    if (!button) return;
    event.preventDefault();
    apply(root.hasAttribute('data-dark') ? 'light' : 'dark');
});

document.addEventListener('DOMContentLoaded', syncButtons);
document.addEventListener('livewire:navigated', syncButtons);
syncButtons();
