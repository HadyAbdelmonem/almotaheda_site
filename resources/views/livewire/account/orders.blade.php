<div class="ds mx-auto max-w-5xl px-4 pb-16 pt-8">
    @include('livewire.account.partials.nav')

    @if(session('verified'))
        <div class="mt-6 border border-[#c49a45] bg-[#fbf7ee] p-4 text-sm text-[#6b7280]" role="status">تم تأكيد بريدك الإلكتروني. شكراً!</div>
    @elseif(auth()->check() && auth()->user()->email && ! auth()->user()->email_verified_at)
        <div class="mt-6 border border-[#e5e6e2] bg-white p-4 text-sm">
            <p class="font-semibold text-ink">
                @if(session('verify_sent'))
                    بعتنالك لينك تأكيد على {{ auth()->user()->email }} — افتحه عشان تأكد بريدك.
                @else
                    بريدك الإلكتروني {{ auth()->user()->email }} لسه مش متأكد.
                @endif
            </p>
            <form method="post" action="{{ route('account.verify.resend') }}" class="mt-3">
                @csrf
                <button type="submit" class="inline-flex min-h-11 items-center border border-[#e5e6e2] px-4 text-xs font-bold text-ink transition-colors hover:border-[#c49a45] hover:text-[#c49a45]">ابعت اللينك تاني</button>
            </form>
        </div>
    @endif

    <p class="ds-lbl mt-10">حسابك</p>

    @if($detail)
        <h1 class="mt-2 text-[32px] font-extrabold leading-[1.2] text-ink">تفاصيل الطلب — <span dir="ltr" class="whitespace-nowrap">{{ $detail->order_number }}</span></h1>
        <div class="mt-4 border-b border-[#e5e6e2]"></div>

        <div class="mt-6 border border-[#e5e6e2] bg-white p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <span class="inline-flex min-h-[30px] items-center border border-[#e5e6e2] px-3 text-xs font-bold text-ink">{{ $detail->status->label() }}</span>
                <a href="{{ route('account.orders') }}" wire:navigate class="text-[13px] font-semibold text-[#6b7280] hover:text-[#c49a45]">{{ __('store.my_orders') }} ←</a>
            </div>

            <div class="mt-6"><x-order-timeline :order="$detail" /></div>

            <table class="mt-6 w-full text-sm">
                <thead>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-[#6b7280]">
                        <th class="border-b border-[#e5e6e2] py-2 text-start font-bold">المنتج</th>
                        <th class="border-b border-[#e5e6e2] py-2 text-start font-bold">الكمية</th>
                        <th class="border-b border-[#e5e6e2] py-2 text-start font-bold">الإجمالي</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($detail->items as $item)
                    <tr class="border-b border-[#e5e6e2]">
                        <td class="py-3 pe-3 text-ink">{{ $item->name }}@if($item->variant_name) — {{ $item->variant_name }}@endif</td>
                        <td class="py-3 pe-3 text-[#6b7280]">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.') }} {{ $item->unit_label_ar }}</td>
                        <td class="py-3 text-ink">{{ number_format((float) $item->line_total) }} ج.م</td>
                    </tr>
                @endforeach
                </tbody>
            </table>

            <dl class="mt-4 grid gap-1 text-sm text-[#6b7280]">
                <div>{{ __('store.subtotal') }}: {{ number_format((float) $detail->subtotal) }} ج.م</div>
                @if((float) $detail->discount_total > 0)<div>الخصم: −{{ number_format((float) $detail->discount_total) }} ج.م</div>@endif
                <div>{{ __('store.shipping') }}: {{ (float) $detail->shipping_fee > 0 ? number_format((float) $detail->shipping_fee).' ج.م' : __('store.free') }}</div>
                <div class="mt-1 border-t border-[#e5e6e2] pt-2 text-[15px] font-extrabold text-ink">{{ __('store.total') }}: {{ number_format((float) $detail->total) }} ج.م</div>
                <div class="mt-2">{{ $detail->governorate }}، {{ $detail->city }}، {{ $detail->address }}</div>
                @if($detail->tracking_number)<div>رقم التتبع: <span dir="ltr">{{ $detail->tracking_number }}</span>@if($detail->shipping_company) ({{ $detail->shipping_company }})@endif</div>@endif
            </dl>

            @if($detail->status === \App\Enums\OrderStatus::New)
                <button type="button" onclick="document.getElementById('cancel-order-{{ $detail->id }}').showModal()" class="mt-6 inline-flex min-h-11 items-center border border-[#b3261e] px-4 text-[13px] font-semibold text-[#b3261e]">{{ __('store.cancel_order') }}</button>
                <dialog id="cancel-order-{{ $detail->id }}" class="m-auto w-[min(92vw,26rem)] border border-[#e5e6e2] bg-white p-0">
                    <div class="p-5 text-start">
                        <h2 class="text-lg font-extrabold text-ink">إلغاء الطلب؟</h2>
                        <p class="mt-2 text-sm text-[#6b7280]">الطلب {{ $detail->order_number }} هيتلغي ومش هينفع ترجّعه. متأكد؟</p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <button type="button" onclick="this.closest('dialog').close()" class="inline-flex min-h-11 items-center border border-[#e5e6e2] px-4 text-[13px] font-semibold text-ink">رجوع</button>
                            <button type="button" wire:click="cancelOrder({{ $detail->id }})" onclick="this.closest('dialog').close()" class="inline-flex min-h-11 items-center bg-[#b3261e] px-4 text-[13px] font-semibold text-white">{{ __('store.cancel_order') }}</button>
                        </div>
                    </div>
                </dialog>
            @endif

            {{-- Bank-transfer receipt upload (Phase 10): owner only
                 (this page is already ownership-scoped). --}}
            @if($detail->payment_method === \App\Enums\PaymentMethod::BankTransfer)
                <form method="POST" action="{{ route('orders.receipt.upload', $detail->order_number) }}" enctype="multipart/form-data" class="mt-6 border-t border-[#e5e6e2] pt-5">
                    @csrf
                    <label for="account-receipt-file" class="mb-2 block text-xs font-bold tracking-wide text-[#6b7280]">{{ __('store.upload_receipt') }}</label>
                    <input id="account-receipt-file" type="file" name="receipt" accept="image/*" required class="min-h-11 w-full border border-[#e5e6e2] px-3 py-2 text-sm">
                    @if(session('receipt_uploaded'))<p class="mt-2 text-sm font-semibold text-[#3f7a4f]">{{ __('store.receipt_uploaded') }}</p>@endif
                    @error('receipt')<p class="mt-1 text-sm text-[#b3261e]">{{ $message }}</p>@enderror
                    <button type="submit" class="ds-btn ds-btn--gold mt-3">{{ __('store.upload_receipt') }}</button>
                </form>
            @endif

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <a href="{{ route('orders.invoice', $detail) }}" target="_blank" rel="noopener" class="ds-btn ds-btn--gold">{{ __('store.print_receipt') }}</a>
            </div>
        </div>
    @else
        <h1 class="mt-2 text-[32px] font-extrabold leading-[1.2] text-ink">{{ __('store.my_orders') }}</h1>
        <div class="mt-4 border-b border-[#e5e6e2]"></div>

        @if($orders->isEmpty())
            <div class="mt-8 border border-[#e5e6e2] bg-white p-10 text-center">
                <p class="text-[15px] text-[#6b7280]">{{ __('store.no_orders_yet') }}</p>
                <a href="{{ route('home') }}" wire:navigate class="ds-btn ds-btn--gold mt-5">{{ __('store.browse_products') }}</a>
            </div>
        @else
            <div class="mt-6 grid gap-3">
                @foreach($orders as $order)
                    <a href="{{ route('account.orders.show', $order->order_number) }}" wire:navigate
                       class="grid items-center gap-3 border border-[#e5e6e2] bg-white p-4 transition-colors hover:border-[#c49a45] md:grid-cols-[1.2fr_1fr_auto_auto] md:gap-6 md:p-5">
                        <span class="font-extrabold text-ink" dir="ltr">{{ $order->order_number }}</span>
                        <span class="text-[13px] text-[#6b7280]" dir="ltr">{{ $order->created_at->format('Y-m-d') }}</span>
                        <span class="inline-flex min-h-[30px] w-fit items-center border border-[#e5e6e2] px-3 text-xs font-bold text-ink">{{ $order->status->label() }}</span>
                        <span class="font-extrabold text-ink md:text-end">{{ number_format((float) $order->total) }} ج.م</span>
                    </a>
                @endforeach
            </div>
            <div class="mt-6">{{ $orders->links() }}</div>
        @endif
    @endif
</div>
