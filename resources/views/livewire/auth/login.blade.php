<div class="ds mx-auto max-w-md px-4 pb-16 pt-8">
    <p class="ds-lbl">حسابك</p>
    <h1 class="mt-2 text-[32px] font-extrabold leading-[1.2] text-ink">{{ __('store.login') }}</h1>
    <p class="mt-2 text-[15px] leading-7 text-[#6b7280]">ادخل على حسابك لمتابعة طلباتك وحفظ عناوينك</p>
    <div class="mt-4 border-b border-[#e5e6e2]"></div>

    @if (session('status'))
        <div class="mt-6 border border-[#c49a45] bg-[#fbf7ee] p-4 text-sm text-[#6b7280]" role="status">{{ session('status') }}</div>
    @endif

    <form wire:submit="login" class="mt-6 grid gap-5 border border-[#e5e6e2] bg-white p-6">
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
                   autocomplete="current-password">
            @error('password') <p class="mt-1 text-sm text-[#b3261e]">{{ $message }}</p> @enderror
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

    <p class="mt-4 text-center text-sm text-[#6b7280]">أو اطلب من غير حساب على واتساب:
        <a href="https://wa.me/{{ setting('whatsapp_number', '201033808633') }}" class="font-semibold text-[#c49a45] hover:underline" dir="ltr">{{ setting('phones', ['01033808633'])[0] ?? '' }}</a>
    </p>
</div>
