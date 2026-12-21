<?php

namespace App\Support;

/**
 * The shop's own phone and WhatsApp number, in one place.
 *
 * Every number the site shows or links to comes from here: the header strip,
 * the footer, the contact page, the branch page, the product page, the
 * floating buttons, the login page, structured data and the order email.
 *
 * Order of truth:
 *   1. `phones` in the store settings (the owner's list, first entry shown)
 *   2. `whatsapp_number` in the store settings, when the list is empty
 *   3. DEFAULT_PHONE below - the only hardcoded number in the codebase
 *
 * WhatsApp links fall back the other way: the `whatsapp_number` setting when
 * it is set, otherwise the phone above, so a single setting is never required
 * in two places.
 */
final class StoreContact
{
    /** The one fallback, used only when the settings carry no number at all. */
    public const DEFAULT_PHONE = '01033808633';

    /** The shop's address, used when the `address` setting has not been filled in. */
    public const DEFAULT_ADDRESS = 'القاهرة، التجمع الخامس، الحي الثالث، مول عنابة، محل الصفا';

    /** Opening hours, in the owner's own words. */
    public const DEFAULT_HOURS = 'من ٨ صباحًا لـ١٠ مساءً كل يوم';

    /** The shop's published email address. */
    public const DEFAULT_EMAIL = 'alsafaelectric2027@gmail.com';

    /** @return list<string> every number the owner has published, in order */
    public static function phones(): array
    {
        $phones = setting('phones', []);
        $phones = is_array($phones) ? $phones : [$phones];

        $clean = [];
        foreach ($phones as $phone) {
            $phone = trim((string) $phone);
            if ($phone !== '') {
                $clean[] = $phone;
            }
        }

        if ($clean !== []) {
            return $clean;
        }

        // No published list: show the WhatsApp number instead, in the local
        // form a visitor can dial (201033808633 -> 01033808633).
        $whatsapp = preg_replace('/\D+/', '', (string) setting('whatsapp_number', '')) ?? '';

        if ($whatsapp !== '') {
            return [str_starts_with($whatsapp, '20') && strlen($whatsapp) === 12
                ? '0'.substr($whatsapp, 2)
                : $whatsapp];
        }

        return [self::DEFAULT_PHONE];
    }

    /** The number shown to visitors (header, footer, contact, product). */
    public static function phone(): string
    {
        return self::phones()[0];
    }

    /**
     * Dialable form for a tel: link.
     *
     * Always international (`+201033808633`) so the link works from any phone,
     * whichever form the setting was written in: 01033808633, 201033808633,
     * +20 103 380 8633 and 0020... all become +201033808633.
     */
    public static function tel(?string $phone = null): string
    {
        $digits = preg_replace('/\D+/', '', $phone ?? self::phone()) ?? '';

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        // A local Egyptian number (0 + 10 digits) needs its country code.
        if (str_starts_with($digits, '0')) {
            $digits = '20'.ltrim($digits, '0');
        }

        return $digits === '' ? '' : '+'.$digits;
    }

    /** WhatsApp number in wa.me form: digits only, international. */
    public static function whatsapp(): string
    {
        $whatsapp = preg_replace('/\D+/', '', (string) setting('whatsapp_number', '')) ?? '';

        if ($whatsapp !== '') {
            return $whatsapp;
        }

        // tel() already returns the international form without a plus.
        return ltrim(self::tel(), '+');
    }

    /**
     * Replace the {phone}, {tel}, {whatsapp}, {address}, {hours} and {email}
     * tokens in owner-written text (CMS pages, settings prose) with the live
     * values, so a detail typed once in a page body still follows the store
     * settings.
     */
    public static function tokens(?string $text): string
    {
        $text = (string) $text;

        if (! str_contains($text, '{')) {
            return $text;
        }

        return str_replace(
            ['{phone}', '{tel}', '{whatsapp}', '{address}', '{hours}', '{email}'],
            [self::phone(), self::tel(), self::whatsapp(), self::address(), self::hours(), self::email()],
            $text,
        );
    }

    /** Ready-made wa.me URL, with the message pre-filled when given. */
    public static function whatsappUrl(?string $message = null): string
    {
        $url = 'https://wa.me/'.self::whatsapp();

        return $message === null || $message === '' ? $url : $url.'?text='.urlencode($message);
    }

    /**
     * The shop's full address, as one line: the `address` setting when the
     * owner has written one, otherwise the address the shop is known by.
     * The branch page, the contact page, the pickup note and the structured
     * data all read it from here so they can never disagree.
     */
    public static function address(): string
    {
        $address = trim((string) setting('address', ''));

        return $address !== '' ? $address : self::DEFAULT_ADDRESS;
    }

    /** Opening hours: the `working_hours` setting, else the shop's own hours. */
    public static function hours(): string
    {
        $hours = trim((string) setting('working_hours', ''));

        return $hours !== '' ? $hours : self::DEFAULT_HOURS;
    }

    /** The published email address: the `email` setting, else the shop's own. */
    public static function email(): string
    {
        $email = trim((string) setting('email', ''));

        return $email !== '' ? $email : self::DEFAULT_EMAIL;
    }

    /**
     * The Google Maps embed the branch and contact pages show.
     *
     * `map_embed` is whatever the owner pasted in the settings: a full <iframe>
     * snippet copied from Google Maps, or just its src. Only an https Google
     * Maps URL is ever rendered (it is owner input, but it still ends up as a
     * frame on a public page, so anything else is ignored), and with nothing
     * usable stored the map is built from the address, which keeps the pin on
     * the shop rather than on a hand-made URL.
     */
    public static function mapEmbedUrl(): ?string
    {
        $raw = trim((string) setting('map_embed', ''));

        if ($raw !== '') {
            if (preg_match('/src\s*=\s*["\']([^"\']+)["\']/i', $raw, $match) === 1) {
                $raw = html_entity_decode($match[1], ENT_QUOTES);
            }

            if (self::isMapsUrl($raw)) {
                return $raw;
            }
        }

        $address = self::address();

        return $address === ''
            ? null
            : 'https://maps.google.com/maps?q='.rawurlencode($address).'&output=embed&hl=ar&z=16';
    }

    /** True for an https Google Maps URL (google.com, maps.google.com, ...google.com.eg). */
    private static function isMapsUrl(string $url): bool
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https') {
            return false;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));

        foreach (['google.com', 'google.com.eg'] as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }
}
