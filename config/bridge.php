<?php

return [
    'key' => env('BRIDGE_KEY', ''),
    'dukkonos_url' => env('DUKKANOS_URL', 'https://dukkanos.alwaysdata.net'),
    'dukkonos_key' => env('DUKKANOS_KEY', ''),
    'enabled' => (bool) env('DUKKANOS_BRIDGE_ENABLED', false),
    // Order push (checkout path): generous, a lost sale is worse than a
    // slow one.
    'timeout' => (int) env('DUKKANOS_TIMEOUT', 8),
    // The two pull calls run AFTER the response is sent, but they still hold
    // a PHP worker on a host with a small pool: 4 s each instead of 8
    // (audit, 18 Dec 2026).
    'pull_timeout' => (int) env('DUKKANOS_PULL_TIMEOUT', 4),
    // Products created in DukkanOS before this moment are not pushed: turning
    // the catalog sync on must not dump the whole shop catalog onto the site.
    'catalog_since' => env('DUKKANOS_CATALOG_SINCE', ''),
];
