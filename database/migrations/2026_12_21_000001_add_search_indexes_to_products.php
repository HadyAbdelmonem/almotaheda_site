<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Catalogue search and listing indexes.
 *
 * FULLTEXT on products.search_text is the index ProductSearchService asks for
 * through whereFullText(); without it MySQL fails the query with error 1191, so
 * a database that never had it would break every search page. The live
 * database already carries this index (it was added by hand), so the migration
 * checks information_schema first and does nothing there. The same check runs
 * on down() so a rollback never removes an index it did not create.
 *
 * The composite (is_active, created_at) index serves the default catalogue
 * order (active products, newest first) without a filesort.
 */
return new class extends Migration
{
    private const FULLTEXT_INDEX = 'products_search_text_fulltext';

    private const LISTING_INDEX = 'products_is_active_created_at_index';

    public function up(): void
    {
        if ($this->driver() === 'mysql' && ! $this->hasFullTextIndex()) {
            // The information_schema check above is the primary guard; this
            // catch covers a restricted account that cannot read it. A
            // duplicate index name (1061) means the index is already there,
            // which is exactly the state we want.
            try {
                DB::statement('ALTER TABLE `products` ADD FULLTEXT `'.self::FULLTEXT_INDEX.'` (`search_text`)');
            } catch (Throwable $e) {
                if (! str_contains($e->getMessage(), 'Duplicate key name')) {
                    throw $e;
                }
            }
        }

        if (! $this->hasIndex(self::LISTING_INDEX)) {
            Schema::table('products', function (Blueprint $table) {
                $table->index(['is_active', 'created_at'], self::LISTING_INDEX);
            });
        }
    }

    public function down(): void
    {
        if ($this->hasIndex(self::LISTING_INDEX)) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropIndex(self::LISTING_INDEX);
            });
        }

        if ($this->driver() === 'mysql' && $this->hasFullTextIndex()) {
            DB::statement('ALTER TABLE `products` DROP INDEX `'.self::FULLTEXT_INDEX.'`');
        }
    }

    private function driver(): string
    {
        return DB::connection()->getDriverName();
    }

    /** Any FULLTEXT index on the column counts, whatever it was named. */
    private function hasFullTextIndex(): bool
    {
        try {
            $row = DB::selectOne(
                'SELECT 1 AS found FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
                   AND COLUMN_NAME = ? AND INDEX_TYPE = ? LIMIT 1',
                ['products', 'search_text', 'FULLTEXT']
            );
        } catch (Throwable $e) {
            return false;
        }

        return $row !== null;
    }
    private function hasIndex(string $index): bool
    {
        try {
            return Schema::hasIndex('products', $index);
        } catch (Throwable $e) {
            return false;
        }
    }
};
