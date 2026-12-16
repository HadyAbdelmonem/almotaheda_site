<?php

namespace App\Exceptions;

use Exception;

/**
 * Order creation was rejected during final transactional
 * revalidation (spec §5B). $errorKey is a `store.*` translation key;
 * $productName optionally names the offending line in Arabic.
 */
class OrderException extends Exception
{
    public function __construct(
        public readonly string $errorKey,
        public readonly ?string $productName = null,
    ) {
        parent::__construct($errorKey);
    }

    public function translatedMessage(): string
    {
        $product = (string) ($this->productName ?? '');

        // Some refusals name no single line (a bridge or stock refusal that
        // carries no product). Never show the shopper an empty quoted name.
        if ($product === '') {
            $generic = match ($this->errorKey) {
                'order_error_stock' => 'order_error_stock_generic',
                'order_error_unavailable' => 'order_error_unavailable_generic',
                default => null,
            };

            if ($generic !== null) {
                return __('store.'.$generic);
            }
        }

        return __('store.'.$this->errorKey, ['product' => $product]);
    }
}
