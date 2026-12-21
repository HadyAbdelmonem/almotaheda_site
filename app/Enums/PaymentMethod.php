<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case BankTransfer = 'bank_transfer';
    case Card = 'card';

    public function label(): string
    {
        return match ($this) {
            self::Cod => 'الدفع عند الاستلام',
            self::BankTransfer => 'تحويل فوري يدوي (إنستاباي / فودافون كاش)',
            self::Card => 'بطاقة ائتمان',
        };
    }

    /**
     * The same method in English, for the surfaces that are not Arabic
     * (admin exports, API payloads, anything added later). The storefront is
     * Arabic-only, so this is never rendered on the site itself.
     */
    public function labelEn(): string
    {
        return match ($this) {
            self::Cod => 'Cash on Delivery',
            self::BankTransfer => 'Instant Transfer (InstaPay / Vodafone Cash)',
            self::Card => 'Card',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Cod => 'green',
            self::BankTransfer => 'blue',
            self::Card => 'violet',
        };
    }
}
