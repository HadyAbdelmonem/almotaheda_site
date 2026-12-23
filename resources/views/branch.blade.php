@extends('layouts.app')

@section('content')
    <x-doc-shell title="الفرع" lede="مكان الفرع وبيانات التواصل."
                 :breadcrumbs="[['label' => 'الفرع', 'url' => null]]">

        <div class="ds-panel mt-6">
            <h2 class="ds-panel__title">العنوان</h2>
            <p class="mt-2 flex items-start gap-2 text-body">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="mt-1 shrink-0" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg>
                <span>{{ \App\Support\StoreContact::address() }}</span>
            </p>
            <p class="mt-3 flex items-start gap-2 text-body">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="mt-1 shrink-0" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                <span><span class="font-bold text-ink">مواعيد العمل:</span> {{ \App\Support\StoreContact::hours() }}</span>
            </p>
            <p class="mt-3 text-sm text-muted">قبل ما تيجي، كلمنا على واتساب عشان نتأكد إن الفرع مفتوح ونجهّز طلبك.</p>

            @php $branchMap = \App\Support\StoreContact::mapEmbedUrl(); @endphp
            @if($branchMap)
                <div class="mt-4 overflow-hidden rounded-sm border border-wire">
                    <iframe src="{{ $branchMap }}"
                            title="خريطة الفرع — {{ \App\Support\StoreContact::address() }}"
                            width="100%" height="320" style="border:0" loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                </div>
            @endif
        </div>

        <div class="ds-panel mt-4">
            <h2 class="ds-panel__title">التواصل</h2>
            @php
                $branchPhones = \App\Support\StoreContact::phones();
                $branchPhones = is_array($branchPhones) ? array_values(array_filter(array_map(fn ($p) => trim((string) $p), $branchPhones))) : [];
                if ($branchPhones === [] && filled(setting('whatsapp_number'))) {
                    $branchPhones = [trim((string) setting('whatsapp_number'))];
                }
                $branchEmail = \App\Support\StoreContact::email();
            @endphp
            @if($branchPhones !== [])
                <ul class="mt-3 space-y-1">
                    @foreach($branchPhones as $branchPhone)
                        <li>
                            <a href="tel:{{ \App\Support\StoreContact::tel($branchPhone) }}" class="flex min-h-11 items-center gap-2 font-bold text-ink hover:text-link">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></svg>
                                <span dir="ltr" class="num">{{ $branchPhone }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
            @if($branchEmail !== '')
                <a href="mailto:{{ $branchEmail }}" dir="ltr" class="mt-2 flex min-h-11 items-center gap-2 font-bold text-ink hover:text-link">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                    <span>{{ $branchEmail }}</span>
                </a>
            @endif
            <x-whatsapp-button :message="__('store.whatsapp_general_message')" class="mt-4" />
        </div>

        <div class="ds-doc__cta">
            <p class="ds-doc__cta-t">محتاج توصيل؟</p>
            <p>بنوصل لـ٢٧ محافظة، والشحن بيظهر قبل تأكيد الطلب.</p>
            <div class="ds-doc__cta-row">
                <a href="{{ url('/pages/shipping-policy') }}" class="ds-btn ds-btn--gold">سياسة الشحن</a>
                <a href="{{ url('/products') }}" class="ds-btn ds-btn--line">كل المنتجات</a>
            </div>
        </div>
    </x-doc-shell>
@endsection
