{{-- Compare toggle (roadmap 8.2). Same footprint as the wishlist heart so the
     two controls read as one row on a card and on the product page. --}}
<button type="button" wire:click="toggle"
        aria-label="{{ $active ? __('store.remove_from_compare') : __('store.add_to_compare') }}"
        aria-pressed="{{ $active ? 'true' : 'false' }}"
        @class(['cmp-btn', 'is-on' => $active])>
    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M4 7h10M4 7l3-3M4 7l3 3M20 17H10M20 17l-3-3M20 17l-3 3"/>
    </svg>
    <span class="sr-only">{{ $active ? __('store.remove_from_compare') : __('store.add_to_compare') }}</span>
</button>
