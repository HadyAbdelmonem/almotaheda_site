<div class="mx-auto max-w-7xl px-4 py-6 md:px-6">
    <x-breadcrumbs :items="array_filter([
        $category?->parent ? ['label' => $category->parent->name, 'url' => route('categories.show', $category->parent->slug)] : null,
        ['label' => $title],
    ])" />

    <h1 class="mt-3 text-[28px] font-extrabold leading-[1.35] text-ink">{{ $title }}</h1>

    {{-- 3.6: the category's own subcategories as tabs above the results. --}}
    @if($mode === 'category' && $category && $category->children->where('is_active', true)->isNotEmpty())
        <div class="ds-tabs" role="tablist" aria-label="{{ __('store.all_categories') }}">
            <button type="button" role="tab" aria-selected="{{ $childId === null ? 'true' : 'false' }}"
                    wire:click="$set('childId', null)" class="ds-tab {{ $childId === null ? 'is-on' : '' }}">
                {{ __('store.all_categories') }}
            </button>
            @foreach($category->children->where('is_active', true) as $child)
                <button type="button" role="tab" aria-selected="{{ $childId === $child->id ? 'true' : 'false' }}"
                        wire:click="$set('childId', {{ $child->id }})"
                        class="ds-tab {{ $childId === $child->id ? 'is-on' : '' }}">
                    {{ $child->name }}
                </button>
            @endforeach
        </div>
    @endif

    {{-- Mobile filter/sort bar (sticky under the header, §6.3) --}}
    <div class="ds-bar sticky top-16 z-30 mt-4 flex gap-2 lg:hidden" x-data>
        <button type="button" class="ds-bar__btn"
                x-on:click="document.getElementById('filter-sheet').showModal()">
            {{ __('store.filters') }}
        </button>
        <label class="ds-bar__sort">
            <span class="font-bold">{{ __('store.sort') }}</span>
            <select wire:model.live="sort" class="ui-select min-h-11 w-full bg-transparent font-semibold" aria-label="{{ __('store.sort') }}">
                <option value="latest">{{ __('store.sort_latest') }}</option>
                <option value="price_asc">{{ __('store.sort_price_asc') }}</option>
                <option value="price_desc">{{ __('store.sort_price_desc') }}</option>
                <option value="best_sellers">{{ __('store.sort_best_sellers') }}</option>
            </select>
        </label>
    </div>

    <div class="mt-4 grid gap-6 lg:grid-cols-[260px_1fr]">
        {{-- Desktop sidebar (roadmap 3.1): the same filters, on the new surface. --}}
        <aside class="ds-filter hidden lg:block self-start">
            <div class="ds-filter__head">
                <h2>{{ __('store.filters') }}</h2>
                @if($hasActiveFilters)
                    <button type="button" wire:click="clearFilters" class="ds-filter__clear">{{ __('store.clear_filters') }}</button>
                @endif
            </div>
            @include('livewire.partials.listing-filters', ['prefix' => 'd'])
        </aside>

        {{-- Results. M34: the grid dims and shows skeletons while loading. --}}
        <section class="relative" wire:loading.class="opacity-50" wire:target="brandIds,priceMin,priceMax,inStock,sort,attr,childId,page">
            <div class="ds-resultbar">
                <p class="ds-resultbar__count">{{ __('store.products_count', ['count' => $products->total()]) }}</p>
                <label class="ds-resultbar__sort">
                    <span>{{ __('store.sort') }}</span>
                    <select wire:model.live="sort" class="ui-select" aria-label="{{ __('store.sort') }}">
                        <option value="latest">{{ __('store.sort_latest') }}</option>
                        <option value="price_asc">{{ __('store.sort_price_asc') }}</option>
                        <option value="price_desc">{{ __('store.sort_price_desc') }}</option>
                        <option value="best_sellers">{{ __('store.sort_best_sellers') }}</option>
                    </select>
                </label>
            </div>
            <div wire:loading wire:target="brandIds,priceMin,priceMax,inStock,sort,attr,childId,page"
                 class="pointer-events-none absolute inset-0 z-10 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4" aria-hidden="true">
                @for($i = 0; $i < 4; $i++)
                    <div class="ambient aspect-[3/4] animate-pulse rounded-xl bg-wire/60" x-live></div>
                @endfor
            </div>

            @if($products->isEmpty())
                {{-- M72: empty-results scene (§6.10) --}}
                <div class="rounded-sm border border-wire bg-white p-8">
                    <x-electric.scene name="empty-search">
                        <h2 class="text-xl font-extrabold text-ink">{{ __('store.no_results') }}</h2>
                        <p class="text-muted">{{ __('store.no_results_hint') }}</p>
                        <div class="flex flex-wrap justify-center gap-2">
                            @if($hasActiveFilters)
                                <x-btn wire:click="clearFilters">{{ __('store.clear_filters') }}</x-btn>
                            @endif
                            <x-whatsapp-button :message="__('store.search_no_live_results').' — '.$title" />
                        </div>
                    </x-electric.scene>
                </div>
            @else
                <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-2 xl:grid-cols-3 xl:gap-8" data-auto-animate>
                    @foreach($products as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
                <x-pagination :paginator="$products" />
            @endif
        </section>
    </div>

    {{-- Mobile filter bottom-sheet: native <dialog> gives focus containment,
         Escape-to-close and focus restoration without any package (M33). --}}
    {{-- wire:ignore.self keeps the sheet's own open attribute across Livewire
         morphs, so ticking a brand no longer slams the sheet shut; its
         children still update with the new filter state. --}}
    <dialog id="filter-sheet" wire:ignore.self
            class="m-0 mt-auto max-h-[85vh] w-full max-w-none rounded-t-2xl p-0 shadow-md backdrop:bg-ink/50 lg:hidden"
            x-data x-on:click="if ($event.target === $el) $el.close()">
        <div class="sticky top-0 bg-surface px-4 pb-3 pt-2">
            <div class="flex justify-center pb-2">
                <span class="h-1.5 w-12 rounded-full bg-wire" aria-hidden="true"></span>
            </div>
            <div class="flex items-center justify-between">
                <h2 class="font-extrabold text-ink">{{ __('store.filters') }}</h2>
                <button type="button" class="min-h-11 min-w-11 text-xl font-bold leading-none"
                        x-on:click="document.getElementById('filter-sheet').close()"
                        aria-label="{{ __('store.close') }}">×</button>
            </div>
        </div>
        <div class="overflow-y-auto px-4 pb-6">
            @include('livewire.partials.listing-filters', ['prefix' => 'm'])
        </div>
    </dialog>
</div>
