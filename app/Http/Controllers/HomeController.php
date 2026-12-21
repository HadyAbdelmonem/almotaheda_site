<?php

namespace App\Http\Controllers;

use App\Enums\BannerPosition;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Support\Seo;
use App\Support\StorefrontNav;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Homepage data (spec §6.5/§10.6). Everything is database-driven and
 * cached under `home_sections`; model observers in AppServiceProvider
 * invalidate the key when catalog/banner data changes. Empty sections
 * are hidden by the view — nothing is invented.
 */
class HomeController extends Controller
{
    public function index(): View
    {
        try {
            // Only IDs are cached: caching Eloquent collections serializes
            // whole model graphs into the file cache, which can come back
            // as __PHP_Incomplete_Class on some PHP/OPcache setups (seen on
            // PHP 8.5/XAMPP). IDs serialize safely; rows are re-hydrated in
            // the cached order with fresh queries.
            $ids = Cache::rememberForever('home_sections', function () {
                $bannerIds = fn (BannerPosition $position, int $limit) => Banner::query()
                    ->where('position', $position)
                    ->where('is_active', true)
                    ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                    ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
                    ->orderBy('sort_order')
                    ->limit($limit)
                    ->pluck('id')
                    ->all();

                $productIds = fn ($order) => $order(Product::query()->where('is_active', true))
                    ->limit(10)
                    ->pluck('id')
                    ->all();

                // Best sellers (owner fix, 2026-11-27): products with REAL
                // sales lead, ordered by sales_count; the row is then
                // filled up to 10 with the newest active products so the
                // carousel is never a single lonely card on a young store
                // with little sales history. As real orders accumulate,
                // actual best sellers take the row over automatically.
                $bestSellerIds = Product::query()->where('is_active', true)
                    ->where('sales_count', '>', 0)
                    ->orderByDesc('sales_count')->orderByDesc('id')
                    ->limit(10)
                    ->pluck('id')
                    ->all();

                // sales_count only moves when an order is delivered, so a shop
                // that has taken orders but delivered none has no best sellers
                // at all. The next honest signal is what customers actually
                // ordered, counted from the orders themselves.
                if (count($bestSellerIds) < 10) {
                    $orderedIds = DB::table('order_items')
                        ->join('orders', 'orders.id', '=', 'order_items.order_id')
                        ->whereNotIn('orders.status', ['cancelled', 'returned'])
                        ->whereNotNull('order_items.product_id')
                        ->whereNotIn('order_items.product_id', $bestSellerIds)
                        ->groupBy('order_items.product_id')
                        ->orderByRaw('SUM(order_items.quantity) DESC')
                        ->limit(10 - count($bestSellerIds))
                        ->pluck('order_items.product_id')
                        ->map(fn ($id) => (int) $id)
                        ->all();
                    $bestSellerIds = [...$bestSellerIds, ...$orderedIds];
                }

                // Still short: the row is completed with the catalogue's
                // longest-standing products and never with the newest ones, so
                // «الأكثر مبيعًا» can't end up a copy of «وصل حديثًا» (it did:
                // nine of ten cards were the same).
                if (count($bestSellerIds) < 10) {
                    $newestIds = Product::query()->where('is_active', true)
                        ->orderByDesc('created_at')->orderByDesc('id')
                        ->limit(10)
                        ->pluck('id')
                        ->all();
                    $fillIds = Product::query()->where('is_active', true)
                        ->whereNotIn('id', [...$bestSellerIds, ...$newestIds])
                        ->orderBy('id')
                        ->limit(10 - count($bestSellerIds))
                        ->pluck('id')
                        ->all();
                    $bestSellerIds = [...$bestSellerIds, ...$fillIds];
                }

                return [
                    // No cap: the hero is the owner's own banner list, and he
                    // adds as many as he wants from the admin.
                    'heroBanners' => $bannerIds(BannerPosition::Hero, 50),
                    'promoBanners' => $bannerIds(BannerPosition::Promo, 3),
                    'brands' => Brand::query()->where('is_active', true)->orderBy('sort_order')->pluck('id')->all(),
                    'bestSellers' => $bestSellerIds,
                    'newArrivals' => $productIds(fn ($q) => $q->orderByDesc('created_at')->orderByDesc('id')),
                ];
            });

            $inOrder = fn ($models, array $orderedIds) => collect($orderedIds)
                ->map(fn ($id) => $models->get($id))
                ->filter()
                ->values();

            $bannerById = Banner::query()->whereIn('id', [...$ids['heroBanners'], ...$ids['promoBanners']])->get()->keyBy('id');
            $brandById = Brand::query()->whereIn('id', $ids['brands'])->with('media')->get()->keyBy('id');
            $productById = Product::query()
                ->whereIn('id', [...$ids['bestSellers'], ...$ids['newArrivals']])
                ->with(['brand', 'category.parent', 'media', 'variants' => fn ($q) => $q->where('is_active', true), 'priceTiers'])
                ->get()
                ->keyBy('id');

            $data = [
                'heroBanners' => $inOrder($bannerById, $ids['heroBanners']),
                'promoBanners' => $inOrder($bannerById, $ids['promoBanners']),
                'brands' => $inOrder($brandById, $ids['brands']),
                'bestSellers' => $inOrder($productById, $ids['bestSellers']),
                'newArrivals' => $inOrder($productById, $ids['newArrivals']),
            ];
        } catch (\Throwable) {
            // Content tables may not exist yet (e.g. during initial setup).
            $data = [
                'heroBanners' => collect(),
                'promoBanners' => collect(),
                'brands' => collect(),
                'bestSellers' => collect(),
                'newArrivals' => collect(),
            ];
        }

        // Real catalogue counts for the home stats strip (roadmap 2.2).
        // Branches has no table: the store has one showroom, and a setting
        // wins if one is ever added.
        try {
            $stats = [
                'products' => Product::query()->where('is_active', true)->count(),
                // Same rule as the brands page (BrandIndexController): a brand
                // with nothing published in it is not offered there, so the
                // home counter must not be one higher than the page it links to.
                'brands' => Brand::query()
                    ->where('is_active', true)
                    ->whereHas('products', fn ($q) => $q->where('is_active', true))
                    ->count(),
                'categories' => Category::query()->where('is_active', true)->whereNull('parent_id')->count(),
                'branches' => (int) setting('branches_count', 1),
            ];
        } catch (\Throwable) {
            $stats = ['products' => 0, 'brands' => 0, 'branches' => 0];
        }

        return view('home', array_merge($data, [
            'stats' => $stats,
            'faqs' => $this->faqs(),
            'categories' => StorefrontNav::categories(),
            'title' => trim((string) setting('store_name', '')) ?: __('store.name'),
            'metaDescription' => (trim((string) setting('store_name', '')) ?: __('store.name')).' — '.__('store.tagline'),
            'canonical' => url('/'),
            'jsonLd' => [Seo::organizationJsonLd()],
        ]));
    }

    /**
     * The shop's own FAQ (roadmap 2.9): the questions and answers already
     * written on the «الأسئلة الشائعة» page, read from that page so the home
     * page never carries a second copy that can drift. The page stores them
     * as <h2>question</h2><p>answer</p> pairs.
     *
     * @return array<int, array{question: string, answer: string}>
     */
    private function faqs(int $limit = 6): array
    {
        try {
            $page = \App\Models\Page::query()->where('slug', 'faq')->where('is_active', true)->first();
            if ($page === null || blank($page->content)) {
                return [];
            }

            $parts = preg_split('/<h[23][^>]*>/i', (string) $page->content) ?: [];
            array_shift($parts);

            $pairs = [];
            foreach ($parts as $part) {
                $split = preg_split('/<\/h[23]>/i', $part, 2) ?: [];
                if (count($split) < 2) {
                    continue;
                }
                $question = trim(strip_tags($split[0]));
                $answer = trim($split[1]);
                if ($question === '' || $answer === '') {
                    continue;
                }
                $pairs[] = ['question' => $question, 'answer' => $answer];
                if (count($pairs) >= $limit) {
                    break;
                }
            }

            return $pairs;
        } catch (\Throwable) {
            return [];
        }
    }
}
