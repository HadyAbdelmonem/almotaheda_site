@php $waNumber = \App\Support\StoreContact::whatsapp(); @endphp
{{-- WhatsApp float (spec §8.3, M07): persisted across wire:navigate,
     hidden entirely when no number is configured, sits above sticky
     mobile bars. One subtle ring 5s after load (full motion only). --}}
@if($waNumber !== '')
    <a href="https://wa.me/{{ $waNumber }}?text={{ urlencode(__('store.whatsapp_general_message')) }}"
       target="_blank" rel="noopener" aria-label="{{ __('store.contact_whatsapp') }}"
       data-wa-float
       class="fixed bottom-20 right-3 z-50 flex h-11 w-11 items-center justify-center rounded-full bg-success text-white shadow-md transition-opacity duration-200 md:bottom-5 md:right-9 md:h-14 md:w-14 motion-any:transition-transform motion-any:active:scale-95">
        <span class="whatsapp-ring pointer-events-none absolute inset-0 rounded-full border-2 border-success motion-full:animate-ring" style="animation-delay:5s" aria-hidden="true"></span>
        <svg class="h-5 w-5 md:h-7 md:w-7" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.2 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.4-.7-2.9-1.2-4.7-4.1-4.9-4.3-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .6l-.4.6-.4.5c-.1.1-.3.3-.1.6.2.3.8 1.4 1.8 2.2 1.2 1.1 2.3 1.5 2.6 1.6.3.1.5.1.7-.1l1-1.2c.2-.3.4-.2.7-.1l2.1 1c.3.2.5.3.6.4 0 .1 0 .7-.2 1.2z"/></svg>
    </a>
    <script>
        (function () {
            var bind = function () {
                // Only the fixed corner button can sit over the footer; on a
                // phone it is part of the page flow right above it.
                if (!window.matchMedia('(min-width: 768px)').matches) {
                    return;
                }
                var float = document.querySelector('[data-wa-float]');
                var footer = document.querySelector('footer') || document.querySelector('[data-site-footer]');
                if (!float || !footer || !('IntersectionObserver' in window) || float.dataset.waBound === '1') {
                    return;
                }
                float.dataset.waBound = '1';
                new IntersectionObserver(function (entries) {
                    var over = entries[0].isIntersecting;
                    float.classList.toggle('opacity-0', over);
                    float.classList.toggle('pointer-events-none', over);
                }, { threshold: 0.02 }).observe(footer);
            };
            bind();
            document.addEventListener('livewire:navigated', bind);
        })();
    </script>
@endif
