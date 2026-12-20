@extends('layouts.app')

@section('content')
    <section class="mx-auto max-w-5xl px-4 py-8 md:px-6 md:py-10">
        <x-breadcrumbs :items="[['label' => __('store.wholesale_title'), 'url' => null]]" />
        <h1 class="mt-4 text-3xl font-extrabold text-ink">{{ __('store.wholesale_title') }}</h1>
        <p class="mt-2 max-w-2xl text-muted">{{ __('store.wholesale_hint') }}</p>
        <div class="mt-6 grid gap-5 lg:grid-cols-[1fr_320px]">
            <div class="rounded-sm border border-wire bg-white p-5">
                <livewire:wholesale-form />
            </div>
            <aside class="h-fit rounded-xl bg-ink p-5 text-white shadow-sm">
                <h2 class="text-lg font-extrabold">ليه تطلب جملة مننا؟</h2>
                <ul class="mt-3 space-y-3 text-sm font-semibold text-white/85">
                    <li class="flex gap-2"><span class="text-primary">•</span> أسعار خاصة للكميات والمشاريع</li>
                    <li class="flex gap-2"><span class="text-primary">•</span> ماركات معروفة وتوريد منتظم</li>
                    <li class="flex gap-2"><span class="text-primary">•</span> فاتورة رسمية مع كل طلب</li>
                    <li class="flex gap-2"><span class="text-primary">•</span> متابعة على واتساب من أول الطلب لحد التسليم</li>
                </ul>
                <a href="https://wa.me/{{ setting('whatsapp_number', '201033808633') }}" class="mt-5 inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-primary px-4 font-extrabold text-ink">كلمنا على واتساب</a>
            </aside>
        </div>
    </section>
@endsection
