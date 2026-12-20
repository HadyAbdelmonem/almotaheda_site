<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\WishlistService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * The saved-items page for everyone.
 *
 * A customer sees the wishlist in their account; a guest has been saving
 * products into a 30-day cookie with nowhere to look at them, so this page
 * shows that cookie's products. Signing in merges the cookie into the
 * account (WishlistService::mergeGuestInto), so nothing is lost.
 */
class WishlistPageController extends Controller
{
    public function index(WishlistService $wishlist): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('account.wishlist');
        }

        $ids = $wishlist->guestIds();

        $products = $ids === []
            ? collect()
            : Product::query()
                ->whereIn('id', $ids)
                ->where('is_active', true)
                ->with(['brand', 'media', 'variants' => fn ($q) => $q->where('is_active', true), 'priceTiers'])
                ->get()
                // Keep the order the visitor saved them in.
                ->sortBy(fn (Product $p) => array_search($p->id, $ids, true))
                ->values();

        return view('wishlist.index', [
            'products' => $products,
            'title' => __('store.my_wishlist'),
            'canonical' => route('wishlist'),
            // A personal, cookie-driven list: never indexed.
            'robots' => 'noindex,follow',
        ]);
    }
}
