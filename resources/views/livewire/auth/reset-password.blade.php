<div class="mx-auto max-w-md px-4 py-10">
    <h1 class="text-2xl font-extrabold text-ink">{{ __('store.reset_password') }}</h1>
    <p class="mt-2 text-muted">{{ __('store.reset_password_hint') }}</p>

    <form wire:submit="updatePassword" class="mt-6 grid gap-4 rounded-sm border border-wire bg-white p-5">
        <div>
            <label for="email" class="mb-1 block font-semibold text-ink">{{ __('store.email') }}</label>
            <input id="email" type="email" wire:model="email" class="min-h-11 w-full rounded-lg border border-wire bg-white px-3" autocomplete="email" dir="ltr">
            @error('email') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="new-password" class="mb-1 block font-semibold text-ink">{{ __('store.new_password') }}</label>
            <div class="pw">
                <input id="new-password" type="password" wire:model="password" class="min-h-11 w-full rounded-lg border border-wire bg-white px-3" autocomplete="new-password">
                <button type="button" class="pw__eye" data-pw-toggle aria-pressed="false" aria-label="إظهار كلمة المرور">
                    <svg class="pw__on" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3.2"/></svg>
                    <svg class="pw__off" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4l16 16"/><path d="M9.9 5.9A9.6 9.6 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17 17 0 0 1-2.6 3.4M6.3 8.3A17.6 17.6 0 0 0 2.5 12S6 18.5 12 18.5a9.4 9.4 0 0 0 3.2-.55"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
            </div>
            @error('password') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="new-password-confirmation" class="mb-1 block font-semibold text-ink">{{ __('store.password_confirmation') }}</label>
            <div class="pw">
                <input id="new-password-confirmation" type="password" wire:model="passwordConfirmation" class="min-h-11 w-full rounded-lg border border-wire bg-white px-3" autocomplete="new-password">
                <button type="button" class="pw__eye" data-pw-toggle aria-pressed="false" aria-label="إظهار كلمة المرور">
                    <svg class="pw__on" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3.2"/></svg>
                    <svg class="pw__off" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4l16 16"/><path d="M9.9 5.9A9.6 9.6 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17 17 0 0 1-2.6 3.4M6.3 8.3A17.6 17.6 0 0 0 2.5 12S6 18.5 12 18.5a9.4 9.4 0 0 0 3.2-.55"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
            </div>
            @error('passwordConfirmation') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
        </div>
        <x-btn type="submit" class="w-full" wire:loading.attr="disabled" wire:target="updatePassword">{{ __('store.reset_password') }}</x-btn>
        <p class="text-center text-sm text-muted">
            <a href="{{ route('login') }}" wire:navigate class="font-bold text-link">{{ __('store.back_to_login') }}</a>
        </p>
    </form>
</div>
