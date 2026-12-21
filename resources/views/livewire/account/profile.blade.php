<div class="ds mx-auto max-w-3xl px-4 pb-16 pt-8">
    @include('livewire.account.partials.nav')

    <p class="ds-lbl mt-10">حسابك</p>
    <h1 class="mt-2 text-[26px] font-extrabold leading-[1.2] text-ink md:text-[34px]">{{ __('store.my_profile') }}</h1>
    <div class="mt-4 border-b border-wire"></div>

    <form wire:submit="save" class="mt-6 grid gap-5 ds-panel">
        <div>
            <label for="name" class="mb-2 block text-xs font-bold tracking-wide text-muted">{{ __('store.full_name') }}</label>
            <input id="name" wire:model="name" class="min-h-[46px] w-full rounded-[16px] border border-wire bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
            @error('name') <p class="ds-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="phone" class="mb-2 block text-xs font-bold tracking-wide text-muted">{{ __('store.phone') ?? 'رقم الموبايل' }}</label>
            <input id="phone" wire:model="phone" dir="ltr" class="min-h-[46px] w-full rounded-[16px] border border-wire bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
            @error('phone') <p class="ds-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="email" class="mb-2 block text-xs font-bold tracking-wide text-muted">{{ __('store.email_optional') }}</label>
            <input id="email" type="email" wire:model="email" dir="ltr" class="min-h-[46px] w-full rounded-[16px] border border-wire bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
            @error('email') <p class="ds-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="email_password" class="mb-2 block text-xs font-bold tracking-wide text-muted">{{ __('store.current_password') }}</label>
            <input id="email_password" type="password" wire:model="emailPassword" autocomplete="current-password" class="min-h-[46px] w-full rounded-[16px] border border-wire bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
            <p class="mt-1 text-xs text-muted">مطلوبة بس لما تغيّر البريد الإلكتروني.</p>
            @error('emailPassword') <p class="ds-error">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="ds-btn ds-btn--gold w-fit">{{ __('store.save') }}</button>
    </form>

    <form wire:submit="changePassword" class="mt-6 grid gap-5 ds-panel">
        <h2 class="ds-panel__title">{{ __('store.new_password') }}</h2>
        <div>
            <label for="current_password" class="mb-2 block text-xs font-bold tracking-wide text-muted">{{ __('store.current_password') }}</label>
            <div class="pw">
                <input id="current_password" type="password" wire:model="currentPassword" class="min-h-[46px] w-full rounded-[16px] border border-wire bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
                <button type="button" class="pw__eye" data-pw-toggle aria-pressed="false" aria-label="إظهار كلمة المرور">
                    <svg class="pw__on" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3.2"/></svg>
                    <svg class="pw__off" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4l16 16"/><path d="M9.9 5.9A9.6 9.6 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17 17 0 0 1-2.6 3.4M6.3 8.3A17.6 17.6 0 0 0 2.5 12S6 18.5 12 18.5a9.4 9.4 0 0 0 3.2-.55"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
            </div>
            @error('currentPassword') <p class="ds-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="new_password" class="mb-2 block text-xs font-bold tracking-wide text-muted">{{ __('store.new_password') }}</label>
            <div class="pw">
                <input id="new_password" type="password" wire:model="newPassword" class="min-h-[46px] w-full rounded-[16px] border border-wire bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
                <button type="button" class="pw__eye" data-pw-toggle aria-pressed="false" aria-label="إظهار كلمة المرور">
                    <svg class="pw__on" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3.2"/></svg>
                    <svg class="pw__off" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4l16 16"/><path d="M9.9 5.9A9.6 9.6 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17 17 0 0 1-2.6 3.4M6.3 8.3A17.6 17.6 0 0 0 2.5 12S6 18.5 12 18.5a9.4 9.4 0 0 0 3.2-.55"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
            </div>
            @error('newPassword') <p class="ds-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="new_password_confirmation" class="mb-2 block text-xs font-bold tracking-wide text-muted">{{ __('store.password_confirmation') }}</label>
            <div class="pw">
                <input id="new_password_confirmation" type="password" wire:model="newPasswordConfirmation" class="min-h-[46px] w-full rounded-[16px] border border-wire bg-white px-3 text-[15px] text-ink outline-none focus:border-[#c49a45]">
                <button type="button" class="pw__eye" data-pw-toggle aria-pressed="false" aria-label="إظهار كلمة المرور">
                    <svg class="pw__on" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3.2"/></svg>
                    <svg class="pw__off" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4l16 16"/><path d="M9.9 5.9A9.6 9.6 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17 17 0 0 1-2.6 3.4M6.3 8.3A17.6 17.6 0 0 0 2.5 12S6 18.5 12 18.5a9.4 9.4 0 0 0 3.2-.55"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
            </div>
            @error('newPasswordConfirmation') <p class="ds-error">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="ds-btn ds-btn--gold w-fit">{{ __('store.save') }}</button>
    </form>
</div>
