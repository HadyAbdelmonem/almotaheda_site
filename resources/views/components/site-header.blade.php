@php
    $navCategories = \App\Support\StorefrontNav::categories();
    $topbarMessages = \App\Support\StorefrontNav::topbarMessages();
    $storeName = trim((string) setting('store_name', '')) ?: __('store.name');
    $phones = setting('phones', []);
    $phones = is_array($phones) ? array_values(array_filter(array_map(fn ($p) => trim((string) $p), $phones))) : [];
@endphp
{{-- Global header (design/v1): ink topbar, paper bar, ink nav strip, mobile
     drawer. Identity comes from settings; the behaviour (mega menu, drawer,
     sticky header) is unchanged from the storefront build. --}}
<div x-data="{ mobileSearch: false, megaOpen: false, megaTimer: null }">

    @if($topbarMessages !== [])
        <div class="sf-topbar" x-live>
            <div class="sf-shell">
                <p class="sf-topbar__row md:hidden">
                    <span class="sf-topbar__dot" aria-hidden="true"></span>
                    {{ $topbarMessages[0] }}
                </p>
                <div class="topbar-marquee ambient hidden overflow-hidden py-2 md:block" tabindex="0" aria-label="{{ $topbarMessages[0] }}">
                    <div class="marquee-track flex w-max items-center gap-8 whitespace-nowrap">
                        @foreach([0, 1] as $copy)
                            <div class="flex items-center gap-8" @if($copy === 1) aria-hidden="true" @endif>
                                @foreach($topbarMessages as $message)
                                    <span class="flex items-center gap-3">
                                        <span class="sf-topbar__dot" aria-hidden="true"></span>
                                        {{ $message }}
                                    </span>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div data-header class="sf-header">
        <div class="sf-shell">
            <div class="sf-header__row">
                <button type="button" class="sf-icon-btn lg:hidden"
                        onclick="document.getElementById('mobile-drawer')?.showModal()" aria-label="{{ __('store.menu') }}">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>

                <a href="{{ url('/') }}" wire:navigate class="sf-header__brand" aria-label="{{ $storeName }}">
                    <img src="{{ store_logo_url() }}" alt="" width="36" height="36" class="h-9 w-9 shrink-0 object-contain">
                    <span class="sf-header__name">{{ $storeName }}</span>
                </a>

                <div class="min-w-0 flex-1 max-lg:absolute max-lg:inset-x-0 max-lg:top-full max-lg:z-40 max-lg:border-b max-lg:border-line max-lg:bg-surface max-lg:p-3"
                     x-bind:class="mobileSearch ? 'max-lg:block' : 'max-lg:hidden'">
                    <livewire:live-search />
                </div>

                <div class="ms-auto flex items-center gap-1">
                    @if($phones !== [])
                        <a href="tel:{{ preg_replace('/\D+/', '', $phones[0]) }}" class="sf-icon-btn !w-auto gap-2 px-3 font-bold" dir="ltr">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.13.96.36 1.9.7 2.8a2 2 0 0 1-.45 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.45c.9.34 1.84.57 2.8.7A2 2 0 0 1 22 16.9z"/></svg>
                            <span class="tabular-nums max-xl:hidden">{{ $phones[0] }}</span>
                        </a>
                    @endif
                    <button type="button" class="sf-icon-btn lg:hidden"
                            x-on:click="mobileSearch = !mobileSearch" aria-label="{{ __('store.search') }}">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                    </button>
                    <a href="{{ auth()->check() ? route('account.orders') : route('login') }}" wire:navigate class="sf-icon-btn" aria-label="{{ __('store.account') }}">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 5-5.5 8-5.5s6.5 1.5 8 5.5"/></svg>
                    </a>
                    <livewire:cart-count />
                </div>
            </div>
        </div>
    </div>

    <nav class="sf-nav relative z-30 hidden lg:block" aria-label="{{ __('store.all_categories') }}">
        <div class="sf-shell">
            <div class="sf-nav__row">
                <button type="button"
                        class="flex min-h-11 items-center gap-2 px-3 font-extrabold text-white"
                        x-on:mouseenter="clearTimeout(megaTimer); megaTimer = setTimeout(() => megaOpen = true, 120)"
                        x-on:mouseleave="clearTimeout(megaTimer); megaTimer = setTimeout(() => megaOpen = false, 120)"
                        x-on:click="megaOpen = !megaOpen" x-bind:aria-expanded="megaOpen.toString()">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                    {{ __('store.all_categories') }}
                </button>
                @foreach($navCategories as $category)
                    <a href="{{ route('categories.show', $category->slug) }}" wire:navigate class="sf-nav__link">{{ $category->name }}</a>
                @endforeach
            </div>
        </div>
        <div x-show="megaOpen" x-cloak
             x-transition:enter="motion-any:transition motion-any:duration-150"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-on:mouseenter="clearTimeout(megaTimer); megaOpen = true"
             x-on:mouseleave="megaTimer = setTimeout(() => megaOpen = false, 120)"
             x-on:keydown.escape="megaOpen = false"
             class="absolute inset-x-0 top-full border-t border-line bg-surface shadow-md">
            <div class="sf-shell grid grid-cols-3 gap-6 py-6 xl:grid-cols-4">
                @foreach($navCategories as $category)
                    <div>
                        <a href="{{ route('categories.show', $category->slug) }}" wire:navigate class="flex items-center gap-2 font-extrabold text-ink hover:text-amber-deep">{{ $category->name }}</a>
                        @if($category->children->isNotEmpty())
                            <ul class="mt-2 space-y-1">
                                @foreach($category->children as $child)
                                    <li><a href="{{ route('categories.show', $child->slug) }}" wire:navigate class="text-sm text-ink-muted hover:text-ink">{{ $child->name }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </nav>

    <dialog id="mobile-drawer" class="mobile-drawer m-0 h-full max-h-none w-[85vw] max-w-xs bg-surface p-0 shadow-md backdrop:bg-ink/50 lg:hidden">
        <div class="flex items-center justify-between border-b border-line px-4 py-3">
            <span class="flex min-w-0 items-center gap-2 font-extrabold text-ink">
                <img src="{{ store_logo_url() }}" alt="" width="28" height="28" class="h-7 w-7 shrink-0 object-contain">
                <span class="truncate">{{ $storeName }}</span>
            </span>
            <button type="button" class="sf-icon-btn"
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
                                <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 px-2 font-bold text-ink">
                                    {{ $category->name }}
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="ms-auto transition-transform group-open:rotate-180"><path d="M6 9l6 6 6-6"/></svg>
                                </summary>
                                <ul class="mb-1 space-y-1 ps-6">
                                    <li><a href="{{ route('categories.show', $category->slug) }}" wire:navigate class="flex min-h-11 items-center text-sm font-semibold text-ink">{{ __('store.view_all') }}</a></li>
                                    @foreach($category->children as $child)
                                        <li><a href="{{ route('categories.show', $child->slug) }}" wire:navigate class="flex min-h-11 items-center text-sm text-ink-muted">{{ $child->name }}</a></li>
                                    @endforeach
                                </ul>
                            </details>
                        @else
                            <a href="{{ route('categories.show', $category->slug) }}" wire:navigate class="flex min-h-11 items-center px-2 font-bold text-ink">{{ $category->name }}</a>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="mt-4 space-y-1 border-t border-line pt-4">
                <a href="{{ url('/track-order') }}" wire:navigate class="flex min-h-11 items-center px-2 font-semibold text-ink-muted">{{ __('store.track_order') }}</a>
                <a href="{{ url('/contact') }}" wire:navigate class="flex min-h-11 items-center px-2 font-semibold text-ink-muted">{{ __('store.contact_us') }}</a>
                <a href="{{ url('/wholesale') }}" wire:navigate class="flex min-h-11 items-center px-2 font-semibold text-ink-muted">{{ __('store.wholesale_title') }}</a>
                @foreach($phones as $phone)
                    <a href="tel:{{ preg_replace('/\D+/', '', $phone) }}" class="flex min-h-11 items-center px-2 font-semibold text-ink-muted" dir="ltr"><span class="tabular-nums">{{ $phone }}</span></a>
                @endforeach
            </div>
        </nav>
    </dialog>
</div>
