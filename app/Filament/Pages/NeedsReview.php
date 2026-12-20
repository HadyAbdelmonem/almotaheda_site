<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * محتاج مراجعة (Phase 11.8).
 *
 * One screen for the two catalogue problems that stop the shop looking
 * finished: a product with no photo, and a product with nothing in stock.
 * Read-only apart from a link into the product's edit page — the fix
 * belongs on the product itself, not here.
 */
class NeedsReview extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?string $navigationLabel = 'محتاج مراجعة';

    protected static ?string $title = 'محتاج مراجعة';

    protected static string|UnitEnum|null $navigationGroup = 'الكتالوج';

    protected static ?int $navigationSort = 13;

    protected string $view = 'filament.pages.needs-review';

    public static function getNavigationBadge(): ?string
    {
        $count = static::query()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public function getSubheading(): ?string
    {
        return 'المنتجات اللي ناقصها صورة أو مخزونها صفر. عدّلها من صفحة المنتج نفسها.';
    }

    public static function query(): Builder
    {
        return Product::query()
            ->with(['media', 'category', 'brand'])
            ->where(function (Builder $q): void {
                $q->whereDoesntHave('media', fn (Builder $m) => $m->where('collection_name', 'gallery'))
                    ->orWhere('stock_quantity', '<=', 0);
            });
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => static::query())
            ->defaultSort('name')
            ->stackedOnMobile()
            ->columns([
                SpatieMediaLibraryImageColumn::make('gallery')
                    ->label('الصورة')
                    ->collection('gallery')
                    ->conversion('thumb'),
                TextColumn::make('name')
                    ->label('المنتج')
                    ->searchable()
                    ->sortable()
                    ->limit(45),
                TextColumn::make('model_code')
                    ->label('كود الموديل')
                    ->searchable(),
                TextColumn::make('category.name')
                    ->label('التصنيف')
                    ->placeholder('-'),
                TextColumn::make('brand.name')
                    ->label('الماركة')
                    ->placeholder('-'),
                TextColumn::make('stock_quantity')
                    ->label('المخزون')
                    ->formatStateUsing(fn ($state, Product $record): string => rtrim(rtrim((string) $state, '0'), '.').' '.unit_label($record->unit_code)),
                TextColumn::make('price')
                    ->label('السعر')
                    ->formatStateUsing(fn ($state) => Money::admin($state)),
                TextColumn::make('review_reason')
                    ->label('المشكلة')
                    ->state(function (Product $record): string {
                        $noPhoto = $record->getMedia('gallery')->isEmpty();
                        $noStock = (float) $record->stock_quantity <= 0;

                        return match (true) {
                            $noPhoto && $noStock => 'بدون صورة وبدون مخزون',
                            $noPhoto => 'بدون صورة',
                            default => 'مخزون صفر',
                        };
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'بدون صورة وبدون مخزون' => 'danger',
                        'بدون صورة' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('problem')
                    ->label('المشكلة')
                    ->options([
                        'no_photo' => 'بدون صورة',
                        'no_stock' => 'مخزون صفر',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'no_photo' => $query->whereDoesntHave('media', fn (Builder $m) => $m->where('collection_name', 'gallery')),
                            'no_stock' => $query->where('stock_quantity', '<=', 0),
                            default => $query,
                        };
                    }),
            ])
            ->recordActions([
                Action::make('edit')
                    ->label('تعديل المنتج')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->url(fn (Product $record): string => route('filament.admin.resources.products.edit', ['record' => $record->getKey()])),
            ])
            ->emptyStateHeading('كل المنتجات مكتملة')
            ->emptyStateDescription('مفيش منتج ناقصه صورة أو مخزونه صفر.');
    }
}
