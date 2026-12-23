@extends('layouts.app')

@section('content')
    <x-doc-shell title="الطلبات والدفع" lede="كل اللي محتاج تعرفه عن الطلب والدفع واستلام الطلب."
                 :breadcrumbs="[['label' => 'الطلبات والدفع', 'url' => null]]">

        <div class="mt-6 space-y-4">
            <div class="ds-panel">
                <h2 class="ds-panel__title">طرق الدفع</h2>
                <ul class="mt-3 space-y-3 text-body">
                    @if(setting('payment_cod_enabled', true))
                        <li><span class="font-bold text-ink">الدفع عند الاستلام:</span> بتدفع للمندوب لما الطلب يوصلك.</li>
                    @endif
                    @if(setting('payment_bank_enabled', true))
                        <li><span class="font-bold text-ink">تحويل فوري يدوي (إنستاباي / فودافون كاش):</span> بيانات التحويل بتتبعتلك على واتساب بعد تأكيد الطلب.</li>
                    @endif
                </ul>
                <p class="mt-3 text-sm text-muted">مش بنطلب أي بيانات بطاقة بنكية على الموقع.</p>
            </div>

            <div class="ds-panel">
                <h2 class="ds-panel__title">الاستلام من الفرع</h2>
                <p class="mt-2 text-body">تقدر تستلم طلبك من الفرع: {{ \App\Support\StoreContact::address() }}. كلمنا على واتساب قبل ما تيجي عشان نجهّز الطلب.</p>
                <x-whatsapp-button :message="__('store.whatsapp_general_message')" class="mt-4" />
            </div>

            <div class="ds-panel">
                <h2 class="ds-panel__title">الاستبدال والاسترجاع</h2>
                <p class="mt-2 text-body">تقدر ترجع أو تستبدل المنتج خلال 7 أيام من الاستلام بشرط إن المنتج بحالته الأصلية وبتغليفه. التفاصيل والحالات المستثناة في <a href="{{ url('/pages/return-policy') }}" class="font-semibold text-link underline">سياسة الاسترجاع</a>.</p>
            </div>
        </div>

        <div class="ds-doc__cta">
            <p class="ds-doc__cta-t">عندك سؤال عن طلبك؟</p>
            <p>تابع طلبك برقم الطلب ورقم الموبايل، أو كلمنا على واتساب.</p>
            <div class="ds-doc__cta-row">
                <a href="{{ url('/track-order') }}" class="ds-btn ds-btn--gold">تتبع طلبك</a>
                <a href="{{ url('/contact') }}" class="ds-btn ds-btn--line">{{ __('store.contact_us') }}</a>
            </div>
        </div>
    </x-doc-shell>
@endsection
