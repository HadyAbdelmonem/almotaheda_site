@extends('layouts.app')

@section('content')
    {{-- Display-only payment return (spec §4.8): this page READS the
         order's payment state; it never changes it. Only the verified
         server callback can mark a card payment paid.

         The body is the same receipt the thank-you page shows, so a customer
         who paid by card sees the same order number, totals, items and actions
         as everyone else, including the tracking link (owner decision,
         22 Dec 2026). --}}
    <div class="ds-page ds-page--narrow">
        @include('order.partials.receipt', [
            'order' => $order,
            'title' => __('store.card_payment_title'),
            'hint' => null,
            'notice' => $order->payment_status->value === 'paid'
                ? __('store.card_payment_paid')
                : __('store.card_payment_pending'),
            'noticeTone' => $order->payment_status->value === 'paid' ? 'success' : 'muted',
        ])
    </div>
@endsection
