<div class="mx-auto max-w-md px-4 py-10">
    <h1 class="text-2xl font-extrabold text-ink">{{ __('store.forgot_password') }}</h1>
    <p class="mt-2 text-muted">{{ __('store.forgot_password_hint') }}</p>

    @if ($sent)
        <div class="mt-6 rounded-xl border border-success/40 bg-success/10 p-5 text-body" role="status">
            <p class="font-semibold text-ink">{{ __('store.reset_link_sent_title') }}</p>
            <p class="mt-1">{{ __('store.reset_link_sent_body') }}</p>
        </div>
        <p class="mt-4 text-center text-sm text-muted">
            <a href="{{ route('login') }}" wire:navigate class="font-bold text-link">{{ __('store.back_to_login') }}</a>
        </p>
    @else
        <form wire:submit="send" class="mt-6 grid gap-4 rounded-xl bg-surface p-5 shadow-sm">
            <div>
                <label for="email" class="mb-1 block font-semibold text-ink">{{ __('store.email') }}</label>
                <input id="email" type="email" wire:model="email" class="min-h-11 w-full rounded-lg border border-wire bg-white px-3" autocomplete="email" dir="ltr">
                @error('email') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
            </div>
            <x-btn type="submit" class="w-full" wire:loading.attr="disabled" wire:target="send">{{ __('store.send_reset_link') }}</x-btn>
            <p class="text-center text-sm text-muted">
                <a href="{{ route('login') }}" wire:navigate class="font-bold text-link">{{ __('store.back_to_login') }}</a>
            </p>
        </form>
    @endif
</div>
