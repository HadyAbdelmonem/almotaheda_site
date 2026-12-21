@extends('layouts.app', ['title' => __('store.error_404_title'), 'robots' => 'noindex,follow'])

@section('content')
    {{-- Custom Arabic 404. Real content first: search, the category links and
         the home button all work with JavaScript disabled; the icon is
         decoration only. --}}
    <div class="ds-page ds-page--narrow">
        <div class="ds-panel">
            <div class="ds-state">
                <span class="ds-state__ico"><x-icons.plug-zap :size="34" /></span>
                <h1>{{ __('store.error_404_title') }}</h1>
                <p>{{ __('store.error_404_text') }}</p>
            </div>

            <form method="GET" action="{{ route('search') }}" class="mx-auto mt-1 flex max-w-md gap-2">
                <label class="sr-only" for="error-search-q">{{ __('store.search') }}</label>
                <input id="error-search-q" type="search" name="q" placeholder="{{ __('store.search_placeholder') }}"
                       class="ds-input flex-1">
                <x-btn type="submit">{{ __('store.search') }}</x-btn>
            </form>

            @php $errorCategories = \App\Support\StorefrontNav::categories(); @endphp
            @if($errorCategories->isNotEmpty())
                <nav class="ds-pillrow mt-6" aria-label="{{ __('store.all_categories') }}">
                    @foreach($errorCategories as $category)
                        <a href="{{ route('categories.show', $category->slug) }}" wire:navigate
                           class="ds-pill">{{ $category->name }}</a>
                    @endforeach
                </nav>
            @endif

            <div class="ds-state__cta mt-6">
                <x-btn :href="url('/')">{{ __('store.back_to_home') }}</x-btn>
            </div>
        </div>
    </div>
@endsection
