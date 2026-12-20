// Password fields: the eye button that shows or hides what was typed.
// The button is real markup next to the input (see the auth and account
// forms), so this only toggles the field's type and keeps the accessible
// state in step. Delegated, so it survives wire:navigate and Livewire
// re-renders without rebinding anything.
function toggle(button) {
    const wrapper = button.closest('.pw');
    const input = wrapper ? wrapper.querySelector('input') : null;
    if (!input) return;
    const reveal = input.type === 'password';
    input.type = reveal ? 'text' : 'password';
    button.setAttribute('aria-pressed', reveal ? 'true' : 'false');
    button.setAttribute('aria-label', reveal ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور');
    try { input.focus({ preventScroll: true }); } catch (e) { /* ignore */ }
}

document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : null;
    const button = target ? target.closest('[data-pw-toggle]') : null;
    if (!button) return;
    event.preventDefault();
    toggle(button);
});
