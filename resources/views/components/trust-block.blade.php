@props(['blocks' => null])
{{-- "مميزات الشراء مننا" (spec §4.1 why_us_blocks): icon keys come from the
     config/icons.php whitelist; blocks are owner-editable in settings. --}}
@php $items = $blocks ?? setting('why_us_blocks', []); @endphp
@if(!empty($items))
    <section {{ $attributes->merge(['class' => '']) }} aria-label="{{ __('store.why_us') }}">
        <x-section-title :title="__('store.why_us')" />
        <div class="ds-feats">
            @foreach($items as $block)
                @php $iconKey = array_key_exists($block['icon'] ?? '', config('icons')) ? $block['icon'] : 'badge-check'; @endphp
                <div class="ds-feat" data-reveal>
                    <span class="ds-feat__ico"><x-electric.tool-icon :name="$iconKey" animate="reveal" :size="26" /></span>
                    <h3>{{ $block['title'] ?? '' }}</h3>
                    <p>{{ $block['text'] ?? '' }}</p>
                </div>
            @endforeach
        </div>
    </section>
@endif
