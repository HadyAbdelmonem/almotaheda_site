@props(['blocks' => null])
{{-- "مميزات الشراء مننا" (settings why_us_blocks): a ruled list, not another
     tile grid, so it speaks in a different voice from the promise strip. --}}
@php $items = $blocks ?? setting('why_us_blocks', []); @endphp
@if(!empty($items))
    <section {{ $attributes->merge(['class' => '']) }} aria-label="{{ __('store.why_us') }}">
        <x-section-title :title="__('store.why_us')" />
        <div class="sf-trust-list">
            @foreach($items as $block)
                @php $iconKey = array_key_exists($block['icon'] ?? '', config('icons')) ? $block['icon'] : 'badge-check'; @endphp
                <div class="sf-trust-item">
                    <span class="sf-tile__icon"><x-electric.tool-icon :name="$iconKey" animate="none" :size="20" /></span>
                    <div>
                        <div class="sf-trust-item__title">{{ $block['title'] ?? '' }}</div>
                        <div class="sf-trust-item__text">{{ $block['text'] ?? '' }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endif
