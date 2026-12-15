<?php

return [
    'key' => env('BRIDGE_KEY', ''),
    'dukkonos_url' => env('DUKKANOS_URL', 'https://dukkanos.alwaysdata.net'),
    'dukkonos_key' => env('DUKKANOS_KEY', ''),
    'enabled' => (bool) env('DUKKANOS_BRIDGE_ENABLED', false),
    'timeout' => (int) env('DUKKANOS_TIMEOUT', 8),
];
