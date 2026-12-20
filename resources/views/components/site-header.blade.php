@php
    $navCategories = \App\Support\StorefrontNav::categories();
    $topbarMessages = \App\Support\StorefrontNav::topbarMessages();
    $storeName = trim((string) setting('store_name', '')) ?: __('store.name');
    // Every number on the site comes from one place (App\Support\StoreContact).
    $phones = \App\Support\StoreContact::phones();
    $waNumber = \App\Support\StoreContact::whatsapp();
    // The owner's strip messages already carry the number; do not print it twice.
    $msgDigits = preg_replace('/\D+/', '', implode(' ', $topbarMessages));
    $phoneInMessages = $waNumber !== '' && str_contains($msgDigits, $waNumber);
@endphp
{{-- Global header, laid out like the design demo (/design/adnext): a cream
     strip of plain navy text links, one sticky white row in the design's
     order — moon, cart, account, logo, nav, search — and the categories on
     their own white hairline band. The old navy phone strip is gone; its
     information sits in the cream strip. --}}
<div x-data="{ mobileSearch: false, megaOpen: false, megaTimer: null }" class="ds-hdr">

    {{-- The design's cream strip, now travelling: the messages and the phone and
         WhatsApp links run as one line that loops without a seam. Two identical
         halves and a track shifted by exactly one half; the first group is the
         accessible one and every copy after it is hidden from screen readers.
         It pauses on hover or focus, and stands still (scrollable) when motion
         is off or reduced. Type size is the design's 12px. --}}
    <div class="ds-strip">
        <div class="ds-strip__in">
            <div class="ds-strip__view">
                <div class="ds-strip__track">
                    @for($half = 0; $half < 2; $half++)
                        <div class="ds-strip__half" @if($half) aria-hidden="true" @endif>
                            @for($group = 0; $group < 2; $group++)
                                <div class="ds-strip__group" @if($half || $group) aria-hidden="true" @endif>
                                    @foreach(__('store.strip_items') as $item)
                                        <span class="ds-strip__i">{{ $item }}</span>
                                    @endforeach
                                    @if($phones !== [])
                                        <a href="tel:{{ \App\Support\StoreContact::tel($phones[0]) }}" dir="ltr" class="ds-strip__link tabular-nums">{{ $phones[0] }}</a>
                                    @endif
                                    @if($waNumber !== '')
                                        <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener" class="ds-strip__link">{{ __('store.whatsapp') }}</a>
                                    @endif
                                </div>
                            @endfor
                        </div>
                    @endfor
                </div>
            </div>
        </div>
    </div>

    <header data-header class="ds-bar">
        <div class="ds-bar__in">
            {{-- Design order, right to left: moon, cart, account, logo, nav, search. --}}
            <button type="button" class="ds-burger lg:hidden"
                    onclick="document.getElementById('mobile-drawer')?.showModal()" aria-label="{{ __('store.menu') }}">
                <span></span><span></span><span></span>
            </button>

            <a href="{{ url('/') }}" wire:navigate class="ds-lock" aria-label="{{ $storeName }}">
                <img src="{{ store_logo_url() }}" alt="" width="38" height="38" class="ds-lock__img">
                <span class="ds-lock__txt"><b>الصفا</b><i>AL SAFA ELECTRIC</i></span>
            </a>

            {{-- The design's nav: home, the categories (each opening a panel of
                 its subcategories), then «المزيد» for the four pages. --}}
            <nav class="ds-menu" aria-label="{{ __('store.menu') }}">
                <a href="{{ url('/') }}" wire:navigate>{{ __('store.home') }}</a>
                @foreach($navCategories->take(7) as $category)
                    <div class="ds-mi">
                        <a href="{{ route('categories.show', $category->slug) }}" wire:navigate class="ds-mi__a">
                            {{ $category->name }}
                            <svg class="ds-mi__chev" width="9" height="9" viewBox="0 0 10 10" aria-hidden="true"><path d="M2 3.5 5 6.5 8 3.5" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
                        </a>
                        @if($category->children->isNotEmpty())
                            <div class="ds-mi__mega">
                                @foreach($category->children as $child)
                                    <a href="{{ route('categories.show', $child->slug) }}" wire:navigate>{{ $child->name }}</a>
                                @endforeach
                                <a href="{{ route('categories.show', $category->slug) }}" wire:navigate class="ds-mi__all">{{ __('store.view_all') }}</a>
                            </div>
                        @endif
                    </div>
                @endforeach
                <div class="ds-mi">
                    <button type="button" class="ds-mi__a" aria-haspopup="true">
                        {{ __('store.more') }}
                        <svg class="ds-mi__chev" width="9" height="9" viewBox="0 0 10 10" aria-hidden="true"><path d="M2 3.5 5 6.5 8 3.5" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
                    </button>
                    <div class="ds-mi__mega">
                        {{-- Categories that do not fit in the bar, then the pages. --}}
                        @foreach($navCategories->skip(7) as $category)
                            <a href="{{ route('categories.show', $category->slug) }}" wire:navigate>{{ $category->name }}</a>
                        @endforeach
                        <a href="{{ route('products.index') }}" wire:navigate>{{ __('store.catalog') }}</a>
                        <a href="{{ route('brands.index') }}" wire:navigate>{{ __('store.brands') }}</a>
                        <a href="{{ route('compare') }}" wire:navigate>{{ __('store.compare') }}</a>
                        <a href="{{ route('wholesale') }}" wire:navigate>{{ __('store.wholesale_title') }}</a>
                        <a href="{{ route('contact') }}" wire:navigate>{{ __('store.contact_us') }}</a>
                    </div>
                </div>
            </nav>

            <div class="ds-searchwrap" x-bind:class="mobileSearch ? 'is-open' : ''">
                <div class="ds-search"><livewire:live-search /></div>
            </div>

            <livewire:cart-count />

            {{-- Saved items live in the header: the wishlist (cookie for a
                 guest, account once signed in) and the comparison. --}}
            <livewire:wishlist-count />
            <livewire:compare-count />

            <a href="{{ auth()->check() ? route('account.orders') : route('login') }}" wire:navigate
               class="ds-ico" aria-label="{{ __('store.account') }}">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="8" r="3.4"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/></svg>
            </a>

            <button type="button" class="ds-ico ds-theme" aria-label="الوضع الليلي" aria-pressed="false">
                <svg class="ds-theme__moon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4 8.5 8.5 0 1 0 20 14.5z"/></svg>
                <svg class="ds-theme__sun" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M19.1 4.9l-1.4 1.4M6.3 17.7l-1.4 1.4"/></svg>
            </button>

        </div>
    </header>

    {{-- Mobile drawer (M13): native <dialog> gives focus containment,
         Escape-to-close and focus restoration for free. --}}
    <dialog id="mobile-drawer" class="mobile-drawer m-0 h-full max-h-none w-[85vw] max-w-xs bg-surface p-0 shadow-md backdrop:bg-ink/50 lg:hidden">
        <div class="flex items-center justify-between border-b border-wire px-4 py-3">
            <span class="flex min-w-0 items-center gap-2 font-extrabold text-ink">
                <img src="{{ store_logo_url() }}" alt="" width="28" height="28" class="h-7 w-7 shrink-0 rounded-md object-contain">
                <span class="truncate">{{ $storeName }}</span>
            </span>
            <button type="button" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg text-ink"
                    onclick="document.getElementById('mobile-drawer')?.close()" aria-label="{{ __('store.close') }}">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        <nav class="overflow-y-auto p-4" aria-label="{{ __('store.all_categories') }}">
            <ul class="space-y-1">
                @foreach($navCategories as $category)
                    <li>
                        @if($category->children->isNotEmpty())
                            <details class="group">
                                <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-lg px-2 font-bold text-ink">
                                    {{ $category->name }}
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="ms-auto transition-transform group-open:rotate-180"><path d="M6 9l6 6 6-6"/></svg>
                                </summary>
                                <ul class="mb-1 space-y-1 ps-9">
                                    <li><a href="{{ route('categories.show', $category->slug) }}" wire:navigate class="flex min-h-11 items-center text-sm font-semibold text-link">{{ __('store.view_all') }}</a></li>
                                    @foreach($category->children as $child)
                                        <li><a href="{{ route('categories.show', $child->slug) }}" wire:navigate class="flex min-h-11 items-center text-sm text-body">{{ $child->name }}</a></li>
                                    @endforeach
                                </ul>
                            </details>
                        @else
                            <a href="{{ route('categories.show', $category->slug) }}" wire:navigate class="flex min-h-11 items-center gap-2 rounded-lg px-2 font-bold text-ink">{{ $category->name }}</a>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="mt-4 space-y-1 border-t border-wire pt-4">
                <a href="{{ route('products.index') }}" wire:navigate class="flex min-h-11 items-center px-2 font-semibold text-body">{{ __('store.catalog') }}</a>
                <a href="{{ route('brands.index') }}" wire:navigate class="flex min-h-11 items-center px-2 font-semibold text-body">{{ __('store.brands') }}</a>
                <a href="{{ route('compare') }}" wire:navigate class="flex min-h-11 items-center px-2 font-semibold text-body">{{ __('store.compare') }}</a>
                <a href="{{ route('wishlist') }}" wire:navigate class="flex min-h-11 items-center px-2 font-semibold text-body">{{ __('store.wishlist') }}</a>
                <a href="{{ url('/track-order') }}" wire:navigate class="flex min-h-11 items-center px-2 font-semibold text-body">{{ __('store.track_order') }}</a>
                <a href="{{ route('contact') }}" wire:navigate class="flex min-h-11 items-center px-2 font-semibold text-body">{{ __('store.contact_us') }}</a>
                <a href="{{ route('wholesale') }}" wire:navigate class="flex min-h-11 items-center px-2 font-semibold text-body">{{ __('store.wholesale_title') }}</a>
                @foreach($phones as $phone)
                    <a href="tel:{{ \App\Support\StoreContact::tel($phone) }}" class="flex min-h-11 items-center px-2 font-semibold text-body" dir="ltr"><span class="tabular-nums">{{ $phone }}</span></a>
                @endforeach
            </div>
        </nav>
    </dialog>
</div>
