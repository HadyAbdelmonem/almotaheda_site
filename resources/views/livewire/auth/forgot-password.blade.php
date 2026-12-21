<div class="ds ds-page ds-page--slim">
    <p class="ds-lbl">حسابك</p>
    <h1 class="mt-2 text-[26px] font-extrabold leading-[1.2] text-ink md:text-[30px]">{{ __('store.forgot_password') }}</h1>
    <p class="mt-2 text-sm leading-7 text-muted">{{ __('store.forgot_password_hint') }}</p>
    <div class="mt-4 border-b border-wire"></div>

    @if ($sent)
        <div class="mt-6 border border-[#c49a45] bg-[#fbf7ee] p-5" role="status">
            <p class="font-bold text-ink">{{ __('store.reset_link_sent_title') }}</p>
            <p class="mt-1 text-sm text-[#6b7280]">{{ __('store.reset_link_sent_body') }}</p>
        </div>
        <p class="mt-4 text-center text-sm">
            <a href="{{ route('login') }}" wire:navigate class="font-semibold text-[#c49a45] hover:underline">{{ __('store.back_to_login') }}</a>
        </p>
    @else
        <form wire:submit="send" class="ds-panel ds-formgrid mt-6">
            <div>
                <label for="email" class="ds-label">{{ __('store.email') }}</label>
                <input id="email" type="email" wire:model="email" dir="ltr"
                       class="ds-input"
                       autocomplete="email">
                @error('email') <p class="ds-error">{{ $message }}</p> @enderror
            </div>
            <button type="submit" wire:loading.attr="disabled" wire:target="send" class="ds-btn ds-btn--gold w-full">{{ __('store.send_reset_link') }}</button>
            <p class="text-center text-sm">
                <a href="{{ route('login') }}" wire:navigate class="font-semibold text-[#c49a45] hover:underline">{{ __('store.back_to_login') }}</a>
            </p>
        </form>
    @endif
</div>
