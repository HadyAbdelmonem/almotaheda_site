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
            <input id="new-password" type="password" wire:model="password" class="min-h-11 w-full rounded-lg border border-wire bg-white px-3" autocomplete="new-password">
            @error('password') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="new-password-confirmation" class="mb-1 block font-semibold text-ink">{{ __('store.password_confirmation') }}</label>
            <input id="new-password-confirmation" type="password" wire:model="passwordConfirmation" class="min-h-11 w-full rounded-lg border border-wire bg-white px-3" autocomplete="new-password">
            @error('passwordConfirmation') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
        </div>
        <x-btn type="submit" class="w-full" wire:loading.attr="disabled" wire:target="updatePassword">{{ __('store.reset_password') }}</x-btn>
        <p class="text-center text-sm text-muted">
            <a href="{{ route('login') }}" wire:navigate class="font-bold text-link">{{ __('store.back_to_login') }}</a>
        </p>
    </form>
</div>
