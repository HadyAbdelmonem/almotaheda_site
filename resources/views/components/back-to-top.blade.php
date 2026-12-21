@php $waNumber = \App\Support\StoreContact::whatsapp(); @endphp
{{-- Back-to-top float (owner request, 2026-11-23): arrow-only circular
     button stacked directly above the WhatsApp float (same column, same
     size); when no WhatsApp number is configured it takes the float's
     base position instead. Hidden until the page is scrolled ~550px —
     motion/back-to-top.js toggles .is-visible and handles the click
     (smooth scroll, instant at motion off / reduced motion). --}}
<button type="button" data-back-to-top aria-label="{{ __('store.back_to_top') }}"
        class="fixed right-3 z-40 flex h-11 w-11 items-center justify-center rounded-full bg-ink text-white shadow-md motion-any:active:scale-95 md:right-9 md:h-14 md:w-14 {{ $waNumber !== '' ? 'bottom-[140px] md:bottom-[92px]' : 'bottom-20 md:bottom-6' }}">
    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="text-primary"><path d="M12 19V5"/><path d="M5 12l7-7 7 7"/></svg>
</button>
{{-- Over the footer the arrow steps aside (owner decision 2026-12-20):
     the footer is the end of the page, so the floats leave it clean. Same
     observer idea as the WhatsApp float; inline styles win over the
     .is-visible rule in app.css without touching the compiled CSS. --}}
<script>
    (function () {
        var bind = function () {
            // Fixed corner button only from md up; on a phone it lives in the
            // page flow above the footer.
            if (!window.matchMedia('(min-width: 768px)').matches) {
                return;
            }
            var btn = document.querySelector('[data-back-to-top]');
            var footer = document.querySelector('footer') || document.querySelector('[data-site-footer]');
            if (!btn || !footer || !('IntersectionObserver' in window) || btn.dataset.overFooterBound === '1') {
                return;
            }
            btn.dataset.overFooterBound = '1';
            new IntersectionObserver(function (entries) {
                var over = entries[0].isIntersecting;
                if (over) {
                    btn.style.opacity = '0';
                    btn.style.transform = 'translateY(8px)';
                    btn.style.pointerEvents = 'none';
                } else {
                    btn.style.opacity = '';
                    btn.style.transform = '';
                    btn.style.pointerEvents = '';
                }
            }, { threshold: 0.02 }).observe(footer);
        };
        bind();
        document.addEventListener('livewire:navigated', bind);
    })();
</script>
