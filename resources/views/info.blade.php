@extends('layouts.app')

@section('content')
    <section class="mx-auto max-w-3xl px-4 py-8 md:px-6 md:py-10">
        <x-breadcrumbs :items="[['label' => 'الطلبات والدفع', 'url' => null]]" />
        <h1 class="mt-4 text-3xl font-extrabold text-ink">الطلبات والدفع</h1>
        <p class="mt-2 max-w-2xl text-muted">كل اللي محتاج تعرفه عن الطلب والدفع واستلام الطلب.</p>

        <div class="mt-6 space-y-4">
            <div class="rounded-sm border border-wire bg-white p-5 md:p-6">
                <h2 class="text-xl font-extrabold text-ink">طرق الدفع</h2>
                <ul class="mt-3 space-y-3 text-body">
                    @if(setting('payment_cod_enabled', true))
                        <li><span class="font-bold text-ink">الدفع عند الاستلام:</span> بتدفع للمندوب لما الطلب يوصلك.</li>
                    @endif
                    @if(setting('payment_bank_enabled', true))
                        <li><span class="font-bold text-ink">تحويل بنكي:</span> بيانات التحويل بتتبعتلك على واتساب بعد تأكيد الطلب.</li>
                    @endif
                </ul>
                <p class="mt-3 text-sm text-muted">مش بنطلب أي بيانات بطاقة بنكية على الموقع.</p>
            </div>

            <div class="rounded-sm border border-wire bg-white p-5 md:p-6">
                <h2 class="text-xl font-extrabold text-ink">الاستلام من الفرع</h2>
                <p class="mt-2 text-body">تقدر تستلم طلبك من الفرع في التجمع الخامس، القاهرة. كلمنا على واتساب قبل ما تيجي عشان نجهّز الطلب.</p>
                <x-whatsapp-button :message="__('store.whatsapp_general_message')" class="mt-4" />
            </div>

            <div class="rounded-sm border border-wire bg-white p-5 md:p-6">
                <h2 class="text-xl font-extrabold text-ink">الاستبدال والاسترجاع</h2>
                <p class="mt-2 text-body">تقدر ترجع أو تستبدل المنتج خلال 7 أيام من الاستلام بشرط إن المنتج بحالته الأصلية وبتغليفه. التفاصيل والحالات المستثناة في <a href="{{ url('/pages/return-policy') }}" class="font-semibold text-link underline">سياسة الاسترجاع</a>.</p>
            </div>
        </div>

        <div class="mt-5 rounded-xl bg-ink p-5 text-white shadow-sm">
            <p class="font-extrabold text-primary">عندك سؤال عن طلبك؟</p>
            <p class="mt-1 text-sm text-white/80">تابع طلبك برقم الطلب ورقم الموبايل، أو كلمنا على واتساب.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <a href="{{ url('/track-order') }}" class="inline-flex min-h-11 items-center rounded-lg bg-primary px-4 font-extrabold text-ink">تتبع طلبك</a>
                <a href="{{ url('/contact') }}" class="inline-flex min-h-11 items-center rounded-lg border border-white/25 px-4 font-semibold hover:border-primary hover:text-primary">{{ __('store.contact_us') }}</a>
            </div>
        </div>
    </section>
@endsection
