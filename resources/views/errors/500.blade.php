@extends('layouts.app', ['title' => __('store.error_500_title'), 'robots' => 'noindex,nofollow'])

@section('content')
    {{-- Custom Arabic 500. No technical details are ever shown. The retry
         button reloads the page; the home link works without JavaScript. --}}
    <div class="ds-page ds-page--narrow">
        <div class="ds-panel">
            <div class="ds-state">
                <span class="ds-state__ico"><x-icons.breaker :size="34" /></span>
                <h1>{{ __('store.error_500_title') }}</h1>
                <p>{{ __('store.error_500_text') }}</p>
            </div>

            <div class="ds-state__cta">
                <button type="button" onclick="window.location.reload()" class="ds-btn ds-btn--gold">{{ __('store.retry') }}</button>
                <x-btn :href="url('/')" variant="outline">{{ __('store.back_to_home') }}</x-btn>
            </div>
        </div>
    </div>
@endsection
