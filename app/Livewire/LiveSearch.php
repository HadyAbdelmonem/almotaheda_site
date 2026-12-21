<?php

namespace App\Livewire;

use App\Models\Product;
use App\Services\ProductSearchService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Header live search (spec §6.4): debounced (300ms in the view), top 6
 * results with thumbnail, name, model code and unit price. Ranking is
 * delegated to ProductSearchService: exact model/SKU first, then
 * full-token matches, then partial matches. Keyboard navigation
 * (arrows/Enter/Escape) is handled in the Blade view with Alpine.
 */
class LiveSearch extends Component
{
    /** How many matches the typeahead pulls out of SQL before ranking. */
    private const CANDIDATE_LIMIT = 200;

    #[Url(as: 'q', except: '')]
    public string $query = '';

    public function render(): View
    {
        $results = collect();
        $query = trim($this->query);
        if (mb_strlen($query) >= 2) {
            $service = app(ProductSearchService::class);
            // The typeahead shows six results, so it never needs every match: a
            // common word matches thousands of products on a 15k catalogue.
            // Candidates are bounded in SQL, and an exact model/SKU hit is
            // looked up on its own (indexed) so it can never fall outside the
            // window. Previously every matched product was loaded with its
            // variants and sorted in PHP to pick six.
            $matchedIds = $service->applyToQuery(
                Product::query()->where('is_active', true),
                $query
            )->orderByDesc('sales_count')->orderBy('id')
                ->limit(self::CANDIDATE_LIMIT)
                ->pluck('id')->all();

            // Same safety net as the listing page: a FULLTEXT miss falls back
            // to the substring search rather than showing "no results".
            if ($matchedIds === [] && $service->usesFullText($query)) {
                $matchedIds = $service->applyLike(
                    Product::query()->where('is_active', true),
                    $query
                )->orderByDesc('sales_count')->orderBy('id')
                    ->limit(self::CANDIDATE_LIMIT)
                    ->pluck('id')->all();
            }

            $matchedIds = array_values(array_unique([...$service->exactMatchIds($query), ...$matchedIds]));

            $rankedIds = array_slice($service->rankIds($matchedIds, $query), 0, 6);
            if ($rankedIds !== []) {
                $results = Product::query()
                    ->whereIn('id', $rankedIds)
                    ->with(['brand', 'category.parent', 'variants' => fn ($q) => $q->where('is_active', true), 'priceTiers', 'media'])
                    ->get()
                    ->sortBy(fn (Product $p) => array_search($p->id, $rankedIds, true))
                    ->values();
            }
        }

        return view('livewire.live-search', [
            'results' => $results,
            'query' => $query,
        ]);
    }
}
