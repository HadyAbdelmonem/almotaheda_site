<?php

namespace App\Filament\Resources\NewsletterSubscribers;

use App\Filament\Resources\NewsletterSubscribers\Pages\ListNewsletterSubscribers;
use App\Models\NewsletterSubscriber;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Email signup list (roadmap 2.10): who subscribed, from where, and when. */
class NewsletterSubscriberResource extends Resource
{
    protected static ?string $model = NewsletterSubscriber::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?string $modelLabel = 'مشترك';

    protected static ?string $pluralModelLabel = 'مشتركو البريد';

    protected static string|UnitEnum|null $navigationGroup = 'المحتوى';

    protected static ?int $navigationSort = 33;

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading('لا توجد نتائج')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('email')->label('البريد الإلكتروني')->searchable()->copyable(),
                TextColumn::make('source')->label('المصدر')->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'home' => 'الصفحة الرئيسية',
                        'footer' => 'الفوتر',
                        'popup' => 'نافذة الاشتراك',
                        'checkout' => 'صفحة الشراء',
                        'csv' => 'ملف مستورد',
                        'filament' => 'أُضيف من لوحة التحكم',
                        default => (string) ($state ?? '—'),
                    }),
                TextColumn::make('created_at')->label('تاريخ الاشتراك')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->recordActions([
                DeleteAction::make()->label('حذف'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNewsletterSubscribers::route('/'),
        ];
    }
}
