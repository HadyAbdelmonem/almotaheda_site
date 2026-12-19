@extends('layouts.app')

@section('content')
    <section class="mx-auto max-w-7xl px-4 py-8 md:px-6 md:py-10">
        <x-breadcrumbs :items="[['label' => __('store.brands_we_deal_with'), 'url' => null]]" />
        <h1 class="mt-4 text-[26px] font-extrabold leading-tight text-ink md:text-[34px]">{{ __('store.brands_we_deal_with') }}</h1>
        <p class="mt-2 max-w-2xl text-sm leading-[1.9] text-muted md:text-[15px]">{{ __('store.brands_lede') }}</p>

        @if($brands->isEmpty())
            <p class="mt-8 rounded-xl bg-surface p-6 text-sm font-semibold text-muted">{{ __('store.no_results') }}</p>
        @else
            <div class="ds-brandgrid mt-7" x-reveal.stagger>
                @foreach($brands as $brand)
                    @php $logo = $brand->getFirstMedia('logo'); @endphp
                    <a href="{{ route('brands.show', $brand->slug) }}" wire:navigate class="ds-brand">
                        <span class="ds-brand__logo">
                            @if($logo)
                                <img src="{{ $logo->getUrl() }}" alt="{{ $brand->name }}" loading="lazy" decoding="async">
                            @else
                                <span dir="ltr" class="ds-brand__name">{{ $brand->name }}</span>
                            @endif
                        </span>
                        <span class="ds-brand__meta">
                            <b dir="ltr">{{ number_format($brand->products_count) }}</b> {{ __('store.brand_items') }}
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
@endsection
