<?php

namespace App\Support;

use App\Models\NewsletterSubscriber;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The subscriber list as a CSV the shop can open in Excel or Sheets. */
final class NewsletterCsv
{
    public static function download(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            // Excel needs the BOM to read Arabic and the header row correctly.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['email', 'source', 'created_at']);
            NewsletterSubscriber::query()->orderBy('id')->chunk(500, function ($rows) use ($out): void {
                foreach ($rows as $row) {
                    fputcsv($out, [$row->email, $row->source, optional($row->created_at)->toDateTimeString()]);
                }
            });
            fclose($out);
        }, 'newsletter-subscribers-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
