<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Support\Seo;
use Illuminate\Contracts\View\View;

/**
 * All brands in one page (roadmap 2.6 → 4.4). A brand with nothing published
 * in it is not offered, the same rule the category menu follows, so the page
 * never lists a dead end.
 */
class BrandIndexController extends Controller
{
    public function index(): View
    {
        $brands = Brand::query()
            ->where('is_active', true)
            ->with('media')
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->filter(fn (Brand $brand) => $brand->products_count > 0)
            ->values();

        return view('brands.index', [
            'brands' => $brands,
            'title' => __('store.brands_we_deal_with'),
            'metaDescription' => __('store.brands_lede'),
            'canonical' => route('brands.index'),
            'jsonLd' => [Seo::breadcrumbJsonLd([
                ['label' => __('store.home'), 'url' => url('/')],
                ['label' => __('store.brands_we_deal_with'), 'url' => route('brands.index')],
            ])],
        ]);
    }
}
