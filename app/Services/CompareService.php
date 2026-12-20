<?php

namespace App\Services;

use App\Models\Product;

/**
 * Compare list (roadmap 8.1–8.3). Kept in a cookie rather than a table: the
 * list is a shopping aid, not an account record, and the same cookie follows a
 * guest into a signed-in session without a migration or a merge step.
 */
class CompareService
{
    public const COOKIE = 'compare_ids';

    public const MAX = 4;

    /** @return array<int> */
    public function ids(): array
    {
        $decoded = json_decode((string) request()->cookie(self::COOKIE), true);
        if (! is_array($decoded)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('intval', $decoded))));
    }

    public function contains(int $productId): bool
    {
        return in_array($productId, $this->ids(), true);
    }

    /**
     * Returns 'added', 'removed' or 'full'. Full is never silent: the caller
     * tells the shopper to drop one first, rather than quietly discarding a
     * product they chose.
     */
    public function toggle(int $productId): string
    {
        $ids = $this->ids();

        if (in_array($productId, $ids, true)) {
            $this->store(array_values(array_diff($ids, [$productId])));

            return 'removed';
        }

        if (count($ids) >= self::MAX) {
            return 'full';
        }

        $ids[] = $productId;
        $this->store($ids);

        return 'added';
    }

    public function remove(int $productId): void
    {
        $this->store(array_values(array_diff($this->ids(), [$productId])));
    }

    public function clear(): void
    {
        cookie()->queue(cookie()->forget(self::COOKIE));
    }

    /** The compared products, in the order they were added. */
    public function products(): \Illuminate\Support\Collection
    {
        $ids = $this->ids();
        if ($ids === []) {
            return collect();
        }

        $found = Product::query()
            ->whereIn('id', $ids)
            ->where('is_active', true)
            ->with(['brand', 'category', 'media', 'variants' => fn ($q) => $q->where('is_active', true), 'attributeValues.attribute'])
            ->get()
            ->keyBy('id');

        return collect($ids)->map(fn ($id) => $found->get($id))->filter()->values();
    }

    /** @param array<int> $ids */
    private function store(array $ids): void
    {
        cookie()->queue(cookie(self::COOKIE, json_encode(array_slice(array_values($ids), 0, self::MAX)), 60 * 24 * 30));
    }
}
