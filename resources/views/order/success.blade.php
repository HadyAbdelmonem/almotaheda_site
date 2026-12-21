@extends('layouts.app')

@section('content')
    {{-- The receipt body is shared with the card-gateway return page, so a guest,
         a registered customer and a card payment all get the same page: same
         order number, same totals, same actions, and a tracking link in every
         case (owner decision, 22 Dec 2026). --}}
    <div class="ds-page ds-page--narrow">
        @include('order.partials.receipt', [
            'order' => $order,
            'title' => __('store.order_success_title'),
            'hint' => __('store.order_success_hint'),
        ])
    </div>
@endsection
