{{-- One-page guest checkout (spec §6.7, M60–M62). The server
     re-validates everything inside the order transaction. --}}
<div class="ds-page">
    <x-breadcrumbs :items="[['label' => __('store.checkout'), 'url' => null]]" />
    <div class="ds-pagehead">
        <div>
            <h1>{{ __('store.checkout') }}</h1>
        </div>
    </div>

    <form wire:submit="submit" class="mt-6 grid gap-6 lg:grid-cols-[1fr_380px]" novalidate>
        <div class="{{ $errors->any() ? 'coupon-shake' : '' }}">
            {{-- Honeypot. The wrapper is the positioned parent and clips its
                 child, so the off-screen field can never widen the document
                 (an absolutely positioned field with no positioned ancestor
                 stretched the checkout to 10,389px wide). --}}
            <div class="relative h-0 w-0 overflow-hidden" aria-hidden="true">
                <div class="hidden">
                    <label for="co-website">Website</label>
                    <input id="co-website" type="text" wire:model="website" tabindex="-1" autocomplete="off" aria-hidden="true">
                </div>
            </div>

            @if($orderError)
                <p class="mb-4 rounded-sm bg-danger/10 px-4 py-3 font-bold text-danger" role="alert">{{ $orderError }}</p>
            @endif

            {{-- Customer data --}}
            <section class="ds-panel" aria-label="{{ __('store.customer_data') }}">
                <h2 class="ds-panel__title">{{ __('store.customer_data') }}</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="co-name" class="ds-label">{{ __('store.full_name') }}</label>
                        <input id="co-name" type="text" wire:model="name" class="ds-input">
                        @error('name') <p class="ds-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="co-phone" class="ds-label">{{ __('store.phone') }}</label>
                        <input id="co-phone" type="tel" wire:model="phone" class="ds-input">
                        @error('phone') <p class="ds-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="co-email" class="ds-label">{{ __('store.email_optional') }}</label>
                        <input id="co-email" type="email" wire:model="email" class="ds-input">
                        @error('email') <p class="ds-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="co-phone-alt" class="ds-label">{{ __('store.phone_alt_optional') }}</label>
                        <input id="co-phone-alt" type="tel" wire:model="phoneAlt" class="ds-input">
                        @error('phoneAlt') <p class="ds-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            {{-- Address --}}
            <section class="ds-panel mt-4" aria-label="{{ __('store.address_detail') }}">
                <h2 class="ds-panel__title">{{ __('store.shipping_address') }}</h2>

                {{-- Collect from the branch (owner report, 21 Dec 2026): the home
                     page already promises branch pickup, so checkout offers it.
                     Owner-switchable in the store settings. --}}
                @if($pickupEnabled)
                    <fieldset class="mt-4 grid gap-2 sm:grid-cols-2">
                        <legend class="sr-only">{{ __('store.delivery_method') }}</legend>
                        <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-sm border border-wire px-3 font-semibold text-ink">
                            <input type="radio" wire:model.live="delivery" value="delivery" style="accent-color:#c49a45">
                            {{ __('store.delivery_to_address') }}
                        </label>
                        <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-sm border border-wire px-3 font-semibold text-ink">
                            <input type="radio" wire:model.live="delivery" value="pickup" style="accent-color:#c49a45">
                            {{ __('store.pickup_from_branch') }}
                        </label>
                    </fieldset>
                @endif

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @if($pickup)
                        <div class="sm:col-span-2">
                            <p class="font-extrabold text-ink">{{ $pickupAddress }}</p>
                            <p class="mt-1 text-sm text-muted">{{ __('store.pickup_note') }}</p>
                        </div>
                    @else
                    <div>
                        <label for="co-gov" class="ds-label">{{ __('store.governorate') }}</label>
                        <select id="co-gov" wire:model.live="governorateId" class="ui-select ds-input">
                            <option value="">{{ __('store.choose_governorate') }}</option>
                            @foreach($rates as $rate)
                                <option value="{{ $rate->id }}">{{ $rate->name_ar }} — {{ \App\Support\Money::format((string) $rate->fee) }}</option>
                            @endforeach
                        </select>
                        @error('governorateId') <p class="ds-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="co-city" class="ds-label">{{ __('store.city') }}</label>
                        <input id="co-city" type="text" wire:model="city" class="ds-input">
                        @error('city') <p class="ds-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="co-address" class="ds-label">{{ __('store.address_detail') }}</label>
                        <textarea id="co-address" wire:model="address" rows="2" class="ds-input"></textarea>
                        @error('address') <p class="ds-error">{{ $message }}</p> @enderror
                    </div>
                    @endif
                    <div class="sm:col-span-2">
                        <label for="co-notes" class="ds-label">{{ __('store.notes_optional') }}</label>
                        <textarea id="co-notes" wire:model="notes" rows="2" class="ds-input"></textarea>
                        @error('notes') <p class="ds-error">{{ $message }}</p> @enderror
                    </div>
                </div>
                @if(! $pickup && $selectedRate && $selectedRate->est_days_min)
                    <p class="mt-3 flex items-center gap-2 text-sm text-muted">
                        <x-icons.truck :size="18" aria-hidden="true" />
                        {{ __('store.delivery_estimate') }}: {{ $selectedRate->est_days_min }}@if($selectedRate->est_days_max)–{{ $selectedRate->est_days_max }}@endif {{ __('store.days') }}
                    </p>
                @endif
            </section>

            {{-- Payment methods from settings --}}
            <section class="ds-panel mt-4" aria-label="{{ __('store.payment_methods') }}">
                <h2 class="ds-panel__title">{{ __('store.payment_methods') }}</h2>
                <div class="mt-4 space-y-3">
                    @foreach($methods as $method)
                        <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-sm border border-wire px-4 py-3 has-[:checked]:border-primary has-[:checked]:bg-primary/10">
                            <input type="radio" wire:model.live="paymentMethod" value="{{ $method->value }}" class="h-5 w-5 accent-[#E0A800]">
                            <span class="font-bold text-ink">{{ $method->label() }}</span>
                        </label>
                        @if($method->value === 'bank_transfer' && $paymentMethod === 'bank_transfer' && $bankDetails !== '')
                            <div class="rounded-sm bg-canvas px-4 py-3 text-sm leading-7 text-body" role="note">
                                <p class="font-bold text-ink">{{ __('store.bank_transfer_hint') }}</p>
                                <p class="whitespace-pre-line">{{ $bankDetails }}</p>
                            </div>
                        @endif
                    @endforeach
                </div>
                @error('paymentMethod') <p class="ds-error">{{ $message }}</p> @enderror
            </section>
        </div>

        {{-- Summary (M62: totals cross-fade when the governorate changes). --}}
        <aside class="ds-panel h-fit lg:sticky lg:top-24">
            <h2 class="ds-panel__title">{{ __('store.order_summary') }}</h2>
            <ul class="mt-4 space-y-3">
                @foreach($lines as $line)
                    <li class="flex items-start justify-between gap-3 text-sm" wire:key="checkout-line-{{ $line['product_id'] }}-{{ $line['variant_id'] ?? 'base' }}">
                        <span class="min-w-0">
                            <span class="block truncate font-semibold text-ink">{{ $line['product']?->name }}</span>
                            <span class="text-muted">{{ \App\Support\ProductDisplay::formatQuantity($line['effective_quantity']) }} {{ $line['product'] ? unit_label($line['product']->unit_code) : '' }} × {{ $line['unit_price'] ? \App\Support\Money::format($line['unit_price']) : '' }}</span>
                        </span>
                        <span class="shrink-0 font-bold tabular-nums">{{ $line['line_total'] ? \App\Support\Money::format($line['line_total']) : '' }}</span>
                    </li>
                @endforeach
            </ul>
            <div wire:key="checkout-totals-{{ $governorateId ?? 'none' }}-{{ $total }}" class="totals-flash relative mt-4 border-t border-wire pt-4">
                <dl class="space-y-2">
                    <div class="flex justify-between"><dt class="text-muted">{{ __('store.subtotal') }}</dt><dd class="font-bold tabular-nums">{{ \App\Support\Money::format($subtotal) }}</dd></div>
                    @if($coupon)
                        <div class="flex justify-between"><dt class="text-muted">{{ __('store.coupon_code') }} <span dir="ltr" class="font-bold text-ink">{{ $coupon->code }}</span></dt><dd class="font-bold tabular-nums text-success">− {{ \App\Support\Money::format($discount) }}</dd></div>
                    @endif
                    <div class="flex justify-between">
                        <dt class="text-muted">{{ $pickup ? __('store.pickup_from_branch') : __('store.shipping') }}</dt>
                        <dd class="font-bold tabular-nums">
                            @if($pickup)
                                <span class="text-success">{{ __('store.free') }}</span>
                            @elseif($fee === null)
                                <span class="font-semibold text-muted">{{ __('store.shipping_at_checkout') }}</span>
                            @elseif($fee === '0.00')
                                <span class="text-success">{{ __('store.free') }}</span>
                            @else
                                {{ \App\Support\Money::format($fee) }}
                            @endif
                        </dd>
                    </div>
                    <div class="flex justify-between border-t border-wire pt-3 text-lg"><dt class="font-extrabold text-ink">{{ __('store.total') }}</dt><dd class="font-extrabold tabular-nums text-ink">{{ \App\Support\Money::format($total) }}</dd></div>
                </dl>
            </div>

            {{-- Shipping cost and timing are confirmed on WhatsApp, which is
                 only true for a delivery. A pickup order pays no shipping, so
                 the note is not shown at all (owner decision, 22 Dec 2026). --}}
            @if(! $pickup)
                <div class="mt-5">
                    <x-free-shipping-strip />
                </div>
            @endif

            {{-- M60: confirm button with bolt-loader state. --}}
            <button type="submit" wire:loading.attr="disabled" wire:target="submit"
                    class="x-btn btn-sheen relative mt-6 w-full bg-primary text-ink hover:bg-primary-600 disabled:opacity-60">
                <span wire:loading.remove wire:target="submit">{{ __('store.confirm_order') }}</span>
                <span wire:loading wire:target="submit" class="inline-flex items-center gap-2">
                    <x-electric.bolt-loader :size="18" /> {{ __('store.confirming_order') }}
                </span>
            </button>
            <p class="mt-3 text-center text-sm text-muted">{{ setting('delivery_estimate_text', '') }}</p>
        </aside>
    </form>
</div>
