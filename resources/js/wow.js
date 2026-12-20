// Count-up numbers + gentle parallax. Respects reduced motion.
const reduce = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
function revealPlain() {
    const io = new IntersectionObserver((en) => en.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('is-visible'); io.unobserve(e.target); } }), { threshold: 0.12 });
    document.querySelectorAll('[data-reveal]:not(.is-visible)').forEach((el) => io.observe(el));
}
function init() {
    setTimeout(revealPlain, 150);
    document.querySelectorAll('[data-count]').forEach((el) => {
        if (el.dataset.done) return; el.dataset.done = '1';
        const target = +el.dataset.count, pre = el.dataset.prefix || '';
        const run = () => {
            if (reduce()) { el.textContent = pre + target; return; }
            const t0 = performance.now(), d = 1400;
            const tick = (t) => { const k = Math.min(1, (t - t0) / d), e = 1 - Math.pow(1 - k, 3);
                el.textContent = pre + Math.round(target * e); if (k < 1) requestAnimationFrame(tick); };
            requestAnimationFrame(tick);
        };
        new IntersectionObserver((en, o) => { if (en[0].isIntersecting) { run(); o.disconnect(); } }, { threshold: .4 }).observe(el);
    });
    const px = [...document.querySelectorAll('[data-parallax]')];
    if (px.length && !reduce()) {
        let tick = false;
        addEventListener('scroll', () => { if (tick) return; tick = true; requestAnimationFrame(() => {
            px.forEach((el) => { const r = el.parentElement.getBoundingClientRect(); el.style.transform = `translateY(${(r.top + r.height / 2 - innerHeight / 2) * -0.12}px)`; });
            tick = false; }); }, { passive: true });
    }
}
document.addEventListener('DOMContentLoaded', init);
document.addEventListener('livewire:navigated', init);
// A Livewire component update morphs the DOM and can drop the is-visible
// class from a revealed block while the observer no longer watches it, so a
// section that was already on screen turns invisible (seen on the product
// page after adding to cart). Re-arm the reveal after every morph.
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('morph.updated', () => setTimeout(revealPlain, 60));
});
// Screenshot/preview helper: ?shot=1 reveals everything at once.
if (location.search.includes('shot=1')) document.addEventListener('DOMContentLoaded', () => setTimeout(() => document.querySelectorAll('[data-reveal]').forEach((e) => e.classList.add('is-visible')), 300));
