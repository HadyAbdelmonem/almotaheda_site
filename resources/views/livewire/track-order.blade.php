<div class="ds-page ds-page--narrow">
    <x-breadcrumbs :items="[['label' => __('store.track_order'), 'url' => null]]" />
    <div class="ds-pagehead">
        <div>
            <h1>{{ __('store.track_order') }}</h1>
            <p>{{ __('store.track_order_hint') }}</p>
        </div>
    </div>

    {{-- Receipt confirmation lives outside the order block: the block is
         rebuilt by the component, so a message inside it disappeared. --}}
    @if(session('receipt_uploaded'))
        <p class="mt-4 rounded-sm border border-success/40 bg-success/10 p-3 text-sm font-bold text-success" role="status">
            {{ __('store.receipt_uploaded') }}
        </p>
    @endif

    <form wire:submit="track" class="ds-panel ds-formgrid mt-6">
        <div>
            <label for="order_number" class="ds-label">{{ __('store.order_number') }}</label>
            <input id="order_number" wire:model="orderNumber" dir="ltr" placeholder="ORD-2026-00001" class="ds-input">
            @error('orderNumber') <p class="ds-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="phone" class="ds-label">{{ __('store.phone') }}</label>
            <input id="phone" wire:model="phone" dir="ltr" class="ds-input">
            @error('phone') <p class="ds-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <button type="submit" class="ds-btn ds-btn--gold">{{ __('store.track') }}</button>
        </div>
    </form>

    @if($searched)
        @if($found)
            <div class="ds-panel mt-4">
                <h2 class="ds-panel__title"><span dir="ltr" class="whitespace-nowrap">{{ $found->order_number }}</span></h2>

                <div class="mt-5"><x-order-timeline :order="$found" /></div>

                <div class="mt-5 overflow-x-auto">
                    <table class="ds-table">
                        <thead>
                            <tr>
                                <th>المنتج</th>
                                <th>الكمية</th>
                                <th>الإجمالي</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach($found->items as $item)
                            <tr>
                                <td>{{ $item->name }}</td>
                                <td class="text-muted">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.') }} {{ $item->unit_label_ar }}</td>
                                <td class="tabular-nums">{{ \App\Support\Money::format((string) $item->line_total) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <p class="mt-4 border-t border-wire pt-3 text-[15px] font-extrabold text-ink">{{ __('store.total') }}: {{ \App\Support\Money::format((string) $found->total) }}</p>

                {{-- Bank-transfer receipt upload (Phase 10): the phone
                     already matched this order, which is the guest's
                     proof of access. The receipt never changes payment
                     status by itself. --}}
                @if($found->payment_method === \App\Enums\PaymentMethod::BankTransfer)
                    <form method="POST" action="{{ route('orders.receipt.upload', $found->order_number) }}" enctype="multipart/form-data" class="mt-5 border-t border-wire pt-5">
                        @csrf
                        <input type="hidden" name="phone" value="{{ $phone }}">
                        <label for="receipt-file" class="ds-label">{{ __('store.upload_receipt') }}</label>
                        <input id="receipt-file" type="file" name="receipt" accept="image/*" required class="ds-input py-3">
                        @error('receipt')<p class="ds-error">{{ $message }}</p>@enderror
                        <button type="submit" class="ds-btn ds-btn--gold mt-4">{{ __('store.upload_receipt') }}</button>
                    </form>
                @endif
            </div>
        @else
            <p class="mt-4 rounded-sm border border-danger/40 bg-danger/10 p-4 text-sm font-semibold text-danger" role="alert">{{ __('store.track_mismatch') }}</p>
        @endif
    @endif
</div>
