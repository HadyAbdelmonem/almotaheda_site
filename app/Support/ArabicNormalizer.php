<?php

namespace App\Support;

/**
 * Arabic search normalization (spec §8.4):
 * lowercase Latin, remove tashkeel and tatweel, أ إ آ -> ا, ة -> ه,
 * ى -> ي, Arabic-Indic digits -> Western digits, collapse whitespace.
 */
final class ArabicNormalizer
{
    public static function normalize(?string $text): string
    {
        if ($text === null) {
            return '';
        }

        $text = self::digitsToWestern($text);
        $text = mb_strtolower($text, 'UTF-8');

        // Remove tatweel and Arabic diacritics (tashkeel).
        $text = preg_replace('/[\x{0640}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u', '', $text) ?? $text;

        $replacements = [
            'أ' => 'ا',
            'إ' => 'ا',
            'آ' => 'ا',
            'ٱ' => 'ا',
            'ة' => 'ه',
            'ى' => 'ي',
            'ؤ' => 'و',
            'ئ' => 'ي',
        ];
        $text = strtr($text, $replacements);

        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    /**
     * Treat a catalogue code's separators as spaces, so the same code matches
     * however it is typed: `ELSW-CAB-2X1_5`, `ELSW-CAB-2X1.5`,
     * `elsw cab 2x1 5` and `ELSW/CAB/2X1-5` all become the same words (owner
     * decision, 22 Dec 2026). Run it on both sides - the stored search text and
     * the typed query - so a product is found by any of those forms while the
     * code it was saved with is left exactly as the admin typed it.
     *
     * Only the search text is normalized this way: `catalogIdentity()` still
     * reads the raw code, so import matching and duplicate detection do not
     * change.
     */
    public static function unifySeparators(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        // Dot, underscore, hyphen, slash, backslash and the Arabic/Latin comma
        // are all the same separator to a shopper typing a model code.
        $text = preg_replace('/[._\-\/\\\\،,]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    /** Convert Arabic-Indic (٠-٩) and Eastern Arabic (۰-۹) digits to Western digits. */
    public static function digitsToWestern(string $text): string
    {
        $map = [];
        for ($i = 0; $i <= 9; $i++) {
            $map[mb_chr(0x0660 + $i)] = (string) $i; // ٠-٩
            $map[mb_chr(0x06F0 + $i)] = (string) $i; // ۰-۹
        }

        return strtr($text, $map);
    }

    /** Build a deterministic catalog identity hash (spec §5 products.catalog_identity). */
    public static function catalogIdentity(?string $modelCode, int|string|null $brandKey): string
    {
        $model = self::normalize($modelCode ?? '');
        $brand = $brandKey === null ? '' : self::normalize((string) $brandKey);

        return hash('sha256', $model.'|'.$brand);
    }
}
