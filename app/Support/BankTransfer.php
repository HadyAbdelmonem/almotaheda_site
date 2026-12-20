<?php

namespace App\Support;

/**
 * Where a customer sends a bank transfer, as the owner typed it in the
 * store settings.
 *
 * The success page after a bank-transfer order used to say nothing about
 * where the money goes, so the customer had the order number and no
 * account. Every field here is optional and comes from the settings page:
 * a row that was never filled in is not rendered at all, rather than
 * showing a blank label. `bank_transfer_details` (the free-text note the
 * checkout already shows) stays as the catch-all note.
 */
final class BankTransfer
{
    /** Settings key => translation key for the row's label, in display order. */
    private const FIELDS = [
        'bank_transfer_bank_name' => 'store.bank_name',
        'bank_transfer_account_name' => 'store.bank_account_name',
        'bank_transfer_account_number' => 'store.bank_account_number',
        'bank_transfer_instapay' => 'store.bank_instapay',
    ];

    /**
     * The rows the owner has filled in.
     *
     * @return array<string, string> label key => value, in display order
     */
    public static function rows(): array
    {
        $rows = [];
        foreach (self::FIELDS as $key => $label) {
            $value = trim((string) setting($key, ''));
            if ($value !== '') {
                $rows[$label] = $value;
            }
        }

        return $rows;
    }

    /** The free-text note from the settings, unchanged. */
    public static function note(): string
    {
        return trim((string) setting('bank_transfer_details', ''));
    }

    /** Anything at all to show the customer about where to send the money. */
    public static function hasDetails(): bool
    {
        return self::rows() !== [] || self::note() !== '';
    }
}
