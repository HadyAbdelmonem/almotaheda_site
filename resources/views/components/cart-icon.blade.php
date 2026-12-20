@props(['count' => 0, 'href' => '/cart'])
{{-- Header cart icon with its count badge (design header, roadmap 1.2).
     Feedback only after the server confirms the change. --}}
<a href="{{ $href }}" wire:navigate data-cart-target {{ $attributes->merge(['class' => 'ds-ico']) }}
   aria-label="{{ __('store.cart') }}">
    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 6h2l2 10h9l2-7H7"/><circle cx="10" cy="19" r="1.3" fill="currentColor" stroke="none"/><circle cx="17" cy="19" r="1.3" fill="currentColor" stroke="none"/></svg>
    @if((int) $count > 0)
        <b class="cart-badge ds-count" aria-live="polite">{{ $count }}</b>
    @endif
</a>
