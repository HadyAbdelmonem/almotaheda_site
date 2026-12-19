@php
    $footerPages = \App\Support\StorefrontNav::pages();
    $storeName = trim((string) setting('store_name', '')) ?: __('store.name');
    $phones = setting('phones', []);
    $phones = is_array($phones) ? array_values(array_filter(array_map(fn ($p) => trim((string) $p), $phones))) : [];
    $email = trim((string) setting('email', ''));
    $address = trim((string) setting('address', ''));
    $social = setting('social_links', []);
    $socialLinks = [];
    if (is_array($social)) {
        foreach ($social as $key => $value) {
            if (is_array($value) && ! empty($value['url'])) {
                $socialLinks[(string) ($value['platform'] ?? $key)] = (string) $value['url'];
            } elseif (is_string($value) && trim($value) !== '') {
                $socialLinks[(string) $key] = trim($value);
            }
        }
    }
    $paymentMarks = [];
    if (setting('payment_cod_enabled', true)) { $paymentMarks[] = __('store.cod'); }
    if (setting('payment_bank_enabled', true)) { $paymentMarks[] = __('store.bank_transfer'); }
    if (setting('payment_card_enabled', false)) { $paymentMarks[] = __('store.card'); }
@endphp
{{-- Footer (design/v1): ink field, four columns, one hairline, one line of
     small print. Nothing in it repeats the promise strip. --}}
<footer class="sf-footer">
    <div class="sf-shell">
        <div class="sf-footer__grid">
            <div>
                <p class="flex items-center gap-2 text-base font-extrabold text-white">
                    <img src="{{ store_logo_url() }}" alt="" width="32" height="32" class="h-8 w-8 shrink-0 object-contain">
                    {{ $storeName }}
                </p>
                <p class="mt-3 text-sm leading-7">{{ __('store.tagline') }}</p>
                @if($socialLinks !== [])
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach($socialLinks as $platform => $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener" class="inline-flex min-h-9 items-center rounded-lg border border-white/20 px-3 text-xs font-semibold hover:border-amber">{{ $platform }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
            <nav aria-label="{{ __('store.quick_links') }}">
                <h3 class="sf-footer__title">{{ __('store.quick_links') }}</h3>
                <a href="{{ url('/') }}" wire:navigate class="sf-footer__link">{{ __('store.home') }}</a>
                <a href="{{ url('/track-order') }}" wire:navigate class="sf-footer__link">{{ __('store.track_order') }}</a>
                <a href="{{ url('/contact') }}" wire:navigate class="sf-footer__link">{{ __('store.contact_us') }}</a>
                <a href="{{ url('/wholesale') }}" wire:navigate class="sf-footer__link">{{ __('store.wholesale_title') }}</a>
                <a href="{{ url('/cart') }}" wire:navigate class="sf-footer__link">{{ __('store.cart') }}</a>
            </nav>
            @if($footerPages->isNotEmpty())
                <nav aria-label="{{ __('store.policies') }}">
                    <h3 class="sf-footer__title">{{ __('store.policies') }}</h3>
                    @foreach($footerPages as $footerPage)
                        <a href="{{ url('/pages/'.$footerPage->slug) }}" wire:navigate class="sf-footer__link">{{ $footerPage->title }}</a>
                    @endforeach
                </nav>
            @endif
            <div>
                <h3 class="sf-footer__title">{{ __('store.contact_us') }}</h3>
                @foreach($phones as $phone)
                    <a href="tel:{{ preg_replace('/\D+/', '', $phone) }}" class="sf-footer__link tabular-nums" dir="ltr">{{ $phone }}</a>
                @endforeach
                @if($email !== '')
                    <a href="mailto:{{ $email }}" class="sf-footer__link">{{ $email }}</a>
                @endif
                @if($address !== '')
                    <p class="py-1 text-sm leading-7">{{ $address }}</p>
                @endif
                @if($paymentMarks !== [])
                    <div class="mt-3 flex flex-wrap gap-2" aria-label="{{ __('store.payment_methods') }}">
                        @foreach($paymentMarks as $mark)
                            <span class="rounded-md border border-white/15 px-2 py-1 text-[11px] font-bold">{{ $mark }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
        <div class="sf-footer__bottom">
            <x-demo-notice variant="line" />
            <span>© {{ now()->format('Y') }} {{ $storeName }}</span>
        </div>
    </div>
</footer>
