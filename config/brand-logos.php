<?php

// Supplied brand logos, keyed by the brand name as it appears in the catalogue.
// A brand not listed here keeps its text name. Files live in public/img/brands/.
return [
    'ABB' => ['light' => 'abb.svg'],
    'BOSCH' => ['light' => 'bosch.svg'],
    'SCHNEIDER ELECTRIC' => ['light' => 'schneider.svg'],
    'SINGER' => ['light' => 'singer.svg'],
    'MK' => ['light' => 'mk-electric.png'],
    // One brand needs a different ink on a dark bar. Both files are 400px
    // WebP now (they were 1513px PNGs, 73 KB for a 204px logo).
    'SANCHI' => ['light' => 'sanshe-japan-dark.webp', 'dark' => 'sanshe-japan.webp'],
];
