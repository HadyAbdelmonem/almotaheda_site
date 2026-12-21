<?php

namespace App\Support;

/**
 * The store's own page copy sometimes mentions the bank transfer details in a
 * sentence the owner typed ("بيانات الحساب البنكي للتحويل: ."). With no
 * details filled in the settings that sentence printed a colon and a full
 * stop, so it is only shown when there is something to show — the stored page
 * content is left exactly as the owner wrote it.
 */
final class PageContent
{
    private const PHRASE = 'بيانات الحساب البنكي للتحويل:';

    public static function bankLine(string $html): string
    {
        if (! str_contains($html, self::PHRASE)) {
            return $html;
        }

        // The free-text note is not enough for this line: it is shown only once
        // the owner has actually filled in the bank rows (owner decision,
        // 21 Dec 2026).
        if (BankTransfer::rows() === []) {
            // Drop the whole sentence, up to and including its full stop.
            return (string) preg_replace('/\s*'.preg_quote(self::PHRASE, '/').'[^<]*\./u', '', $html, 1);
        }

        $parts = [];
        foreach (BankTransfer::rows() as $labelKey => $value) {
            $parts[] = __($labelKey).': '.e($value);
        }
        if (BankTransfer::note() !== '') {
            $parts[] = e(BankTransfer::note());
        }

        return (string) preg_replace(
            '/'.preg_quote(self::PHRASE, '/').'[^<]*\./u',
            self::PHRASE.' '.implode(' — ', $parts).'.',
            $html,
            1,
        );
    }
}
