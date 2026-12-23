@extends('layouts.app')

@section('content')
    <x-doc-shell :narrow="false" :title="__('store.wholesale_title')" :lede="__('store.wholesale_hint')"
                 :breadcrumbs="[['label' => __('store.wholesale_title'), 'url' => null]]">
        <div class="mt-6 grid gap-5 lg:grid-cols-[1fr_320px]">
            <div class="ds-panel">
                <livewire:wholesale-form />
            </div>
            <aside class="h-fit ds-doc__cta ds-doc__cta--side">
                <h2>ليه تطلب جملة مننا؟</h2>
                <ul class="mt-3 space-y-3 text-sm font-semibold text-white/85">
                    <li class="flex gap-2"><span class="text-primary">•</span> أسعار خاصة للكميات والمشاريع</li>
                    <li class="flex gap-2"><span class="text-primary">•</span> ماركات معروفة وتوريد منتظم</li>
                    <li class="flex gap-2"><span class="text-primary">•</span> فاتورة رسمية مع كل طلب</li>
                    <li class="flex gap-2"><span class="text-primary">•</span> متابعة على واتساب من أول الطلب لحد التسليم</li>
                </ul>
                <a href="{{ \App\Support\StoreContact::whatsappUrl() }}" class="ds-btn ds-btn--gold mt-5 w-full">كلمنا على واتساب</a>
            </aside>
        </div>
    </x-doc-shell>
@endsection
