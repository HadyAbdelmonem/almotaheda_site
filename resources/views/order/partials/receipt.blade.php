@php
    // Included, not a component: the caller passes $order plus an optional
    // $title / $hint / $notice.
    $title = $title ?? __('store.order_success_title');
    $hint = $hint ?? null;
    $notice = $notice ?? null;
    $noticeTone = $noticeTone ?? 'muted';
@endphp

{{-- One receipt body for every way an order can finish: the thank-you page a
     guest and a registered customer both land on, and the page the card
     gateway sends the customer back to. Same elements in the same order every
     time - order number, totals, items, the transfer block when the order is a
     transfer, then the same four actions - so a tracking link is never missing
     just because of how the order was placed or paid (owner decision,
     22 Dec 2026). --}}
<div class="ds-panel">
    <div class="ds-state">
        <span class="ds-state__ico"><x-icons.badge-check :size="34" /></span>
        <h1>{{ $title }}</h1>
        @if($hint)
            <p>{{ $hint }}</p>
        @endif
    </div>

    @if($notice)
        <p class="mx-auto mt-5 max-w-md rounded-lg px-4 py-3 text-center text-sm {{ $noticeTone === 'success' ? 'bg-success/10 font-bold text-success' : 'bg-canvas font-semibold text-ink' }}">{{ $notice }}</p>
    @endif

    <div class="mt-5 flex flex-wrap items-center justify-center gap-2" x-data="{ copied: false }">
        <span class="text-sm font-semibold text-muted">{{ __('store.order_number') }}:</span>
        <span class="text-xl font-extrabold tabular-nums text-ink" dir="ltr">{{ $order->order_number }}</span>
        <button type="button"
                x-on:click="navigator.clipboard && navigator.clipboard.writeText('{{ $order->order_number }}'); copied = true; setTimeout(() => copied = false, 2000)"
                class="inline-flex min-h-11 items-center rounded-sm border border-wire px-3 text-sm font-bold text-ink">
            <span x-show="!copied">{{ __('store.copy_order_number') }}</span>
            <span x-show="copied" x-cloak class="text-success">{{ __('store.copied') }}</span>
        </button>
    </div>

    <dl class="mx-auto mt-6 max-w-md space-y-2 text-start">
        <div class="flex justify-between"><dt class="text-muted">{{ __('store.subtotal') }}</dt><dd class="font-bold tabular-nums">{{ \App\Support\Money::format((string) $order->subtotal) }}</dd></div>
        @if((string) $order->discount_total !== '0.00')
            <div class="flex justify-between"><dt class="text-muted">{{ __('store.coupon_code') }}</dt><dd class="font-bold tabular-nums text-success">− {{ \App\Support\Money::format((string) $order->discount_total) }}</dd></div>
        @endif
        <div class="flex justify-between"><dt class="text-muted">{{ __('store.shipping') }}</dt><dd class="font-bold tabular-nums">{{ (string) $order->shipping_fee === '0.00' ? __('store.free') : \App\Support\Money::format((string) $order->shipping_fee) }}</dd></div>
        <div class="flex justify-between border-t border-wire pt-2 text-lg"><dt class="font-extrabold text-ink">{{ __('store.total') }}</dt><dd class="font-extrabold tabular-nums text-ink">{{ \App\Support\Money::format((string) $order->total) }}</dd></div>
        <div class="flex justify-between"><dt class="text-muted">{{ __('store.payment_methods') }}</dt><dd class="font-semibold">{{ $order->payment_method->label() }}</dd></div>
    </dl>

    <ul class="mx-auto mt-4 max-w-md space-y-1 text-start text-sm">
        @foreach($order->items as $item)
            <li class="flex justify-between gap-3">
                <span class="truncate">{{ $item->name }}@if($item->variant_name) — {{ $item->variant_name }}@endif <span class="text-muted">× {{ \App\Support\ProductDisplay::formatQuantity((string) $item->quantity) }} {{ $item->unit_label_ar }}</span></span>
                <span class="shrink-0 font-semibold tabular-nums">{{ \App\Support\Money::format((string) $item->line_total) }}</span>
            </li>
        @endforeach
    </ul>
</div>

{{-- An instant transfer is not finished when the order is placed: the customer
     still has to send the money somewhere. The target comes from the settings
     (BankTransfer), never from this template; a field the owner left empty is
     simply not shown. --}}
@if($order->payment_method === \App\Enums\PaymentMethod::BankTransfer && \App\Support\BankTransfer::hasDetails())
    <div class="ds-panel mt-4">
        <h2 class="ds-panel__title">{{ __('store.bank_transfer_heading') }}</h2>
        <p class="text-sm text-muted">
            {{ __('store.bank_transfer_amount') }}
            <span class="font-extrabold tabular-nums text-ink" dir="ltr">{{ \App\Support\Money::format((string) $order->total) }}</span>
        </p>

        @php $bankRows = \App\Support\BankTransfer::rows(); @endphp
        @if($bankRows !== [])
            <dl class="mt-3 grid gap-2">
                @foreach($bankRows as $label => $value)
                    <div class="flex flex-wrap justify-between gap-2 border-b border-wire/60 pb-2 last:border-0 last:pb-0">
                        <dt class="text-sm text-muted">{{ __($label) }}</dt>
                        <dd class="text-sm font-bold text-ink" dir="auto">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif

        @php $bankNote = \App\Support\BankTransfer::note(); @endphp
        @if($bankNote !== '')
            <p class="mt-3 whitespace-pre-line text-sm text-body">{{ $bankNote }}</p>
        @endif

        <p class="mt-4 text-sm text-body">{{ __('store.bank_transfer_instruction') }}</p>
        <x-btn :href="route('track-order')" class="mt-4">{{ __('store.bank_transfer_upload_link') }}</x-btn>
    </div>
@endif

{{-- Mobile: the actions stack full-width and keep clear of the floating
     WhatsApp widget, so none of them is cut off. --}}
<div class="mt-5 flex flex-col gap-3 pb-24 sm:flex-row sm:flex-wrap sm:justify-center sm:pb-0">
    <x-btn :href="route('orders.invoice', $order)" class="w-full sm:w-auto">{{ __('store.print_receipt') }}</x-btn>
    <x-btn :href="route('track-order')" variant="outline" class="w-full sm:w-auto">{{ __('store.track_order') }}</x-btn>
    <x-btn :href="url('/')" variant="outline" class="w-full sm:w-auto">{{ __('store.continue_shopping') }}</x-btn>
    <x-whatsapp-button :message="__('store.whatsapp_order_followup', ['order' => $order->order_number])" :label="__('store.order_via_whatsapp')" class="w-full sm:w-auto" />
</div>
