@php
    $navCategories = \App\Support\StorefrontNav::categories();
    $topbarMessages = \App\Support\StorefrontNav::topbarMessages();
    $storeName = trim((string) setting('store_name', '')) ?: __('store.name');
    $phones = setting('phones', []);
    $phones = is_array($phones) ? array_values(array_filter(array_map(fn ($p) => trim((string) $p), $phones))) : [];
@endphp
{{-- Global header (roadmap 1.2): marquee, brand lockup, live search, wishlist
     and cart counters, day/night toggle, nav strip and mobile drawer. --}}
<div x-data="{ mobileSearch: false, megaOpen: false, megaTimer: null }" class="ds-hdr">

    @if($topbarMessages !== [])
        <div class="ds-marq">
            <p class="ds-marq__one">
                {{ $topbarMessages[0] }}
                <x-icons.zap :size="13" class="ds-marq__zap" />
            </p>
            <div class="ds-marq__track ambient" tabindex="0" aria-label="{{ $topbarMessages[0] }}">
                <div class="marquee-track">
                    @foreach([0, 1] as $copy)
                        <div class="ds-marq__set" @if($copy === 1) aria-hidden="true" @endif>
                            @foreach($topbarMessages as $message)
                                <span>{{ $message }}<x-icons.zap :size="13" class="ds-marq__zap" /></span>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <div data-header class="ds-bar">
        <div class="ds-bar__in">
            <button type="button" class="ds-burger lg:hidden"
                    onclick="document.getElementById('mobile-drawer')?.showModal()" aria-label="{{ __('store.menu') }}">
                <span></span><span></span><span></span>
            </button>

            <a href="{{ url('/') }}" wire:navigate class="ds-lock" aria-label="{{ $storeName }}">
                <img src="{{ store_logo_url() }}" alt="" width="34" height="34" class="ds-lock__img">
                <span class="ds-lock__txt"><b>الصفا</b><i>AL SAFA ELECTRIC</i></span>
            </a>

            <div class="ds-searchwrap" x-bind:class="mobileSearch ? 'is-open' : ''">
                <div class="ds-search"><livewire:live-search /></div>
            </div>

            <button type="button" class="ds-ico ds-theme" aria-label="الوضع الليلي" aria-pressed="false">
                <svg class="ds-theme__moon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4 8.5 8.5 0 1 0 20 14.5z"/></svg>
                <svg class="ds-theme__sun" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M19.1 4.9l-1.4 1.4M6.3 17.7l-1.4 1.4"/></svg>
            </button>

            <livewire:wishlist-count />

            <livewire:compare-count />

            <livewire:cart-count />

            <a href="{{ auth()->check() ? route('account.orders') : route('login') }}" wire:navigate
               class="ds-ico" aria-label="{{ __('store.account') }}">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="8" r="3.4"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/></svg>
            </a>

            @if($phones !== [])
                <a href="tel:{{ preg_replace('/\D+/', '', $phones[0]) }}" class="ds-phone" dir="ltr">
                    <span class="tabular-nums">{{ $phones[0] }}</span>
                </a>
            @endif
        </div>
    </div>

    {{-- Desktop dark nav strip + mega menu (M12). --}}
    <nav class="relative z-30 hidden bg-ds-navy lg:block" aria-label="{{ __('store.all_categories') }}">
        <div class="mx-auto flex max-w-7xl items-stretch px-6">
            <button type="button"
                    class="flex min-h-11 items-center gap-2 bg-ds-gold px-4 font-extrabold text-[#0b2545]"
                    x-on:mouseenter="clearTimeout(megaTimer); megaTimer = setTimeout(() => megaOpen = true, 120)"
                    x-on:mouseleave="clearTimeout(megaTimer); megaTimer = setTimeout(() => megaOpen = false, 120)"
                    x-on:click="megaOpen = !megaOpen" x-bind:aria-expanded="megaOpen.toString()">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                {{ __('store.all_categories') }}
            </button>
            @foreach($navCategories as $category)
                <a href="{{ route('categories.show', $category->slug) }}" wire:navigate
                   class="flex min-h-11 items-center gap-2 px-3 text-sm font-semibold text-white hover:text-ds-gold">
                    @if($category->effectiveIcon())
                        <x-electric.tool-icon :name="$category->effectiveIcon()" animate="none" :size="18" class="text-primary" />
                    @endif
                    {{ $category->name }}
                </a>
            @endforeach
        </div>
        {{-- Mega menu panel: fade + 8px slide, 150ms. --}}
        <div x-show="megaOpen" x-cloak
             x-transition:enter="motion-any:transition motion-any:duration-150"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-on:mouseenter="clearTimeout(megaTimer); megaOpen = true"
             x-on:mouseleave="megaTimer = setTimeout(() => megaOpen = false, 120)"
             x-on:keydown.escape="megaOpen = false"
             class="absolute inset-x-0 top-full bg-surface shadow-md">
            <div class="mx-auto grid max-w-7xl grid-cols-3 gap-6 px-6 py-6 xl:grid-cols-4">
                @foreach($navCategories as $category)
                    <div>
                        <a href="{{ route('categories.show', $category->slug) }}" wire:navigate class="flex items-center gap-2 font-extrabold text-ink hover:text-link">
                            @if($category->effectiveIcon())
                                <x-electric.tool-icon :name="$category->effectiveIcon()" animate="hover" :size="22" class="text-primary-600" />
                            @endif
                            {{ $category->name }}
                        </a>
                        @if($category->children->isNotEmpty())
                            <ul class="mt-2 space-y-1">
                                @foreach($category->children as $child)
                                    <li><a href="{{ route('categories.show', $child->slug) }}" wire:navigate class="text-sm text-body hover:text-link hover:underline">{{ $child->name }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </nav>

    {{-- Mobile drawer (M13): native <dialog> gives focus containment,
         Escape-to-close and focus restoration for free. Slides from the
         inline-start edge (right in RTL); accordions use <details>, so
         no height animation is involved. --}}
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
                                    @if($category->effectiveIcon())
                                        <x-electric.tool-icon :name="$category->effectiveIcon()" animate="none" :size="20" class="text-primary-600" />
                                    @endif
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
                            <a href="{{ route('categories.show', $category->slug) }}" wire:navigate class="flex min-h-11 items-center gap-2 rounded-lg px-2 font-bold text-ink">
                                @if($category->effectiveIcon())
                                    <x-electric.tool-icon :name="$category->effectiveIcon()" animate="none" :size="20" class="text-primary-600" />
                                @endif
                                {{ $category->name }}
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="mt-4 space-y-1 border-t border-wire pt-4">
                <a href="{{ url('/track-order') }}" wire:navigate class="flex min-h-11 items-center px-2 font-semibold text-body">{{ __('store.track_order') }}</a>
                <a href="{{ url('/contact') }}" wire:navigate class="flex min-h-11 items-center px-2 font-semibold text-body">{{ __('store.contact_us') }}</a>
                <a href="{{ url('/wholesale') }}" wire:navigate class="flex min-h-11 items-center px-2 font-semibold text-body">{{ __('store.wholesale_title') }}</a>
                @foreach($phones as $phone)
                    <a href="tel:{{ preg_replace('/\D+/', '', $phone) }}" class="flex min-h-11 items-center px-2 font-semibold text-body" dir="ltr"><span class="tabular-nums">{{ $phone }}</span></a>
                @endforeach
            </div>
        </nav>
    </dialog>
</div>
