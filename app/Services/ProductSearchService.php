<?php

namespace App\Services;

use App\Models\Product;
use App\Support\ArabicNormalizer;
use Illuminate\Database\Eloquent\Builder;

/**
 * Arabic / model-code search (spec §6.4, §8.4).
 * The normalized query is split into tokens; EVERY token must match the
 * product's normalized search_text (AND behavior). Ranking: exact
 * model-code/SKU matches first, then full-token matches, then partial
 * matches. No external search engine in v1.
 */
class ProductSearchService
{
    /** @return array<int, string> normalized non-empty tokens */
    public function tokens(string $query): array
    {
        // Separators are unified on the query side too, so `ELSW-CAB-2X1.5`
        // asks for the same words as the stored `ELSW-CAB-2X1_5`
        // (see ArabicNormalizer::unifySeparators).
        $normalized = ArabicNormalizer::unifySeparators(ArabicNormalizer::normalize($query));

        return array_values(array_filter(explode(' ', $normalized), fn ($t) => $t !== ''));
    }

    /** Shortest token the FULLTEXT index carries (MariaDB innodb_ft_min_token_size). */
    private const MIN_FULLTEXT_TOKEN = 3;

    /** Constrain a product query so every token matches search_text. */
    public function applyToQuery(Builder $query, string $search): Builder
    {
        $boolean = $this->usesFullText($search) ? $this->booleanQuery($search) : null;

        return $boolean === null
            ? $this->applyLike($query, $search)
            : $query->whereFullText('search_text', $boolean, ['mode' => 'boolean']);
    }

    /**
     * The original leading-wildcard path: every token as a substring. Still
     * used for tokens too short for the index, and as the fallback when a
     * FULLTEXT search finds nothing (see callers).
     */
    public function applyLike(Builder $query, string $search): Builder
    {
        foreach ($this->tokens($search) as $token) {
            $query->where('search_text', 'like', '%'.$this->escapeLike($token).'%');
        }

        return $query;
    }

    /** True when every token is long enough for the FULLTEXT index. */
    public function usesFullText(string $search): bool
    {
        $tokens = $this->tokens($search);

        if ($tokens === []) {
            return false;
        }

        foreach ($tokens as $token) {
            if (mb_strlen($token) < self::MIN_FULLTEXT_TOKEN) {
                return false;
            }
        }

        return true;
    }

    /**
     * `+word*` for every word of every token: AND of prefix matches, which is
     * what the typeahead wants (a shopper types the start of a word).
     *
     * Tokens are split on anything that is not a letter or a digit, because
     * the index tokenizes the same way: a model code like `brk-1p-10a` is
     * three indexed words, and a query for it has to ask for three prefixes.
     * Null when a word is shorter than the index carries (2-character model
     * parts such as `1p`): the caller then uses the LIKE path, which never
     * loses a result.
     */
    private function booleanQuery(string $search): ?string
    {
        $words = [];
        foreach ($this->tokens($search) as $token) {
            $parts = preg_split('/[^\p{L}\p{N}]+/u', $token, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach ($parts as $part) {
                if (mb_strlen($part) < self::MIN_FULLTEXT_TOKEN) {
                    return null;
                }
                $words[$part] = true;
            }
        }

        if ($words === []) {
            return null;
        }

        return implode(' ', array_map(fn (string $word): string => '+'.$word.'*', array_keys($words)));
    }

    /**
     * Ids of active products whose model code or variant SKU equals the query.
     * Both columns are indexed, so this stays a cheap lookup even on a large
     * catalogue; the typeahead uses it so an exact code hit is never lost when
     * the candidate window is bounded.
     *
     * @return array<int>
     */
    public function exactMatchIds(string $search, int $limit = 10): array
    {
        $normalized = ArabicNormalizer::normalize($search);
        if ($normalized === '') {
            return [];
        }

        $variants = array_values(array_unique([$search, $normalized, mb_strtoupper($normalized)]));

        return Product::query()
            ->where('is_active', true)
            ->where(function (Builder $q) use ($variants) {
                $q->whereIn('model_code', $variants)
                    ->orWhereHas('variants', fn (Builder $v) => $v->whereIn('sku', $variants));
            })
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id')
            ->all();
    }

    /**
     * Rank an already token-matched product id set: exact model code or
     * SKU first, then products whose search_text contains every token as
     * a whole word, then the rest. Returns ids in ranked order.
     *
     * $limit caps how many of the given ids are scored, for callers that hold a
     * large match set: ranking happens in PHP, so it is bounded to the rows
     * that can actually appear on the page.
     *
     * @param  array<int>  $productIds
     * @return array<int>
     */
    public function rankIds(array $productIds, string $search, ?int $limit = null): array
    {
        if ($limit !== null && count($productIds) > $limit) {
            $productIds = array_slice($productIds, 0, $limit);
        }

        if ($productIds === []) {
            return [];
        }
        $tokens = $this->tokens($search);
        if ($tokens === []) {
            return $productIds;
        }
        $fullQuery = implode(' ', $tokens);

        $products = Product::query()
            ->whereIn('id', $productIds)
            ->with(['variants' => fn ($q) => $q->where('is_active', true)])
            ->get()
            ->keyBy('id');

        $scored = [];
        foreach ($productIds as $id) {
            $product = $products->get($id);
            if ($product === null) {
                continue;
            }
            $score = 2; // partial token match (already guaranteed by LIKE)
            $model = ArabicNormalizer::normalize((string) $product->model_code);
            $skus = $product->variants->map(fn ($v) => ArabicNormalizer::normalize((string) $v->sku))->all();
            if ($model === $fullQuery || in_array($fullQuery, $skus, true)) {
                $score = 0; // exact model code / SKU
            } else {
                $words = explode(' ', (string) $product->search_text);
                $allWholeWords = collect($tokens)->every(fn ($t) => in_array($t, $words, true));
                if ($allWholeWords) {
                    $score = 1; // full-token match
                }
            }
            $scored[] = ['id' => $id, 'score' => $score, 'sales' => (float) $product->sales_count];
        }

        usort($scored, fn ($a, $b) => $a['score'] <=> $b['score'] ?: $b['sales'] <=> $a['sales'] ?: $a['id'] <=> $b['id']);

        return array_map(fn ($row) => $row['id'], $scored);
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
