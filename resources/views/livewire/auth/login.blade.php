<div class="mx-auto max-w-md px-4 py-10">
    <h1 class="text-2xl font-extrabold text-ink">{{ __('store.login') }}</h1>
    <p class="mt-2 text-muted">ادخل على حسابك لمتابعة طلباتك وحفظ عناوينك</p>
    @if (session('status'))
        <div class="mt-6 rounded-xl border border-success/40 bg-success/10 p-4 text-body" role="status">{{ session('status') }}</div>
    @endif
    <form wire:submit="login" class="mt-6 grid gap-4 rounded-xl bg-surface p-5 shadow-sm">
        <div>
            <label for="identifier" class="mb-1 block font-semibold text-ink">{{ __('store.identifier') }}</label>
            <input id="identifier" type="text" wire:model="identifier" class="min-h-11 w-full rounded-lg border border-wire bg-white px-3" autocomplete="username">
            @error('identifier') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="mb-1 block font-semibold text-ink">{{ __('store.password') }}</label>
            <input id="password" type="password" wire:model="password" class="min-h-11 w-full rounded-lg border border-wire bg-white px-3" autocomplete="current-password">
            @error('password') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
            <p class="mt-2 text-sm">
                <a href="{{ route('password.request') }}" wire:navigate class="font-bold text-link">{{ __('store.forgot_password') }}</a>
            </p>
        </div>
        <label class="flex items-center gap-2 text-sm text-body">
            <input type="checkbox" wire:model="remember"> {{ __('store.remember_me') }}
        </label>
        <x-btn type="submit" class="w-full">{{ __('store.login') }}</x-btn>
        <p class="text-center text-sm text-muted">{{ __('store.no_account_yet') }}
            <a href="{{ route('register') }}" wire:navigate class="font-bold text-link">{{ __('store.register') }}</a>
        </p>
    </form>
    <p class="mt-4 text-center text-sm text-muted">أو اطلب من غير حساب على واتساب:
        <a href="https://wa.me/{{ setting('whatsapp_number', '201033808633') }}" class="font-bold text-link" dir="ltr">{{ setting('phones', ['01033808633'])[0] ?? '' }}</a>
    </p>
</div>
