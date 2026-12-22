<div class="ds ds-page ds-page--slim">
    <p class="ds-lbl">حسابك</p>
    <h1 class="mt-2 text-[26px] font-extrabold leading-[1.2] text-ink md:text-[30px]">{{ __('store.login') }}</h1>
    <p class="mt-2 text-sm leading-7 text-muted">ادخل على حسابك لمتابعة طلباتك وحفظ عناوينك</p>
    <div class="mt-4 border-b border-wire"></div>

    @if (session('status'))
        <div class="mt-6 border border-[#c49a45] bg-[#fbf7ee] p-4 text-sm text-[#6b7280]" role="status">{{ session('status') }}</div>
    @endif

    <form wire:submit="login" class="ds-panel ds-formgrid mt-6">
        <div>
            <label for="identifier" class="ds-label">{{ __('store.identifier') }}</label>
            <input id="identifier" type="text" wire:model="identifier"
                   class="ds-input"
                   autocomplete="username">
            @error('identifier') <p class="ds-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="ds-label">{{ __('store.password') }}</label>
            <div class="pw">
                <input id="password" type="password" wire:model="password" class="ds-input" autocomplete="current-password">
                <button type="button" class="pw__eye" data-pw-toggle aria-pressed="false" aria-label="إظهار كلمة المرور">
                    <svg class="pw__on" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3.2"/></svg>
                    <svg class="pw__off" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4l16 16"/><path d="M9.9 5.9A9.6 9.6 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17 17 0 0 1-2.6 3.4M6.3 8.3A17.6 17.6 0 0 0 2.5 12S6 18.5 12 18.5a9.4 9.4 0 0 0 3.2-.55"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
            </div>
            @error('password') <p class="ds-error">{{ $message }}</p> @enderror
            <p class="mt-2 text-sm">
                <a href="{{ route('password.request') }}" wire:navigate class="font-semibold text-[#c49a45] hover:underline">{{ __('store.forgot_password') }}</a>
            </p>
        </div>
        <label class="flex items-center gap-2 text-sm text-[#6b7280]">
            <input type="checkbox" wire:model="remember"> {{ __('store.remember_me') }}
        </label>
        <button type="submit" wire:loading.attr="disabled" class="ds-btn ds-btn--gold w-full">{{ __('store.login') }}</button>
        <p class="text-center text-sm text-[#6b7280]">{{ __('store.no_account_yet') }}
            <a href="{{ route('register') }}" wire:navigate class="font-semibold text-[#c49a45] hover:underline">{{ __('store.register') }}</a>
        </p>
    </form>

    @include('partials.google-button')

    <p class="mt-4 text-center text-sm text-[#6b7280]">أو اطلب من غير حساب على واتساب:
        <a href="{{ \App\Support\StoreContact::whatsappUrl() }}" class="font-semibold text-[#c49a45] hover:underline" dir="ltr">{{ \App\Support\StoreContact::phone() }}</a>
    </p>
</div>
