{{-- Root element is always rendered: Livewire needs one, and a guest simply
     gets no badge (the wishlist itself needs a signed-in customer). --}}
<a href="{{ $count === null ? route('login') : route('account.wishlist') }}" wire:navigate class="ds-ico" aria-label="{{ __('store.wishlist') }}">
    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M12 20s-7-4.4-7-9.3A4 4 0 0 1 12 7a4 4 0 0 1 7 3.7C19 15.6 12 20 12 20z"/></svg>
    @if($count !== null)
        <b class="ds-count" aria-live="polite">{{ (int) $count }}</b>
    @endif
</a>
