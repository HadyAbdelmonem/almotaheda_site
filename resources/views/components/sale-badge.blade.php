@props(['percent'])
{{-- Sale badge (design/v1): the discount is a fact, so it is set like one. --}}
<span {{ $attributes->merge(['class' => 'sf-sale']) }}>
    -{{ number_format((float) $percent, 0, '.', '') }}%
</span>
