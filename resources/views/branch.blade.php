@extends('layouts.app')

@section('content')
    <section class="mx-auto max-w-3xl px-4 py-8 md:px-6 md:py-10">
        <x-breadcrumbs :items="[['label' => 'الفرع', 'url' => null]]" />
        <h1 class="mt-4 text-3xl font-extrabold text-ink">الفرع</h1>
        <p class="mt-2 max-w-2xl text-muted">مكان الفرع وبيانات التواصل.</p>

        <div class="mt-6 rounded-sm border border-wire bg-white p-5 md:p-6">
            <h2 class="text-xl font-extrabold text-ink">العنوان</h2>
            @php $branchAddress = trim((string) setting('address', '')); @endphp
            <p class="mt-2 flex items-start gap-2 text-body">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="mt-1 shrink-0" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg>
                <span>{{ $branchAddress !== '' ? $branchAddress : 'التجمع الخامس، القاهرة' }}</span>
            </p>
            <p class="mt-3 text-sm text-muted">قبل ما تيجي، كلمنا على واتساب عشان نتأكد إن الفرع مفتوح ونجهّز طلبك.</p>
        </div>

        <div class="mt-4 rounded-sm border border-wire bg-white p-5 md:p-6">
            <h2 class="text-xl font-extrabold text-ink">التواصل</h2>
            @php
                $branchPhones = setting('phones', []);
                $branchPhones = is_array($branchPhones) ? array_values(array_filter(array_map(fn ($p) => trim((string) $p), $branchPhones))) : [];
                if ($branchPhones === [] && filled(setting('whatsapp_number'))) {
                    $branchPhones = [trim((string) setting('whatsapp_number'))];
                }
            @endphp
            @if($branchPhones !== [])
                <ul class="mt-3 space-y-1">
                    @foreach($branchPhones as $branchPhone)
                        <li>
                            <a href="tel:{{ preg_replace('/\D+/', '', $branchPhone) }}" class="flex min-h-11 items-center gap-2 font-bold text-ink hover:text-link">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></svg>
                                <span dir="ltr" class="num">{{ $branchPhone }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
            <x-whatsapp-button :message="__('store.whatsapp_general_message')" class="mt-4" />
        </div>

        <div class="mt-5 rounded-xl bg-ink p-5 text-white shadow-sm">
            <p class="font-extrabold text-primary">محتاج توصيل؟</p>
            <p class="mt-1 text-sm text-white/80">بنوصل لكل محافظات مصر، والشحن بيظهر قبل تأكيد الطلب.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <a href="{{ url('/pages/shipping-policy') }}" class="inline-flex min-h-11 items-center rounded-lg bg-primary px-4 font-extrabold text-ink">سياسة الشحن</a>
                <a href="{{ url('/products') }}" class="inline-flex min-h-11 items-center rounded-lg border border-white/25 px-4 font-semibold hover:border-primary hover:text-primary">كل المنتجات</a>
            </div>
        </div>
    </section>
@endsection
