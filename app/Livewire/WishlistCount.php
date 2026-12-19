<?php

namespace App\Livewire;

use App\Services\WishlistService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Header wishlist counter: re-renders when a `wishlist-updated` event is
 * dispatched after a server-confirmed change. Guests see no counter.
 */
class WishlistCount extends Component
{
    #[On('wishlist-updated')]
    public function refreshCount(): void
    {
        // Re-render with the fresh count.
    }

    public function render(): View
    {
        $user = auth()->user();

        return view('livewire.wishlist-count', [
            'count' => $user === null ? null : app(WishlistService::class)->count($user),
        ]);
    }
}
