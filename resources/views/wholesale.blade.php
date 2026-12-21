@extends('layouts.app')

@section('content')
    <section class="ds ds-page">
        <x-breadcrumbs :items="[['label' => __('store.wholesale_title'), 'url' => null]]" />
        <h1 class="mt-4 text-[26px] font-extrabold leading-tight text-ink md:text-[34px]">{{ __('store.wholesale_title') }}</h1>
        <p class="mt-2 max-w-2xl text-sm leading-[1.9] text-muted md:text-[15px]">{{ __('store.wholesale_hint') }}</p>
        <div class="mt-6 grid gap-5 lg:grid-cols-[1fr_320px]">
            <div class="ds-panel">
                <livewire:wholesale-form />
            </div>
            <aside class="h-fit rounded-[16px] bg-ink p-5 text-white">
                <h2 class="text-lg font-extrabold">ليه تطلب جملة مننا؟</h2>
                <ul class="mt-3 space-y-3 text-sm font-semibold text-white/85">
                    <li class="flex gap-2"><span class="text-primary">•</span> أسعار خاصة للكميات والمشاريع</li>
                    <li class="flex gap-2"><span class="text-primary">•</span> ماركات معروفة وتوريد منتظم</li>
                    <li class="flex gap-2"><span class="text-primary">•</span> فاتورة رسمية مع كل طلب</li>
                    <li class="flex gap-2"><span class="text-primary">•</span> متابعة على واتساب من أول الطلب لحد التسليم</li>
                </ul>
                <a href="{{ \App\Support\StoreContact::whatsappUrl() }}" class="ds-btn ds-btn--gold mt-5 w-full">كلمنا على واتساب</a>
            </aside>
        </div>
    </section>
@endsection
