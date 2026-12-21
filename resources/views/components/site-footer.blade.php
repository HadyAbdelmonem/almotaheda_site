@php
    $footerPages = \App\Support\StorefrontNav::pages();
    $storeName = trim((string) setting('store_name', '')) ?: __('store.name');
    $phones = \App\Support\StoreContact::phones();
    $email = trim((string) setting('email', ''));
    $address = trim((string) setting('address', ''));
    $social = setting('social_links', []);
    $socialLinks = [];
    // Only a real web address becomes a link: a javascript: or data: value
    // saved by mistake would run the moment a visitor clicked it (audit,
    // 22 Dec 2026).
    $isWebUrl = fn (string $url): bool => preg_match('#^https?://#i', trim($url)) === 1;
    if (is_array($social)) {
        foreach ($social as $key => $value) {
            if (is_array($value) && ! empty($value['url']) && $isWebUrl((string) $value['url'])) {
                $socialLinks[(string) ($value['platform'] ?? $key)] = trim((string) $value['url']);
            } elseif (is_string($value) && $isWebUrl($value)) {
                $socialLinks[(string) $key] = trim($value);
            }
        }
    }
    $paymentMarks = [];
    if (setting('payment_cod_enabled', true)) { $paymentMarks[] = __('store.cod'); }
    if (setting('payment_bank_enabled', true)) { $paymentMarks[] = __('store.bank_transfer'); }
    if (setting('payment_card_enabled', false)) { $paymentMarks[] = __('store.card'); }
@endphp
{{-- Footer (spec §6.5/§10.6, M15): ink background, top wire with a slow
     pulse. All data comes from settings/pages. --}}
{{-- Bottom clearance: both floats step aside while the footer is in view,
     so the footer only needs breathing room (64px) under its last row
     instead of a band of empty dark space. --}}
<div class="bg-ink pb-16 text-white" data-site-footer>
    <x-electric.wire orientation="h" :pulse="true" dark class="block" />
    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:grid-cols-2 md:px-6 lg:grid-cols-4">
        <div>
            <p class="flex items-center gap-2 text-lg font-extrabold">
                <img src="{{ store_logo_url() }}" alt="" width="32" height="32" class="h-8 w-8 shrink-0 rounded-lg object-contain"> {{ $storeName }}
            </p>
            <p class="mt-3 text-sm leading-7 text-white/70">{{ __('store.tagline') }}</p>
            @if($socialLinks !== [])
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach($socialLinks as $platform => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center rounded-lg border border-white/25 px-3 text-sm font-semibold hover:border-primary hover:text-primary">{{ $platform }}</a>
                    @endforeach
                </div>
            @endif
        </div>
        <nav aria-label="{{ __('store.quick_links') }}">
            <h3 class="font-extrabold text-primary">{{ __('store.quick_links') }}</h3>
            <ul class="mt-3 space-y-1 text-sm">
                <li><a href="{{ url('/') }}" wire:navigate class="flex min-h-11 items-center text-white/85 hover:text-primary">{{ __('store.home') }}</a></li>
                <li><a href="{{ url('/track-order') }}" wire:navigate class="flex min-h-11 items-center text-white/85 hover:text-primary">{{ __('store.track_order') }}</a></li>
                <li><a href="{{ url('/contact') }}" wire:navigate class="flex min-h-11 items-center text-white/85 hover:text-primary">{{ __('store.contact_us') }}</a></li>
                <li><a href="{{ route('products.index') }}" wire:navigate class="flex min-h-11 items-center text-white/85 hover:text-primary">{{ __('store.all_products') }}</a></li>
                <li><a href="{{ route('brands.index') }}" wire:navigate class="flex min-h-11 items-center text-white/85 hover:text-primary">{{ __('store.all_brands') }}</a></li>
                <li><a href="{{ url('/wholesale') }}" wire:navigate class="flex min-h-11 items-center text-white/85 hover:text-primary">{{ __('store.wholesale_title') }}</a></li>
                <li><a href="{{ url('/info') }}" wire:navigate class="flex min-h-11 items-center text-white/85 hover:text-primary">الطلبات والدفع</a></li>
                <li><a href="{{ url('/branch') }}" wire:navigate class="flex min-h-11 items-center text-white/85 hover:text-primary">الفرع</a></li>
                <li><a href="{{ url('/cart') }}" wire:navigate class="flex min-h-11 items-center text-white/85 hover:text-primary">{{ __('store.cart') }}</a></li>
            </ul>
        </nav>
        @if($footerPages->isNotEmpty())
            <nav aria-label="{{ __('store.policies') }}">
                <h3 class="font-extrabold text-primary">{{ __('store.policies') }}</h3>
                <ul class="mt-3 space-y-1 text-sm">
                    @foreach($footerPages as $footerPage)
                        <li><a href="{{ url('/pages/'.$footerPage->slug) }}" wire:navigate class="flex min-h-11 items-center text-white/85 hover:text-primary">{{ $footerPage->title }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif
        <div>
            <h3 class="font-extrabold text-primary">{{ __('store.contact_us') }}</h3>
            <ul class="mt-3 space-y-2 text-sm text-white/85">
                @foreach($phones as $phone)
                    <li><a href="tel:{{ \App\Support\StoreContact::tel($phone) }}" class="tabular-nums hover:text-primary" dir="ltr">{{ $phone }}</a></li>
                @endforeach
                @if($email !== '')
                    <li><a href="mailto:{{ $email }}" class="hover:text-primary">{{ $email }}</a></li>
                @endif
                @if($address !== '')
                    <li class="leading-7">{{ $address }}</li>
                @endif
            </ul>
            @if($paymentMarks !== [])
                <div class="mt-4 flex flex-wrap gap-2" aria-label="{{ __('store.payment_methods') }}">
                    @foreach($paymentMarks as $mark)
                        <span class="rounded-md bg-white/10 px-2.5 py-1.5 text-xs font-bold">{{ $mark }}</span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
    {{-- Bottom bar: a single centered copyright line. The old in-flow
         "back to top" text link was removed by owner request (2026-11-23);
         the floating arrow button next to the WhatsApp float is the one
         back-to-top control now. Payment marks live in the contact
         column above, so nothing else shares this bar. --}}
    <div class="border-t border-white/10">
        <div class="mx-auto flex max-w-7xl items-center justify-center px-4 py-4 text-center text-xs text-white/60 md:px-6">
            <span>© {{ now()->format('Y') }} {{ $storeName }}</span>
            <a href="{{ route('photo-credits') }}" wire:navigate
               class="ms-3 text-white/45 underline decoration-white/20 underline-offset-4 hover:text-white/75">مصادر الصور</a>
        </div>
    </div>
</div>
