<div class="ds mx-auto max-w-3xl px-4 pb-16 pt-8">
    @include('livewire.account.partials.nav')

    <p class="ds-lbl mt-10">حسابك</p>
    <h1 class="mt-2 text-[26px] font-extrabold leading-[1.2] text-ink md:text-[34px]">{{ __('store.my_addresses') }}</h1>
    <div class="mt-4 border-b border-wire"></div>

    <div class="mt-6 grid gap-3">
        @foreach($addresses as $address)
            <article class="ds-panel">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-extrabold text-ink">{{ $address->label }}</span>
                    @if($address->is_default)
                        <span class="inline-flex min-h-[26px] items-center border border-[#c49a45] px-2.5 text-[11px] font-bold text-[#c49a45]">{{ __('store.default_address') }}</span>
                    @endif
                </div>
                <p class="mt-2 text-sm text-muted">{{ $address->recipient_name }} — <span dir="ltr">{{ $address->phone }}</span></p>
                <p class="text-sm text-muted">{{ $address->governorate }}، {{ $address->city }}، {{ $address->address_line }}</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <button wire:click="edit({{ $address->id }})" class="inline-flex min-h-11 items-center border border-wire px-4 text-[13px] font-semibold text-ink transition-colors hover:border-[#c49a45] hover:text-[#c49a45]">{{ __('store.edit') }}</button>
                    @unless($address->is_default)
                        <button wire:click="makeDefault({{ $address->id }})" class="inline-flex min-h-11 items-center border border-wire px-4 text-[13px] font-semibold text-ink transition-colors hover:border-[#c49a45] hover:text-[#c49a45]">{{ __('store.make_default') }}</button>
                    @endunless
                    {{-- Two steps in the page itself: a browser confirm is
                         easy to miss on a phone (owner report, 21 Dec 2026). --}}
                    @if($confirmingDelete === $address->id)
                        <span class="inline-flex flex-wrap items-center gap-2 border border-[#b3261e] px-3 py-1 text-[13px] font-semibold text-danger">
                            متأكد من حذف العنوان؟
                            <button wire:click="delete({{ $address->id }})" class="min-h-9 border border-[#b3261e] bg-[#b3261e] px-3 font-bold text-white">{{ __('store.delete') }}</button>
                            <button wire:click="cancelDelete" class="min-h-9 border border-[#b3261e] px-3 font-bold">{{ __('store.cancel') }}</button>
                        </span>
                    @else
                        <button wire:click="askDelete({{ $address->id }})" class="inline-flex min-h-11 items-center border border-[#b3261e] px-4 text-[13px] font-semibold text-danger">{{ __('store.delete') }}</button>
                    @endif
                </div>
            </article>
        @endforeach
    </div>

    <form wire:submit="save" class="mt-8 grid gap-5 ds-panel">
        <h2 class="ds-panel__title">{{ $editingId ? __('store.edit') : __('store.add_address') }}</h2>
        <div class="grid gap-5 md:grid-cols-2">
            <div>
                <label class="mb-2 block text-xs font-bold tracking-wide text-muted" for="label">{{ __('store.address_label') }}</label>
                <input id="label" wire:model="label" class="min-h-[46px] w-full rounded-[16px] border border-wire bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
                @error('label') <p class="ds-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-2 block text-xs font-bold tracking-wide text-muted" for="recipient">{{ __('store.recipient_name') }}</label>
                <input id="recipient" wire:model="recipientName" class="min-h-[46px] w-full rounded-[16px] border border-wire bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
                @error('recipientName') <p class="ds-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-2 block text-xs font-bold tracking-wide text-muted" for="phone">رقم الموبايل</label>
                <input id="phone" wire:model="phone" dir="ltr" class="min-h-[46px] w-full rounded-[16px] border border-wire bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
                @error('phone') <p class="ds-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-2 block text-xs font-bold tracking-wide text-muted" for="gov">{{ __('store.governorate') }}</label>
                <select id="gov" wire:model="governorate" class="ui-select min-h-[46px] w-full rounded-[16px] border border-wire bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
                    <option value="">{{ __('store.choose_governorate') }}</option>
                    @foreach($governorates as $gov)<option value="{{ $gov }}">{{ $gov }}</option>@endforeach
                </select>
                @error('governorate') <p class="ds-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-2 block text-xs font-bold tracking-wide text-muted" for="city">{{ __('store.city') }}</label>
                <input id="city" wire:model="city" class="min-h-[46px] w-full rounded-[16px] border border-wire bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
                @error('city') <p class="ds-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-2 block text-xs font-bold tracking-wide text-muted" for="line">{{ __('store.address_detail') }}</label>
                <input id="line" wire:model="addressLine" class="min-h-[46px] w-full rounded-[16px] border border-wire bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
                @error('addressLine') <p class="ds-error">{{ $message }}</p> @enderror
            </div>
        </div>
        <label class="flex items-center gap-2 text-sm text-muted"><input type="checkbox" wire:model="isDefault"> {{ __('store.default_address') }}</label>
        <button type="submit" class="ds-btn ds-btn--gold w-fit">{{ __('store.save') }}</button>
    </form>
</div>
