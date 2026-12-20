@extends('layouts.app')

{{-- Photo credits. Three stand-in product photos are CC BY-SA, which obliges
     attribution while they are live. The page disappears from the footer the
     moment Hady's own photographs replace them. --}}
@section('content')
<div class="ds mx-auto max-w-3xl px-4 pb-16 pt-7 md:px-6">
    <x-breadcrumbs :items="[['label' => 'مصادر الصور']]" />
    <p class="ds-lbl mt-4">حقوق الصور</p>
    <h1 class="mt-2 text-[32px] font-extrabold leading-[1.2] text-ink">مصادر الصور</h1>
    <div class="mt-4 border-b border-[#e5e6e2]"></div>

    <p class="mt-5 text-[15px] leading-7 text-[#6b7280]">
        بعض صور المنتجات على الموقع صور مؤقتة من ويكيميديا كومنز، وتُستخدم بموجب رخصة المشاع الإبداعي مع ذكر
        المصدر كما هو مطلوب. تُستبدل بصور المنتجات الحقيقية عند توفّرها.
    </p>

    <div class="mt-6 border-t border-[#e5e6e2]">
        @foreach([
            ['الاستابليزر', 'Merlinmula', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Stablizer_mu.jpg'],
            ['الدوايات', 'University of Dundee Museum Services', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Socket_for_Light_Bulb.jpg'],
            ['صاعق الناموس', 'Mk2010', 'CC BY-SA 3.0', 'https://commons.wikimedia.org/wiki/File:Bug_zapper.jpg'],
        ] as [$subject, $author, $licence, $url])
            <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 border-b border-[#e5e6e2] py-4">
                <span class="text-[15px] font-bold text-ink">{{ $subject }}</span>
                <span class="text-sm text-[#6b7280]">{{ $author }} — {{ $licence }}</span>
                <a href="{{ $url }}" target="_blank" rel="noopener" dir="ltr"
                   class="text-sm font-semibold text-[#c49a45] hover:underline">Wikimedia Commons</a>
            </div>
        @endforeach
    </div>

    <p class="mt-6 text-sm leading-6 text-[#6b7280]">
        بقية الصور من بيكسلز (Pexels) بلا شرط ذكر مصدر. شعارات الماركات مملوكة لأصحابها وتُستخدم للتعريف بها فقط.
    </p>
</div>
@endsection
