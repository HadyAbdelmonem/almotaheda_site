@props(['variant' => 'bar'])

@php
    // The demo notice is owner-switchable: settings → المتجر → إظهار شريط
    // «نسخة تجريبية». An absent setting means ON, so a fresh install always
    // carries the notice until the owner turns it off deliberately.
    $demoNoticeOn = (bool) setting('demo_notice_enabled', true);
@endphp

@if($demoNoticeOn)
    @if($variant === 'bar')
        {{-- Slim brand strip above the header. Yellow is the store accent, so it
             reads as part of the identity rather than an error banner.
             Only utility classes already present in the compiled stylesheet are
             used here (the CSS ships prebuilt; a new arbitrary class such as
             sm:inline would silently not exist and hide the text).
             Two wordings, one line each: the short one fits a 390px phone
             without wrapping or horizontal scroll, the full one explains
             itself from 768px up. --}}
        <div class="demo-notice-bar bg-primary text-ink">
            <p class="mx-auto flex max-w-7xl items-center justify-center gap-2 px-4 py-1.5 text-center text-xs font-bold leading-5">
                <x-icons.zap :size="12" class="shrink-0" />
                <span class="whitespace-nowrap md:hidden">نسخة تجريبية — الأسعار والصور للعرض فقط</span>
                <span class="hidden md:block">نسخة تجريبية — الأسعار والمخزون والصور معروضة للتجربة لحين اعتماد بيانات المحل النهائية.</span>
            </p>
        </div>
    @else
        {{-- Footer line: the same notice survives scrolling past the bar. --}}
        <p class="demo-notice-line mx-auto max-w-7xl px-4 text-center text-xs font-semibold text-white/60">
            نسخة تجريبية — الأسعار والمخزون والصور معروضة للتجربة لحين اعتماد بيانات المحل النهائية.
        </p>
    @endif
@endif
