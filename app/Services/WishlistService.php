<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;

/** Wishlist toggling (spec §6.8, Phase 7). Unique per user+product. */
class WishlistService
{
    /** Returns true when the product is now IN the wishlist. */
    public function toggle(User $user, int $productId): bool
    {
        $existing = Wishlist::query()->where('user_id', $user->id)->where('product_id', $productId)->first();
        if ($existing !== null) {
            $existing->delete();

            return false;
        }
        Wishlist::create(['user_id' => $user->id, 'product_id' => $productId]);

        return true;
    }

    public function contains(User $user, int $productId): bool
    {
        return Wishlist::query()->where('user_id', $user->id)->where('product_id', $productId)->exists();
    }

    /** Guest wishlist cookie: product ids kept in the browser until sign-in. */
    public const GUEST_COOKIE = 'wishlist_guest';

    /** @return array<int> */
    public function guestIds(): array
    {
        $decoded = json_decode((string) request()->cookie(self::GUEST_COOKIE), true);
        if (! is_array($decoded)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('intval', $decoded))));
    }

    /** Returns true when the product is now IN the guest wishlist. */
    public function toggleGuest(int $productId): bool
    {
        $ids = $this->guestIds();
        $in = in_array($productId, $ids, true);
        $ids = $in ? array_values(array_diff($ids, [$productId])) : [...$ids, $productId];
        // 30 days, capped so the cookie cannot grow without bound.
        cookie()->queue(cookie(self::GUEST_COOKIE, json_encode(array_slice($ids, 0, 50)), 60 * 24 * 30));

        return ! $in;
    }

    /**
     * Move the guest wishlist into the account at sign-in, then drop the
     * cookie. Products that no longer exist or are inactive are skipped
     * rather than written as dead rows.
     */
    public function mergeGuestInto(User $user): void
    {
        $ids = $this->guestIds();
        if ($ids === []) {
            return;
        }

        $live = Product::query()->whereIn('id', $ids)->where('is_active', true)->pluck('id');
        foreach ($live as $productId) {
            Wishlist::query()->firstOrCreate(['user_id' => $user->id, 'product_id' => $productId]);
        }

        cookie()->queue(cookie()->forget(self::GUEST_COOKIE));
    }

    /** How many products the customer has saved (header counter). */
    public function count(User $user): int
    {
        return Wishlist::query()->where('user_id', $user->id)->count();
    }
}
