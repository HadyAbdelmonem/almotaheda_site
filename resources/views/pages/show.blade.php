@extends('layouts.app')

@section('content')
    <x-doc-shell :title="$page->title" :breadcrumbs="[['label' => $page->title, 'url' => null]]">
        <p class="ds-doc__note" style="margin-top:-10px">
            آخر تحديث:
            <span class="num" dir="ltr">{{ ($page->updated_at ?? $page->created_at)?->format('Y-m-d') }}</span>
        </p>

        {{-- Admin-authored rich text, sanitized through the allow-list (spec §9). --}}
        <article class="page-prose prose-store mt-6 ds-panel leading-[1.9] text-body md:p-7">
            {!! \App\Support\HtmlSanitizer::clean(\App\Support\PageContent::bankLine(\App\Support\StoreContact::tokens($page->content))) !!}
        </article>

        <div class="ds-doc__cta">
            <p class="ds-doc__cta-t">محتاج مساعدة؟</p>
            <p>كلمنا على واتساب أو ابعتلنا من صفحة تواصل معنا.</p>
            <div class="ds-doc__cta-row">
                <x-whatsapp-button :message="__('store.whatsapp_general_message')" />
                <a href="{{ url('/contact') }}" class="ds-btn ds-btn--line">{{ __('store.contact_us') }}</a>
            </div>
        </div>
    </x-doc-shell>
@endsection
