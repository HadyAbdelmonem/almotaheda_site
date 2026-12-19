<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * سلة المحذوفات (منتجات).
 *
 * Deleting a product in the panel is a soft delete: the row keeps its
 * `deleted_at` and its photos, so the product can come back exactly as
 * it was. This page is the only place that lists those rows and the
 * only place that can destroy one for good — the permanent delete runs
 * `forceDelete()`, which takes the media rows and the files with it
 * (Spatie deletes media on a real delete, not on a soft one).
 */
class TrashedProducts extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrash;

    protected static ?string $navigationLabel = 'سلة المحذوفات';

    protected static ?string $title = 'سلة المحذوفات';

    protected static string|UnitEnum|null $navigationGroup = 'الكتالوج';

    protected static ?int $navigationSort = 12;

    protected string $view = 'filament.pages.trashed-products';

    public function getSubheading(): ?string
    {
        return 'المنتج المحذوف يبقى هنا بصوره حتى تستعيده أو تحذفه نهائيًا. الحذف النهائي لا يمكن التراجع عنه.';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Product::onlyTrashed()->with('media'))
            ->defaultSort('deleted_at', 'desc')
            // Filament 5 keeps tables in their column layout on a phone unless
            // this is set, which pushed the two row actions off the screen.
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
                    ->limit(40),
                TextColumn::make('model_code')
                    ->label('كود الموديل')
                    ->searchable(),
                TextColumn::make('category.name')
                    ->label('التصنيف')
                    ->placeholder('-'),
                TextColumn::make('price')
                    ->label('السعر')
                    ->formatStateUsing(fn ($state) => Money::admin($state)),
                TextColumn::make('stock_quantity')
                    ->label('المخزون')
                    ->formatStateUsing(fn ($state, Product $record): string => rtrim(rtrim((string) $state, '0'), '.').' '.unit_label($record->unit_code)),
                TextColumn::make('deleted_at')
                    ->label('تاريخ الحذف')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->recordActions([
                RestoreAction::make()
                    ->label('استعادة')
                    ->modalHeading('استعادة المنتج؟')
                    ->modalDescription('سيرجع المنتج إلى قائمة المنتجات بصوره كما كان.')
                    ->modalSubmitActionLabel('استعادة')
                    ->successNotificationTitle('تمت استعادة المنتج'),
                ForceDeleteAction::make()
                    ->label('حذف نهائي')
                    ->modalHeading('حذف نهائي؟')
                    ->modalDescription('سيُحذف المنتج وصوره وملفاتها نهائيًا. لا يمكن التراجع عن هذه الخطوة.')
                    ->modalSubmitActionLabel('حذف نهائي')
                    ->successNotificationTitle('تم حذف المنتج نهائيًا'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    RestoreBulkAction::make()
                        ->label('استعادة المحدد')
                        ->successNotificationTitle('تمت استعادة المنتجات المحددة'),
                    ForceDeleteBulkAction::make()
                        ->label('حذف نهائي للمحدد')
                        ->modalHeading('حذف نهائي للمنتجات المحددة؟')
                        ->modalDescription('ستُحذف المنتجات المحددة وصورها نهائيًا. لا يمكن التراجع.')
                        ->modalSubmitActionLabel('حذف نهائي')
                        ->successNotificationTitle('تم حذف المنتجات المحددة نهائيًا'),
                ]),
            ])
            ->emptyStateHeading('سلة المحذوفات فارغة')
            ->emptyStateDescription('لا توجد منتجات محذوفة الآن.');
    }
}
