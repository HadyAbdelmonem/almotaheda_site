<?php

namespace App\Livewire;

use App\Services\WishlistService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Wishlist heart (M80, Phase 7): finite pop animation on toggle,
 * reduced-motion aware via the motion variants. Guests are sent to
 * login — wishlist rows belong to a user.
 */
class WishlistButton extends Component
{
    public int $productId;

    public bool $active = false;

    public function mount(int $productId, WishlistService $wishlist): void
    {
        $this->productId = $productId;
        $this->active = Auth::check()
            ? $wishlist->contains(Auth::user(), $productId)
            : in_array($productId, $wishlist->guestIds(), true);
    }

    public function toggle(WishlistService $wishlist): mixed
    {
        if (! Auth::check()) {
            // 7.9: a guest keeps the wishlist in the browser; it moves into
            // the account at sign-in (WishlistService::mergeGuestInto).
            $this->active = $wishlist->toggleGuest($this->productId);
            $this->dispatch('wishlist-updated', productId: $this->productId);

            return null;
        }
        $this->active = $wishlist->toggle(Auth::user(), $this->productId);

        // The wishlist page lists the products: it has to drop the row now,
        // not after a reload.
        $this->dispatch('wishlist-updated', productId: $this->productId);

        return null;
    }

    public function render(): View
    {
        return view('livewire.wishlist-button');
    }
}
