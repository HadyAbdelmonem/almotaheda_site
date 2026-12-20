@extends('layouts.app')

@section('content')
    <section class="mx-auto max-w-7xl px-4 py-8 md:px-6 md:py-10">
        <x-breadcrumbs :items="[['label' => __('store.brands_we_deal_with'), 'url' => null]]" />
        <h1 class="mt-4 text-[26px] font-extrabold leading-tight text-ink md:text-[34px]">{{ __('store.brands_we_deal_with') }}</h1>
        <p class="mt-2 max-w-2xl text-sm leading-[1.9] text-muted md:text-[15px]">{{ __('store.brands_lede') }}</p>

        @if($brands->isEmpty())
            <p class="mt-8 rounded-sm border border-wire bg-white p-6 text-sm font-semibold text-muted">{{ __('store.no_results') }}</p>
        @else
            <div class="ds-brandgrid mt-7" x-reveal.stagger>
                @foreach($brands as $brand)
                    @php
                        $logo = $brand->getFirstMedia('logo');
                        // Monogram from the brand's own name: initials of the
                        // first two words, or the first two letters of a
                        // one-word name. Letters only, never a drawn logo.
                        $words = preg_split('/\s+/u', trim((string) $brand->name)) ?: [];
                        $mono = count($words) > 1
                            ? mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1)
                            : mb_substr($words[0] ?? '', 0, 2);
                        $mono = mb_strtoupper($mono);
                    @endphp
                    <a href="{{ route('brands.show', $brand->slug) }}" wire:navigate class="ds-brand">
                        <span class="ds-brand__mono">
                            @if($logo)
                                <img src="{{ $logo->getUrl() }}" alt="{{ $brand->name }}" loading="lazy" decoding="async">
                            @else
                                <span dir="ltr" aria-hidden="true">{{ $mono }}</span>
                            @endif
                        </span>
                        <span class="ds-brand__body">
                            <span class="ds-brand__name">{{ $brand->name }}</span>
                            <span class="ds-brand__meta"><b dir="ltr">{{ number_format($brand->products_count) }}</b> {{ __('store.brand_items') }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
@endsection
