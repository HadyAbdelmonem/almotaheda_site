<?php

namespace App\Http\Middleware;

use App\Models\Product;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * One canonical product URL: "/products/{slug}-{id}".
 *
 * The page used to live at "/products/{slug}". An old bookmark, a link a
 * customer copied before a rename, and a slug typed by hand all still open the
 * product, but each answers a 301 to the canonical form so a search engine
 * keeps one address per product (owner decision, 22 Dec 2026).
 *
 * An inactive or unknown product is left to the page, which answers 404.
 */
class CanonicalProductUrl
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) $request->route('productKey');
        $product = Product::findByUrlKey($key);

        if ($product === null) {
            return $next($request);
        }

        if ($key !== $product->urlKey()) {
            $target = route('products.show', $product);

            // Keep utm_* and friends: an old campaign link must not lose its
            // tracking just because it was written before the change.
            if ($request->getQueryString() !== null) {
                $target .= '?'.$request->getQueryString();
            }

            return redirect()->to($target, 301);
        }

        // Hand the resolved row to the page: one lookup per request, not two.
        $request->attributes->set('product', $product);

        return $next($request);
    }
}
