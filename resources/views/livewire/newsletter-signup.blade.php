<div>
    @if($done)
        <p class="ds-signup__ok">وصلنا إيميلك، هنبعتلك جديد الصفا وعروضه.</p>
    @else
        <form wire:submit="submit" class="ds-signup__form">
            <input type="email" wire:model="email" placeholder="بريدك الإلكتروني" aria-label="بريدك الإلكتروني" required>
            {{-- Honeypot: hidden from people, tempting to bots. --}}
            <div class="ds-signup__trap" aria-hidden="true">
                <label>موقعك<input type="text" wire:model="website" tabindex="-1" autocomplete="off"></label>
            </div>
            <button type="submit" wire:loading.attr="disabled">اشترك</button>
        </form>
        @error('email') <p class="ds-signup__err">{{ $message }}</p> @enderror
    @endif
</div>
