<div class="ds mx-auto max-w-3xl px-4 pb-16 pt-8">
    <p class="ds-lbl">الصفا للتوريدات الكهربائية</p>
    <h1 class="mt-2 text-[32px] font-extrabold leading-[1.2] text-ink">{{ __('store.track_order') }}</h1>
    <div class="mt-4 border-b border-[#e5e6e2]"></div>

    {{-- Receipt confirmation lives outside the order block: the block is
         rebuilt by the component, so a message inside it disappeared. --}}
    @if(session('receipt_uploaded'))
        <p class="mt-4 border border-[#1d7a4d] bg-[#f1f8f3] p-3 text-sm font-bold text-[#1d7a4d]" role="status">
            {{ __('store.receipt_uploaded') }}
        </p>
    @endif

    <p class="mt-3 text-[14.5px] leading-[1.8] text-[#6b7280]">{{ __('store.track_order_hint') }}</p>

    <form wire:submit="track" class="mt-6 grid gap-5 border border-[#e5e6e2] bg-white p-6">
        <div>
            <label for="order_number" class="mb-2 block text-xs font-bold tracking-wide text-[#6b7280]">{{ __('store.order_number') }}</label>
            <input id="order_number" wire:model="orderNumber" dir="ltr" placeholder="ORD-2026-00001" class="min-h-[46px] w-full border border-[#e5e6e2] bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
            @error('orderNumber') <p class="mt-1 text-sm text-[#b3261e]">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="phone" class="mb-2 block text-xs font-bold tracking-wide text-[#6b7280]">{{ __('store.phone') }}</label>
            <input id="phone" wire:model="phone" dir="ltr" class="min-h-[46px] w-full border border-[#e5e6e2] bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
            @error('phone') <p class="mt-1 text-sm text-[#b3261e]">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="ds-btn ds-btn--gold w-fit">{{ __('store.track') }}</button>
    </form>

    @if($searched)
        @if($found)
            <div class="mt-6 border border-[#e5e6e2] bg-white p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-[22px] font-extrabold leading-[1.3] text-ink"><span dir="ltr" class="whitespace-nowrap">{{ $found->order_number }}</span></h2>
                </div>

                <div class="mt-6"><x-order-timeline :order="$found" /></div>

                <table class="mt-6 w-full text-sm">
                    <thead>
                        <tr class="text-[11px] font-bold uppercase tracking-wider text-[#6b7280]">
                            <th class="border-b border-[#e5e6e2] py-2 text-start font-bold">المنتج</th>
                            <th class="border-b border-[#e5e6e2] py-2 text-start font-bold">الكمية</th>
                            <th class="border-b border-[#e5e6e2] py-2 text-start font-bold">الإجمالي</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($found->items as $item)
                        <tr class="border-b border-[#e5e6e2]">
                            <td class="py-3 pe-3 text-ink">{{ $item->name }}</td>
                            <td class="py-3 pe-3 text-[#6b7280]">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.') }} {{ $item->unit_label_ar }}</td>
                            <td class="py-3 text-ink">{{ number_format((float) $item->line_total) }} ج.م</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>

                <p class="mt-4 border-t border-[#e5e6e2] pt-3 text-[15px] font-extrabold text-ink">{{ __('store.total') }}: {{ number_format((float) $found->total) }} ج.م</p>

                {{-- Bank-transfer receipt upload (Phase 10): the phone
                     already matched this order, which is the guest's
                     proof of access. The receipt never changes payment
                     status by itself. --}}
                @if($found->payment_method === \App\Enums\PaymentMethod::BankTransfer)
                    <form method="POST" action="{{ route('orders.receipt.upload', $found->order_number) }}" enctype="multipart/form-data" class="mt-6 border-t border-[#e5e6e2] pt-5">
                        @csrf
                        <input type="hidden" name="phone" value="{{ $phone }}">
                        <label for="receipt-file" class="mb-2 block text-xs font-bold tracking-wide text-[#6b7280]">{{ __('store.upload_receipt') }}</label>
                        <input id="receipt-file" type="file" name="receipt" accept="image/*" required class="min-h-[46px] w-full border border-[#e5e6e2] bg-white px-3 py-2 text-[15px] text-ink outline-none focus:border-[#c49a45]">

                        @error('receipt')<p class="mt-1 text-sm text-[#b3261e]">{{ $message }}</p>@enderror
                        <button type="submit" class="ds-btn ds-btn--gold mt-4 w-fit">{{ __('store.upload_receipt') }}</button>
                    </form>
                @endif
            </div>
        @else
            <p class="mt-6 border border-[#b3261e] bg-[#fdf3f2] p-4 text-sm font-semibold text-[#b3261e]" role="alert">{{ __('store.track_mismatch') }}</p>
        @endif
    @endif
</div>
