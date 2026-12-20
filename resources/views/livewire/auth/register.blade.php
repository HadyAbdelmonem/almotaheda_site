<div class="ds mx-auto max-w-md px-4 pb-16 pt-8">
    <p class="ds-lbl">حسابك</p>
    <h1 class="mt-2 text-[32px] font-extrabold leading-[1.2] text-ink">{{ __('store.register') }}</h1>
    <div class="mt-4 border-b border-[#e5e6e2]"></div>

    <form wire:submit="register" class="mt-6 grid gap-5 border border-[#e5e6e2] bg-white p-6">
        <div>
            <label for="name" class="mb-2 block text-xs font-bold tracking-wide text-[#6b7280]">{{ __('store.full_name') }}</label>
            <input id="name" type="text" wire:model="name"
                   class="min-h-[46px] w-full border border-[#e5e6e2] bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]"
                   autocomplete="name">
            @error('name') <p class="mt-1 text-sm text-[#b3261e]">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="identifier" class="mb-2 block text-xs font-bold tracking-wide text-[#6b7280]">{{ __('store.identifier') }}</label>
            <input id="identifier" type="text" wire:model="identifier"
                   class="min-h-[46px] w-full border border-[#e5e6e2] bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]"
                   autocomplete="username">
            @error('identifier') <p class="mt-1 text-sm text-[#b3261e]">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="mb-2 block text-xs font-bold tracking-wide text-[#6b7280]">{{ __('store.password') }}</label>
            <input id="password" type="password" wire:model="password"
                   class="min-h-[46px] w-full border border-[#e5e6e2] bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]"
                   autocomplete="new-password">
            @error('password') <p class="mt-1 text-sm text-[#b3261e]">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation" class="mb-2 block text-xs font-bold tracking-wide text-[#6b7280]">{{ __('store.password_confirmation') }}</label>
            <input id="password_confirmation" type="password" wire:model="passwordConfirmation"
                   class="min-h-[46px] w-full border border-[#e5e6e2] bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]"
                   autocomplete="new-password">
            @error('passwordConfirmation') <p class="mt-1 text-sm text-[#b3261e]">{{ $message }}</p> @enderror
        </div>
        <button type="submit" wire:loading.attr="disabled" class="ds-btn ds-btn--gold w-full">{{ __('store.register') }}</button>
        <p class="text-center text-sm text-[#6b7280]">{{ __('store.have_account') }}
            <a href="{{ route('login') }}" wire:navigate class="font-semibold text-[#c49a45] hover:underline">{{ __('store.login') }}</a>
        </p>
    </form>
</div>
