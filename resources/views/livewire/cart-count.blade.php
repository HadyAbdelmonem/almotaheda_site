<x-cart-icon :count="$count" />
<script>
    (function () {
        if (window.__cartOptimisticBound) {
            return;
        }
        window.__cartOptimisticBound = true;
        // The badge is a server-rendered Livewire component, so it only moved
        // after a round-trip (about a second on this host) and kept saying "1"
        // with an empty cart. The cart page sends the fresh count with the
        // change, and this moves the badge immediately.
        window.addEventListener('cart-optimistic', function (event) {
            var anchor = document.querySelector('[data-cart-target]');
            if (!anchor) {
                return;
            }
            var count = Number((event.detail && event.detail.count) || 0);
            var badge = anchor.querySelector('.cart-badge');
            if (count > 0) {
                if (!badge) {
                    badge = document.createElement('b');
                    badge.className = 'cart-badge ds-count';
                    badge.setAttribute('aria-live', 'polite');
                    anchor.appendChild(badge);
                }
                badge.textContent = count;
            } else if (badge) {
                badge.remove();
            }
        });
    })();
</script>
