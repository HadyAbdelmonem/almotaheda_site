@extends('layouts.app')

@section('content')
    <section class="mx-auto max-w-5xl px-4 py-8 md:px-6 md:py-10">
        <x-breadcrumbs :items="[['label' => __('store.contact_us'), 'url' => null]]" />
        <h1 class="mt-4 text-3xl font-extrabold text-ink">{{ __('store.contact_us') }}</h1>
        <p class="mt-2 max-w-2xl text-muted">{{ __('store.contact_hint') }}</p>

        <div class="mt-6 grid gap-5 lg:grid-cols-[1fr_320px]">
            <div class="rounded-sm border border-wire bg-white p-5 md:p-6">
                <livewire:contact-form />
            </div>

            <aside class="h-fit rounded-sm bg-ink p-5 text-white">
                <h2 class="text-lg font-extrabold text-primary">{{ __('store.contact_details') }}</h2>
                @php
                    $contactPhones = \App\Support\StoreContact::phones();
                    $contactPhones = is_array($contactPhones) ? array_values(array_filter(array_map(fn ($p) => trim((string) $p), $contactPhones))) : [];
                    if ($contactPhones === [] && filled(setting('whatsapp_number'))) {
                        $contactPhones = [trim((string) setting('whatsapp_number'))];
                    }
                    $contactAddress = trim((string) setting('address', ''));
                    $contactEmail = trim((string) setting('email', ''));
                @endphp
                @if($contactPhones !== [])
                    <ul class="mt-3 space-y-1">
                        @foreach($contactPhones as $contactPhone)
                            <li>
                                <a href="tel:{{ \App\Support\StoreContact::tel($contactPhone) }}" class="flex min-h-11 items-center gap-2 font-bold text-white hover:text-primary">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></svg>
                                    <span dir="ltr" class="num">{{ $contactPhone }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if($contactAddress !== '')
                    <p class="mt-2 flex items-start gap-2 text-sm font-semibold text-white/80">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="mt-1 shrink-0" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span>{{ $contactAddress }}</span>
                    </p>
                @endif
                @if($contactEmail !== '')
                    <a href="mailto:{{ $contactEmail }}" dir="ltr" class="mt-1 block text-sm text-white/80 hover:text-primary">{{ $contactEmail }}</a>
                @endif
                <x-whatsapp-button :message="__('store.whatsapp_general_message')" :label="__('store.contact_whatsapp')" class="mt-5 w-full" />
            </aside>
        </div>
    </section>
@endsection
