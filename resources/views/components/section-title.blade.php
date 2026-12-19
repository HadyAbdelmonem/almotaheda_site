@props(['title', 'href' => null, 'linkText' => null])
{{-- Section heading (design/v1): title, hairline, one quiet link. No kicker. --}}
<div {{ $attributes->merge(['class' => 'sf-head sf-head--tight']) }}>
    <h2 class="sf-head__title">{{ $title }}</h2>
    @if($href)
        <a href="{{ $href }}" wire:navigate class="sf-head__link">{{ $linkText ?? __('store.view_all') }}</a>
    @endif
</div>
