<?php

namespace App\Filament\Resources\NewsletterSubscribers\Pages;

use App\Filament\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use App\Models\NewsletterSubscriber;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListNewsletterSubscribers extends ListRecords
{
    protected static string $resource = NewsletterSubscriberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('تصدير CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->action(fn (): StreamedResponse => response()->streamDownload(function (): void {
                    $out = fopen('php://output', 'w');
                    fwrite($out, "\xEF\xBB\xBF"); // Excel reads Arabic and the header row correctly.
                    fputcsv($out, ['email', 'source', 'created_at']);
                    NewsletterSubscriber::query()->orderBy('id')->chunk(500, function ($rows) use ($out): void {
                        foreach ($rows as $row) {
                            fputcsv($out, [$row->email, $row->source, optional($row->created_at)->toDateTimeString()]);
                        }
                    });
                    fclose($out);
                }, 'newsletter-subscribers-'.now()->format('Y-m-d').'.csv')),
        ];
    }
}
