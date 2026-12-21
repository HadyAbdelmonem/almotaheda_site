{{-- Contact form (spec §6.9). Honeypot field is hidden from humans. --}}
<div>
    @if($sent)
        <div class="rounded-[16px] border border-success/30 bg-success/10 px-4 py-8 text-center" role="status">
            <x-icons.badge-check :size="34" class="mx-auto text-success" />
            <p class="mt-3 font-bold text-ink">{{ __('store.contact_success') }}</p>
        </div>
    @else
        <form wire:submit="submit" class="space-y-4" novalidate>
            <div class="relative h-0 w-0 overflow-hidden" aria-hidden="true">
                <label class="absolute start-0 -top-[9999px]">Website <input type="text" wire:model="website" tabindex="-1" autocomplete="off"></label>
            </div>
            <div>
                <label for="contact-name" class="ds-label">{{ __('store.full_name') }}</label>
                <input id="contact-name" type="text" wire:model="name" class="ds-input">
                @error('name') <p class="ds-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="contact-phone" class="ds-label">{{ __('store.phone') }}</label>
                <input id="contact-phone" type="tel" wire:model="phone" class="ds-input">
                @error('phone') <p class="ds-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="contact-email" class="ds-label">{{ __('store.email_optional') }}</label>
                <input id="contact-email" type="email" wire:model="email" class="ds-input">
                @error('email') <p class="ds-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="contact-message" class="ds-label">{{ __('store.message') }}</label>
                <textarea id="contact-message" wire:model="message" rows="5" class="ds-input"></textarea>
                @error('message') <p class="ds-error">{{ $message }}</p> @enderror
            </div>
            <x-btn type="submit" class="w-full sm:w-auto" wire:loading.attr="disabled">{{ __('store.send') }}</x-btn>
        </form>
    @endif
</div>
