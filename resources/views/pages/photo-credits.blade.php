@extends('layouts.app')

{{-- Photo credits. Three stand-in product photos are CC BY-SA, which obliges
     attribution while they are live. The page disappears from the footer the
     moment Hady's own photographs replace them. --}}
@section('content')
<x-doc-shell eyebrow="حقوق الصور" title="مصادر الصور"
             :breadcrumbs="[['label' => 'مصادر الصور']]">
    <p class="ds-doc__lede" style="margin-top:0">
        بعض صور المنتجات على الموقع صور مؤقتة من ويكيميديا كومنز، وتُستخدم بموجب رخصة المشاع الإبداعي مع ذكر
        المصدر كما هو مطلوب. تُستبدل بصور المنتجات الحقيقية عند توفّرها.
    </p>

    <div class="ds-doc__rows">
        @foreach([
            ['الاستابليزر', 'Merlinmula', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Stablizer_mu.jpg'],
            ['الدوايات', 'University of Dundee Museum Services', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Socket_for_Light_Bulb.jpg'],
            ['صاعق الناموس', 'Mk2010', 'CC BY-SA 3.0', 'https://commons.wikimedia.org/wiki/File:Bug_zapper.jpg'],
        ] as [$subject, $author, $licence, $url])
            <div class="ds-doc__row">
                <b>{{ $subject }}</b>
                <span>{{ $author }} — {{ $licence }}</span>
                <a href="{{ $url }}" target="_blank" rel="noopener" dir="ltr">Wikimedia Commons</a>
            </div>
        @endforeach
    </div>

    <p class="ds-doc__note">
        بقية الصور من بيكسلز (Pexels) بلا شرط ذكر مصدر. شعارات الماركات مملوكة لأصحابها وتُستخدم للتعريف بها فقط.
    </p>
</x-doc-shell>
@endsection
