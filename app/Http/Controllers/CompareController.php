<?php

namespace App\Http\Controllers;

use App\Services\CompareService;
use Illuminate\Contracts\View\View;

/** Side-by-side comparison (roadmap 8.1). */
class CompareController extends Controller
{
    public function index(CompareService $compare): View
    {
        $products = $compare->products();

        // One row per spec label that any compared product carries; a product
        // without that spec shows an honest dash rather than a blank cell.
        $rows = [];
        foreach ($products as $product) {
            $specs = [];
            foreach ($product->attributeValues as $value) {
                if ($value->attribute !== null) {
                    $specs[$value->attribute->name_ar] = $value->displayValue();
                }
            }
            $rows[$product->id] = $specs;
        }
        $labels = [];
        foreach ($rows as $specs) {
            foreach (array_keys($specs) as $label) {
                $labels[$label] = true;
            }
        }

        return view('compare.index', [
            'products' => $products,
            'specRows' => $rows,
            'specLabels' => array_keys($labels),
            'title' => __('store.compare'),
            'canonical' => route('compare'),
            'robots' => 'noindex,follow',
        ]);
    }
}
