@props(['threshold' => null])
{{-- Shipping note (approved design): no free-shipping threshold is promised
     anywhere on the store; cost and timing are confirmed on WhatsApp. --}}
<div {{ $attributes->merge(['class' => 'flex items-center gap-2 rounded-lg bg-ink px-4 py-2.5 font-bold text-white']) }}>
    <x-icons.zap :size="18" aria-hidden="true" />
    <span>التكلفة والمدة بتتأكد معاك على واتساب قبل الشحن</span>
</div>
