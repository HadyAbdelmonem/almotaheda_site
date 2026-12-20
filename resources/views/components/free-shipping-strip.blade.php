@props(['threshold' => null, 'quiet' => false])
{{-- Shipping note (approved design): no free-shipping threshold is promised
     anywhere on the store; cost and timing are confirmed on WhatsApp. --}}
@if($quiet)
    <div {{ $attributes->merge(['class' => 'flex items-start gap-2 rounded-sm border border-wire px-3 py-2.5 text-[13px] font-semibold text-body']) }}>
        <x-icons.zap :size="16" class="mt-0.5 shrink-0 text-primary" aria-hidden="true" />
        <span>التكلفة والمدة بتتأكد معاك على واتساب قبل الشحن</span>
    </div>
@else
    <div {{ $attributes->merge(['class' => 'flex items-center gap-2 rounded-lg bg-ink px-4 py-2.5 font-bold text-white']) }}>
        <x-icons.zap :size="18" aria-hidden="true" />
        <span>التكلفة والمدة بتتأكد معاك على واتساب قبل الشحن</span>
    </div>
@endif
