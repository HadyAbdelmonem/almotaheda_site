<button type="button" wire:click="toggle"
        aria-label="{{ $active ? __('store.remove_from_wishlist') : __('store.add_to_wishlist') }}"
        aria-pressed="{{ $active ? 'true' : 'false' }}"
        class="wish-btn inline-flex min-h-11 min-w-11 items-center justify-center rounded-full border border-wire bg-white">
    <span class="sr-only">{{ $active ? __('store.remove_from_wishlist') : __('store.add_to_wishlist') }}</span>
    {{-- M80: heart pop 1 -> 1.3 -> 1 (finite) + fill change; static in lite/off. --}}
    <svg wire:key="heart-{{ $productId }}-{{ $active ? 'on' : 'off' }}" width="17" height="17" viewBox="0 0 24 24" fill="{{ $active ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" @class(['motion-any:animate-pop' => $active])>
        <path d="M12 20s-7-4.4-7-9.3A3.9 3.9 0 0 1 12 8a3.9 3.9 0 0 1 7 2.7C19 15.6 12 20 12 20z"/>
    </svg>
</button>
