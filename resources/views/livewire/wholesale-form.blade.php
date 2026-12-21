{{-- Wholesale form (spec §6.9). Honeypot field is hidden from humans. --}}
<div>
    @if($sent)
        <div class="rounded-[16px] border border-success/30 bg-success/10 px-4 py-8 text-center" role="status">
            <x-icons.badge-check :size="34" class="mx-auto text-success" />
            <p class="mt-3 font-bold text-ink">{{ __('store.wholesale_success') }}</p>
        </div>
    @else
        <form wire:submit="submit" class="space-y-4" novalidate>
            <div class="relative h-0 w-0 overflow-hidden" aria-hidden="true">
                <label class="absolute start-0 -top-[9999px]">Website <input type="text" wire:model="website" tabindex="-1" autocomplete="off"></label>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="ws-company" class="ds-label">اسم المحل / الشركة</label>
                    <input id="ws-company" type="text" wire:model="company" class="ds-input">
                    @error('company') <p class="ds-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="ws-name" class="ds-label">اسم المسؤول</label>
                    <input id="ws-name" type="text" wire:model="name" class="ds-input">
                    @error('name') <p class="ds-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="ws-phone" class="ds-label">رقم الموبايل</label>
                    <input id="ws-phone" type="tel" wire:model="phone" class="ds-input">
                    @error('phone') <p class="ds-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="ws-gov" class="ds-label">المحافظة</label>
                    <input id="ws-gov" type="text" wire:model="governorate" class="ds-input">
                    @error('governorate') <p class="ds-error">{{ $message }}</p> @enderror
                </div>
            </div>
            <div>
                <label for="ws-message" class="ds-label">تفاصيل الطلب</label>
                <textarea id="ws-message" wire:model="message" rows="6" placeholder="اكتب الأصناف والكميات المطلوبة" class="ds-input"></textarea>
                @error('message') <p class="ds-error">{{ $message }}</p> @enderror
            </div>
            <x-btn type="submit" class="w-full sm:w-auto" wire:loading.attr="disabled">إرسال طلب عرض السعر</x-btn>
        </form>
    @endif
</div>
