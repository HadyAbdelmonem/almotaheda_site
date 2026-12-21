@extends('layouts.app')

@section('content')
    <section class="ds ds-page ds-page--narrow">
        <x-breadcrumbs :items="[['label' => $page->title, 'url' => null]]" />
        <h1 class="mt-4 text-[26px] font-extrabold leading-tight text-ink md:text-[34px]">{{ $page->title }}</h1>
        <p class="mt-1 text-sm text-muted">
            آخر تحديث:
            <span class="num" dir="ltr">{{ ($page->updated_at ?? $page->created_at)?->format('Y-m-d') }}</span>
        </p>

        {{-- Admin-authored rich text, sanitized through the allow-list (spec §9). --}}
        <article class="page-prose prose-store mt-6 ds-panel leading-[1.9] text-body md:p-7">
            {!! \App\Support\HtmlSanitizer::clean(\App\Support\PageContent::bankLine(\App\Support\StoreContact::tokens($page->content))) !!}
        </article>

        <div class="mt-5 rounded-[16px] bg-ink p-5 text-white">
            <p class="font-extrabold text-primary">محتاج مساعدة؟</p>
            <p class="mt-1 text-sm text-white/80">كلمنا على واتساب أو ابعتلنا من صفحة تواصل معنا.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <x-whatsapp-button :message="__('store.whatsapp_general_message')" />
                <a href="{{ url('/contact') }}" class="inline-flex min-h-[54px] items-center rounded-[2px] border border-white/40 px-6 text-sm font-bold text-white hover:border-primary hover:text-primary">{{ __('store.contact_us') }}</a>
            </div>
        </div>
    </section>

    {{-- Policy pages are read, not scanned: a gold rule marks each section and
         the lists get room to breathe. Kept inline so no asset rebuild is needed. --}}
    <style>
        .page-prose > * + * { margin-top: .9rem; }
        .page-prose h2 { display: flex; align-items: center; gap: .6rem; }
        .page-prose h2::before { content: ""; display: inline-block; width: 4px; height: 1.05em; border-radius: 2px; background: var(--color-primary); }
        .page-prose li + li { margin-top: .4rem; }
        .page-prose ul, .page-prose ol { padding-inline-start: 1.35rem; }
    </style>
@endsection
