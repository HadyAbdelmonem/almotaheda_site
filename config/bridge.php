<?php

return [
    'key' => env('BRIDGE_KEY', ''),
    'dukkonos_url' => env('DUKKANOS_URL', 'https://dukkanos.alwaysdata.net'),
    'dukkonos_key' => env('DUKKANOS_KEY', ''),
    'enabled' => (bool) env('DUKKANOS_BRIDGE_ENABLED', false),
    'timeout' => (int) env('DUKKANOS_TIMEOUT', 8),
    // Products created in DukkanOS before this moment are not pushed: turning
    // the catalog sync on must not dump the whole shop catalog onto the site.
    'catalog_since' => env('DUKKANOS_CATALOG_SINCE', ''),
];
