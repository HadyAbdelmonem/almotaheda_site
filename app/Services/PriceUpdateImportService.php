<?php

namespace App\Services;

use App\Models\Product;
use App\Support\ArabicNormalizer;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Price-only update from the shop's Arabic review sheet.
 *
 * Reads the product code plus a corrected price (and sale_price when such a
 * column exists), skips blank price cells, and writes ONLY price/sale_price
 * for products whose SKU matches. cost_price, stock_quantity, name, category
 * and every other field are never touched: blank cells in the full catalog
 * template would otherwise reset cost and stock to zero.
 */
final class PriceUpdateImportService
{
    public const MAX_ROWS = 5000;

    /** Accepted header labels, compared after Arabic normalization. */
    private const SKU_LABELS = ['كود المنتج', 'كود الموديل', 'model_code', 'sku'];

    private const PRICE_LABELS = ['السعر الصحيح', 'السعر الجديد', 'price'];

    private const SALE_LABELS = ['سعر العرض', 'سعر التخفيض', 'sale_price'];

    private const MAX_HEADER_SCAN = 10;

    /**
     * Locate the header row and the SKU / price / sale columns by name.
     *
     * @param  array<int, array<int, mixed>>  $rows
     * @return array{header_row: int, sku: int, price: int, sale: int|null}
     */
    public function detectColumns(array $rows): array
    {
        $limit = min(count($rows), self::MAX_HEADER_SCAN);
        for ($i = 0; $i < $limit; $i++) {
            $cells = array_map(fn ($c) => $this->label($c), array_values($rows[$i] ?? []));
            $sku = $this->findColumn($cells, self::SKU_LABELS);
            $price = $this->findColumn($cells, self::PRICE_LABELS);
            if ($sku !== null && $price !== null) {
                return [
                    'header_row' => $i,
                    'sku' => $sku,
                    'price' => $price,
                    'sale' => $this->findColumn($cells, self::SALE_LABELS),
                ];
            }
        }

        throw new InvalidArgumentException('مش لاقي عمودين «كود المنتج» و«السعر الصحيح» في أول عشر صفوف. الملف لازم يكون ملف الأسعار اللي اتبعت لك زي ما هو.');
    }

    /**
     * Pick the sheet that carries the price headers (workbooks often have a
     * second "how to use" sheet, which must not be read as data).
     *
     * @param  array<int|string, array<int, array<int, mixed>>>  $sheets
     * @return array<int, array<int, mixed>>
     */
    public function selectSheet(array $sheets): array
    {
        foreach ($sheets as $rows) {
            if (! is_array($rows) || $rows === []) {
                continue;
            }
            try {
                $this->detectColumns($rows);

                return array_values($rows);
            } catch (InvalidArgumentException) {
                continue;
            }
        }

        throw new InvalidArgumentException('مش لاقي شيت فيه عمودي «كود المنتج» و«السعر الصحيح». ارفع ملف الأسعار زي ما اتبعت لك.');
    }

    /**
     * Build the change plan without writing anything.
     *
     * @param  array<int, array<int, mixed>>  $rows
     * @return array{columns: array<string, mixed>, rows: array<int, array<string, mixed>>, summary: array<string, int>}
     */
    public function plan(array $rows): array
    {
        if (count($rows) > self::MAX_ROWS + self::MAX_HEADER_SCAN) {
            throw new InvalidArgumentException('الملف أكبر من الحد الأقصى ('.self::MAX_ROWS.' صف).');
        }

        $columns = $this->detectColumns($rows);
        $products = $this->productsBySku();

        $plan = [];
        $summary = ['change' => 0, 'same' => 0, 'blank' => 0, 'error' => 0, 'not_found' => 0, 'ambiguous' => 0];
        $seen = [];

        foreach ($rows as $index => $row) {
            if ($index <= $columns['header_row']) {
                continue;
            }

            $cells = array_values($row);
            $skuRaw = trim((string) ($cells[$columns['sku']] ?? ''));
            $priceRaw = $cells[$columns['price']] ?? null;
            $saleRaw = $columns['sale'] === null ? null : ($cells[$columns['sale']] ?? null);

            $rowNumber = $index + 1;
            $priceText = is_scalar($priceRaw) ? trim((string) $priceRaw) : '';

            if ($skuRaw === '' && $priceText === '') {
                continue; // empty row
            }

            if ($priceText === '') {
                $summary['blank']++;
                $plan[] = [
                    'row' => $rowNumber,
                    'sku' => $skuRaw,
                    'name' => '',
                    'old_price' => null,
                    'new_price' => null,
                    'delta' => null,
                    'action' => 'blank',
                    'reason' => 'السعر فاضي — السعر الحالي يفضل زي ما هو',
                ];

                continue;
            }

            $skuKey = ArabicNormalizer::normalize($skuRaw);
            if ($skuKey === '') {
                $summary['error']++;
                $plan[] = $this->row($rowNumber, $skuRaw, '', null, null, 'error', 'الصف فيه سعر من غير كود منتج');

                continue;
            }

            $price = $this->parsePrice($priceRaw);
            if ($price === null) {
                $summary['error']++;
                $plan[] = $this->row($rowNumber, $skuRaw, '', null, null, 'error', 'السعر «'.$priceText.'» مش رقم — اكتب رقم فقط (مثال: 95) بدون جنيه أو رموز');

                continue;
            }

            $sale = null;
            if ($saleRaw !== null && is_scalar($saleRaw) && trim((string) $saleRaw) !== '') {
                $sale = $this->parsePrice($saleRaw);
                if ($sale === null) {
                    $summary['error']++;
                    $plan[] = $this->row($rowNumber, $skuRaw, '', null, null, 'error', 'سعر العرض «'.trim((string) $saleRaw).'» مش رقم');

                    continue;
                }
                if ($sale >= $price) {
                    $summary['error']++;
                    $plan[] = $this->row($rowNumber, $skuRaw, '', null, null, 'error', 'سعر العرض لازم يكون أقل من السعر');

                    continue;
                }
            }

            $matches = $products[$skuKey] ?? [];
            if ($matches === []) {
                $summary['not_found']++;
                $plan[] = $this->row($rowNumber, $skuRaw, '', null, $price, 'not_found', 'الكود مش موجود في المتجر — لم يتم إنشاء أي منتج');

                continue;
            }
            if (count($matches) > 1) {
                $summary['ambiguous']++;
                $plan[] = $this->row($rowNumber, $skuRaw, '', null, $price, 'ambiguous', 'أكتر من منتج بنفس الكود — لم يتم التعديل');

                continue;
            }

            $product = $matches[0];
            $oldPrice = round((float) $product->price, 2);
            $oldSale = $product->sale_price === null ? null : round((float) $product->sale_price, 2);
            $newPrice = round($price, 2);
            $newSale = $sale === null ? $oldSale : round($sale, 2);

            if (isset($seen[$product->id])) {
                $summary['error']++;
                $plan[] = $this->row($rowNumber, $skuRaw, (string) $product->name, $oldPrice, $newPrice, 'error', 'الكود مكرر في الملف أكتر من مرة — عدّل مرة واحدة بس');

                continue;
            }
            $seen[$product->id] = true;

            $changed = abs($newPrice - $oldPrice) >= 0.005
                || ($newSale !== null && ($oldSale === null || abs($newSale - $oldSale) >= 0.005));

            if (! $changed) {
                $summary['same']++;
                $plan[] = $this->row($rowNumber, $skuRaw, (string) $product->name, $oldPrice, $newPrice, 'same', 'نفس السعر الحالي — مفيش تغيير');

                continue;
            }

            $summary['change']++;
            $plan[] = [
                'row' => $rowNumber,
                'sku' => $skuRaw,
                'name' => (string) $product->name,
                'old_price' => $oldPrice,
                'new_price' => $newPrice,
                'delta' => round($newPrice - $oldPrice, 2),
                'action' => 'change',
                'reason' => '',
                'product_id' => (int) $product->id,
                'old_sale' => $oldSale,
                'new_sale' => $newSale,
            ];
        }

        return ['columns' => $columns, 'rows' => $plan, 'summary' => $summary];
    }

    /**
     * Apply only the rows the plan marked as a real change.
     *
     * @param  array{columns: array<string, mixed>, rows: array<int, array<string, mixed>>, summary: array<string, int>}  $plan
     * @return array{updated: int, rows: array<int, array<string, mixed>>}
     */
    public function apply(array $plan): array
    {
        $changes = array_values(array_filter($plan['rows'], fn ($row) => ($row['action'] ?? '') === 'change'));
        if ($changes === []) {
            return ['updated' => 0, 'rows' => []];
        }

        return DB::transaction(function () use ($changes) {
            $applied = [];
            foreach ($changes as $row) {
                $fields = ['price' => $row['new_price']];
                if (array_key_exists('new_sale', $row) && $row['new_sale'] !== null && $row['new_sale'] !== ($row['old_sale'] ?? null)) {
                    $fields['sale_price'] = $row['new_sale'];
                }

                // Eloquent builder update: touches updated_at, fires no save hooks,
                // and writes only the columns listed here.
                Product::query()->whereKey($row['product_id'])->update($fields);

                $applied[] = $row;
            }

            return ['updated' => count($applied), 'rows' => $applied];
        });
    }

    /** @return array<string, array<int, Product>> */
    private function productsBySku(): array
    {
        $bySku = [];
        Product::query()
            ->whereNotNull('model_code')
            ->where('model_code', '!=', '')
            ->get(['id', 'model_code', 'name', 'price', 'sale_price'])
            ->each(function (Product $product) use (&$bySku) {
                $key = ArabicNormalizer::normalize((string) $product->model_code);
                if ($key === '') {
                    return;
                }
                $bySku[$key][] = $product;
            });

        return $bySku;
    }

    /** @return array<string, mixed> */
    private function row(int $row, string $sku, string $name, ?float $old, ?float $new, string $action, string $reason): array
    {
        return [
            'row' => $row,
            'sku' => $sku,
            'name' => $name,
            'old_price' => $old,
            'new_price' => $new,
            'delta' => ($old !== null && $new !== null) ? round($new - $old, 2) : null,
            'action' => $action,
            'reason' => $reason,
        ];
    }

    private function label(mixed $cell): string
    {
        if (! is_scalar($cell)) {
            return '';
        }

        $text = ArabicNormalizer::normalize((string) $cell);

        return preg_replace('/\s+/u', ' ', $text) ?? $text;
    }

    /** @param  array<int, string>  $labels */
    private function findColumn(array $cells, array $labels): ?int
    {
        $wanted = array_map(fn ($l) => $this->label($l), $labels);
        foreach ($cells as $index => $cell) {
            if (in_array($cell, $wanted, true)) {
                return (int) $index;
            }
        }

        return null;
    }

    /**
     * Parse a price cell. Accepts Arabic-Indic digits, spaces and thousands
     * separators; refuses anything that is not a single non-negative number.
     */
    private function parsePrice(mixed $raw): ?float
    {
        if ($raw === null || ! is_scalar($raw)) {
            return null;
        }

        $text = ArabicNormalizer::digitsToWestern(trim((string) $raw));
        $text = str_replace([' ', "\u{00A0}", ',', '٬'], '', $text);
        $text = str_replace(['٫'], '.', $text);

        if ($text === '' || ! is_numeric($text)) {
            return null;
        }

        $value = (float) $text;
        if ($value < 0 || $value > 99999999) {
            return null;
        }

        return $value;
    }
}
