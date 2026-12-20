<div class="ds mx-auto max-w-md px-4 pb-16 pt-8">
    <p class="ds-lbl">حسابك</p>
    <h1 class="mt-2 text-[32px] font-extrabold leading-[1.2] text-ink">{{ __('store.forgot_password') }}</h1>
    <p class="mt-2 text-[15px] leading-7 text-[#6b7280]">{{ __('store.forgot_password_hint') }}</p>
    <div class="mt-4 border-b border-[#e5e6e2]"></div>

    @if ($sent)
        <div class="mt-6 border border-[#c49a45] bg-[#fbf7ee] p-5" role="status">
            <p class="font-bold text-ink">{{ __('store.reset_link_sent_title') }}</p>
            <p class="mt-1 text-sm text-[#6b7280]">{{ __('store.reset_link_sent_body') }}</p>
        </div>
        <p class="mt-4 text-center text-sm">
            <a href="{{ route('login') }}" wire:navigate class="font-semibold text-[#c49a45] hover:underline">{{ __('store.back_to_login') }}</a>
        </p>
    @else
        <form wire:submit="send" class="mt-6 grid gap-5 border border-[#e5e6e2] bg-white p-6">
            <div>
                <label for="email" class="mb-2 block text-xs font-bold tracking-wide text-[#6b7280]">{{ __('store.email') }}</label>
                <input id="email" type="email" wire:model="email" dir="ltr"
                       class="min-h-[46px] w-full border border-[#e5e6e2] bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]"
                       autocomplete="email">
                @error('email') <p class="mt-1 text-sm text-[#b3261e]">{{ $message }}</p> @enderror
            </div>
            <button type="submit" wire:loading.attr="disabled" wire:target="send" class="ds-btn ds-btn--gold w-full">{{ __('store.send_reset_link') }}</button>
            <p class="text-center text-sm">
                <a href="{{ route('login') }}" wire:navigate class="font-semibold text-[#c49a45] hover:underline">{{ __('store.back_to_login') }}</a>
            </p>
        </form>
    @endif
</div>
