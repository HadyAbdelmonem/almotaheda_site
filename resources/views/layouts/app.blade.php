<!DOCTYPE html>
<html lang="ar" dir="rtl" data-motion="{{ setting('motion_level', 'full') }}" data-motion-owner="{{ setting('motion_level', 'full') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @isset($robots)<meta name="robots" content="{{ $robots }}">@endisset
    @php $canonicalUrl = $canonical ?? url()->current(); @endphp
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <title>{{ ($title ?? null) ? $title.($titleSuffix ?? '') : setting('store_name', __('store.name')) }}</title>
    {{-- SEO (spec §9): per-page meta description with a store fallback,
         Open Graph / Twitter cards, and owner-configured verification
         + analytics tags (rendered only when the settings are set). --}}
    <meta name="description" content="{{ $metaDescription ?? (setting('store_name', __('store.name')).' — '.__('store.tagline')) }}">
    <meta property="og:title" content="{{ $title ?? setting('store_name', __('store.name')) }}">
    <meta property="og:description" content="{{ $metaDescription ?? (setting('store_name', __('store.name')).' — '.__('store.tagline')) }}">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:locale" content="ar_EG">
    @php $ogImageUrl = $ogImage ?? url('/branding/og-card.png'); @endphp
    <meta property="og:image" content="{{ $ogImageUrl }}">
    <meta name="twitter:image" content="{{ $ogImageUrl }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title ?? setting('store_name', __('store.name')) }}">
    <meta name="twitter:description" content="{{ $metaDescription ?? (setting('store_name', __('store.name')).' — '.__('store.tagline')) }}">
    @php $scVerification = trim((string) setting('search_console_verification', '')); @endphp
    @if($scVerification !== '')
        <meta name="google-site-verification" content="{{ $scVerification }}">
    @endif
    @php $ga4Id = trim((string) setting('ga4_measurement_id', '')); @endphp
    @if($ga4Id !== '')
        <meta name="ga4-id" content="{{ $ga4Id }}">
    @endif
    @isset($jsonLd)
        @foreach((array) $jsonLd as $ld)
            <script type="application/ld+json">{!! \App\Support\Seo::encode($ld) !!}</script>
        @endforeach
    @endisset
    @if($ga4Id !== '' && isset($gaEvents) && $gaEvents !== [])
        {{-- Server-built GA4 events (allowlist payloads, spec §9A). --}}
        <script type="application/json" data-ga-events>{!! json_encode($gaEvents, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
    {{-- Cairo font: self-hosted subset is wired in the storefront phases;
         font-display: swap keeps text visible while it loads (spec §10.3). --}}
    <style>
        @font-face{font-family:'Manrope';font-weight:200 800;font-display:swap;src:url('/fonts/manrope.woff2') format('woff2')}
        @font-face{font-family:'IBM Plex Sans Arabic';font-weight:400;font-display:swap;src:url('/fonts/ibm-plex-sans-arabic-400.woff2') format('woff2')}
        @font-face{font-family:'IBM Plex Sans Arabic';font-weight:500;font-display:swap;src:url('/fonts/ibm-plex-sans-arabic-500.woff2') format('woff2')}
        @font-face{font-family:'IBM Plex Sans Arabic';font-weight:600;font-display:swap;src:url('/fonts/ibm-plex-sans-arabic-600.woff2') format('woff2')}
        @font-face{font-family:'IBM Plex Sans Arabic';font-weight:700;font-display:swap;src:url('/fonts/ibm-plex-sans-arabic-700.woff2') format('woff2')}
    </style>
    {{-- Motion level downgrade only (spec §11.3): the browser may lower the
         owner's level for reduced-motion / Save-Data / weak devices, never raise it. --}}
    <script>
        (function(d){var e=d.documentElement,m=e.dataset.motion||'full',w=window,n=navigator,c=n.connection||{};
        e.classList.add('js');
        if(w.matchMedia&&w.matchMedia('(prefers-reduced-motion: reduce)').matches){m='off'}
        else if(m==='full'&&(c.saveData||/2g$/.test(c.effectiveType||'')||(n.deviceMemory&&n.deviceMemory<=2)||(n.hardwareConcurrency&&n.hardwareConcurrency<=2))){m='lite'}
        e.dataset.motion=m})(document);
    </script>
    {{-- Day/night: applied before paint so a saved choice never flashes.
         The toggle's own wiring lives in the bundle (motion/theme.js) and is
         delegated on the document, because wire:navigate replaces the header
         node and a listener bound to the old button died with it. --}}
    <script>
        (function(){var k='safa.theme',r=document.documentElement;var t=null;try{t=localStorage.getItem(k)}catch(e){}
        if(!t){t=(window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches)?'dark':'light'}
        r.setAttribute('data-theme',t);if(t==='dark'){r.setAttribute('data-dark','')}})();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <link rel="preload" href="/fonts/manrope.woff2" as="font" type="font/woff2" crossorigin>
</head>
<body class="flex min-h-dvh flex-col bg-canvas text-body font-sans antialiased">
    {{-- Demo notice strip (owner-switchable, settings → المتجر). Above the
         header on purpose: it is the first thing a visitor reads. --}}
    {{-- The demo notice is rendered inside the header's cream strip. --}}

    <x-site-header />

    <main class="w-full flex-1">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    {{-- Floats. On a phone they sit in the page flow just above the footer so
         they never cover a card's price (measured 25px horizontal overlap at
         390/400/500); from md up they float in the corner as before.
         The WhatsApp one is persisted so it does not replay per navigation. --}}
    <style>
        /* Floats (owner report, 21 Dec 2026): the fixed corner buttons covered
           a product card's price by 25px at 390/400/500. On a phone they now
           sit in the page flow just above the footer; from 768px up the wrapper
           disappears (display:contents) and the buttons float as before. */
        @media (max-width: 767.98px) {
            .ds-floatbar { display: flex; align-items: center; justify-content: center; gap: .75rem; padding: 1.5rem 1rem 2rem; }
            /* relative, not static: the WhatsApp button's ring is absolutely
               positioned inside it, and with no positioned ancestor the ring
               stretched across the whole page. */
            .ds-floatbar [data-back-to-top] { position: relative !important; }
            /* Owner decision, 21 Dec 2026: the WhatsApp button is the shop's
               main sales button, so it keeps floating on a phone — on the left,
               where an RTL product card's price is not. */
            .ds-floatbar [data-wa-float] {
                position: fixed !important;
                left: .75rem;
                right: auto !important;
                bottom: 5rem;
            }
        }
        @media (min-width: 768px) { .ds-floatbar { display: contents; } }
    </style>
    <div class="ds-floatbar">
        @persist('whatsapp-float')
            <x-whatsapp-float />
        @endpersist
        <x-back-to-top />
    </div>

    <footer>
        <x-site-footer />
    </footer>

    {{-- Spark particle root (spec §11.5 fx.js); persisted across wire:navigate. --}}
    @persist('fx-root')
        <div id="fx-root" aria-hidden="true" style="position:fixed;inset:0;pointer-events:none;z-index:60;overflow:hidden"></div>
    @endpersist

    <x-toast />

    <script>
        // A checkout page left open too long loses its session token; Livewire
        // then answers 419 and the button simply does nothing. Say what
        // happened instead of failing silently (owner report, 21 Dec 2026).
        (function () {
            var bind = function () {
                window.Livewire.hook('request', function (payload) {
                    payload.fail(function (failure) {
                        if (failure.status !== 419) {
                            return;
                        }
                        failure.preventDefault();
                        window.dispatchEvent(new CustomEvent('toast', {
                            detail: { message: 'انتهت صلاحية الصفحة. حدّث الصفحة وحاول تاني.' }
                        }));
                    });
                });
            };
            if (window.Livewire) {
                bind();
            } else {
                document.addEventListener('livewire:init', bind);
            }
        })();
    </script>

    @livewireScripts
</body>
</html>
