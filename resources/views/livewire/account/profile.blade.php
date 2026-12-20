<div class="ds mx-auto max-w-3xl px-4 pb-16 pt-8">
    @include('livewire.account.partials.nav')

    <p class="ds-lbl mt-10">حسابك</p>
    <h1 class="mt-2 text-[32px] font-extrabold leading-[1.2] text-ink">{{ __('store.my_profile') }}</h1>
    <div class="mt-4 border-b border-[#e5e6e2]"></div>

    <form wire:submit="save" class="mt-6 grid gap-5 border border-[#e5e6e2] bg-white p-6">
        <div>
            <label for="name" class="mb-2 block text-xs font-bold tracking-wide text-[#6b7280]">{{ __('store.full_name') }}</label>
            <input id="name" wire:model="name" class="min-h-[46px] w-full border border-[#e5e6e2] bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
            @error('name') <p class="mt-1 text-sm text-[#b3261e]">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="phone" class="mb-2 block text-xs font-bold tracking-wide text-[#6b7280]">{{ __('store.phone') ?? 'رقم الموبايل' }}</label>
            <input id="phone" wire:model="phone" dir="ltr" class="min-h-[46px] w-full border border-[#e5e6e2] bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
            @error('phone') <p class="mt-1 text-sm text-[#b3261e]">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="email" class="mb-2 block text-xs font-bold tracking-wide text-[#6b7280]">{{ __('store.email_optional') }}</label>
            <input id="email" type="email" wire:model="email" dir="ltr" class="min-h-[46px] w-full border border-[#e5e6e2] bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
            @error('email') <p class="mt-1 text-sm text-[#b3261e]">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="ds-btn ds-btn--gold w-fit">{{ __('store.save') }}</button>
    </form>

    <form wire:submit="changePassword" class="mt-6 grid gap-5 border border-[#e5e6e2] bg-white p-6">
        <h2 class="text-lg font-extrabold text-ink">{{ __('store.new_password') }}</h2>
        <div>
            <label for="current_password" class="mb-2 block text-xs font-bold tracking-wide text-[#6b7280]">{{ __('store.current_password') }}</label>
            <input id="current_password" type="password" wire:model="currentPassword" class="min-h-[46px] w-full border border-[#e5e6e2] bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
            @error('currentPassword') <p class="mt-1 text-sm text-[#b3261e]">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="new_password" class="mb-2 block text-xs font-bold tracking-wide text-[#6b7280]">{{ __('store.new_password') }}</label>
            <input id="new_password" type="password" wire:model="newPassword" class="min-h-[46px] w-full border border-[#e5e6e2] bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
            @error('newPassword') <p class="mt-1 text-sm text-[#b3261e]">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="new_password_confirmation" class="mb-2 block text-xs font-bold tracking-wide text-[#6b7280]">{{ __('store.password_confirmation') }}</label>
            <input id="new_password_confirmation" type="password" wire:model="newPasswordConfirmation" class="min-h-[46px] w-full border border-[#e5e6e2] bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
            @error('newPasswordConfirmation') <p class="mt-1 text-sm text-[#b3261e]">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="ds-btn ds-btn--gold w-fit">{{ __('store.save') }}</button>
    </form>
</div>
