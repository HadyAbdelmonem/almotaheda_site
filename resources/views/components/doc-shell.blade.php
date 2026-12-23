@props(['title', 'eyebrow' => null, 'lede' => null, 'narrow' => true, 'breadcrumbs' => null])
{{-- Content-page shell for the info, legal, contact and wholesale pages
     (roadmap phase 10). One place for their typography, surfaces, fields and
     night-mode colours, so those pages read like the rest of the new design
     instead of the older body styling. The styles ship inside this component
     on purpose: no asset rebuild, so no other page's stylesheet changes. --}}
<section {{ $attributes->merge(['class' => 'ds ds-page ds-doc' . ($narrow ? ' ds-page--narrow' : '')]) }}>
    @if($breadcrumbs)
        <x-breadcrumbs :items="$breadcrumbs" />
    @endif
    <header class="ds-doc__head">
        @if($eyebrow)
            <p class="ds-lbl ds-doc__eyebrow">{{ $eyebrow }}</p>
        @endif
        <h1>{{ $title }}</h1>
        @if($lede)
            <p class="ds-doc__lede">{{ $lede }}</p>
        @endif
        <span class="ds-doc__rule" aria-hidden="true"></span>
    </header>
    {{ $slot }}
</section>

@once
    <style>
        /* ── Content pages (phase 10) ─────────────────────────────────────────
           Same tokens, same 8px surface as the new cards, hairline rules with
           a gold tick, and form fields that match the design's action button
           (2px corner). Scoped under .ds-doc so nothing outside these pages
           is affected. */
        .ds-doc__head { margin-top: 18px; }
        .ds-doc__eyebrow { margin: 0 0 10px; font-size: 11.5px; font-weight: 700; letter-spacing: 2.88px; color: #c49a45; }
        .ds-doc__head h1 { margin: 0; font-size: clamp(26px, 6.2vw, 38px); line-height: 1.22;
            font-weight: 800; letter-spacing: -.5px; color: #0e2340; }
        .ds-doc__lede { margin: 10px 0 0; max-width: 62ch; font-size: 15px; line-height: 1.95; color: #6b7280; }
        .ds-doc__rule { position: relative; display: block; height: 1px; margin: 18px 0 22px; background: #e5e6e2; }
        .ds-doc__rule::before { content: ""; position: absolute; inset-inline-start: 0; top: 0;
            width: 64px; height: 1px; background: #c49a45; }

        /* Surfaces: the new card corner, not the old 16px one. */
        .ds-doc .ds-panel { border-radius: 8px; background: #fff; border: 1px solid #e5e6e2; }
        .ds-doc .ds-panel__title { font-size: 16.5px; letter-spacing: -.1px; }

        /* Navy plate used for the closing help block and the side column. */
        .ds-doc__cta { margin-top: 20px; padding: 22px; border-radius: 8px; background: #0e2340; color: #fff; }
        .ds-doc__cta--side { margin-top: 0; }
        .ds-doc__cta h2 { margin: 0; font-size: 15px; font-weight: 800; color: #e2b95f; letter-spacing: -.1px; }
        .ds-doc__cta p { margin: 6px 0 0; font-size: 13.5px; line-height: 1.85; color: rgba(255,255,255,.82); }
        .ds-doc__cta p.ds-doc__cta-t { margin: 0; font-size: 15px; font-weight: 800; color: #e2b95f; }
        .ds-doc__cta .ds-btn { margin-top: 14px; }
        .ds-doc__cta .ds-btn--line { display: inline-flex; align-items: center; justify-content: center;
            height: 54px; padding-inline: 26px; border-radius: 2px; border: 1px solid rgba(255,255,255,.38);
            background: transparent; color: #fff; font-size: 14px; font-weight: 700; }
        .ds-doc__cta .ds-btn--line:hover { border-color: #c49a45; color: #e2b95f; }
        .ds-doc__cta .ds-doc__cta-row { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 14px; }
        .ds-doc__cta .ds-doc__cta-row .ds-btn { margin-top: 0; }

        /* Fields: 52px tall, 2px corner, gold focus. */
        .ds-doc .ds-label { display: block; margin: 0 0 6px; font-size: 12.5px; font-weight: 700;
            letter-spacing: .2px; color: #0e2340; }
        .ds-doc .ds-input { display: block; width: 100%; min-height: 52px; padding: 13px 14px;
            border: 1px solid #d8dbe0; border-radius: 2px; background: #fff; color: #0e2340;
            font: inherit; font-size: 15px; line-height: 1.5;
            transition: border-color .16s ease, box-shadow .16s ease; }
        .ds-doc .ds-input:focus { outline: none; border-color: #c49a45; box-shadow: 0 0 0 3px rgba(196,154,69,.16); }
        .ds-doc textarea.ds-input { min-height: 132px; line-height: 1.8; }
        .ds-doc .ds-error { margin: 6px 0 0; font-size: 12.5px; font-weight: 600; color: #b42318; }

        /* Long-form policy text. */
        .ds-doc .page-prose { font-size: 15.5px; line-height: 2; color: #334155; }
        .ds-doc .page-prose h2 { margin-top: 26px; font-size: 19px; font-weight: 800; color: #0e2340; }
        .ds-doc .page-prose h3 { margin-top: 20px; font-size: 16px; font-weight: 700; color: #0e2340; }
        .ds-doc .page-prose p + p { margin-top: 12px; }
        .ds-doc .page-prose ul, .ds-doc .page-prose ol { margin-top: 10px; padding-inline-start: 22px; }
        .ds-doc .page-prose li + li { margin-top: 6px; }
        .ds-doc .page-prose a { color: #0e2340; text-decoration: underline;
            text-decoration-color: #c49a45; text-underline-offset: 3px; }

        /* Attribution rows (photo credits). */
        .ds-doc__rows { margin-top: 18px; border-top: 1px solid #e5e6e2; }
        .ds-doc__row { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between;
            gap: 6px 16px; padding: 15px 0; border-bottom: 1px solid #e5e6e2; }
        .ds-doc__row b { font-size: 15px; color: #0e2340; }
        .ds-doc__row span { font-size: 13.5px; color: #6b7280; }
        .ds-doc__row a { font-size: 13.5px; font-weight: 700; color: #c49a45; }
        .ds-doc__note { margin-top: 20px; font-size: 13.5px; line-height: 1.9; color: #6b7280; }

        /* Night mode. */
        html[data-dark] .ds-doc__head h1 { color: #e8eef7; }
        html[data-dark] .ds-doc__lede { color: #93a4bb; }
        html[data-dark] .ds-doc__rule { background: #25384d; }
        html[data-dark] .ds-doc .ds-panel { background: #111d2b; border-color: #25384d; }
        html[data-dark] .ds-doc .ds-label { color: #c7d3e1; }
        html[data-dark] .ds-doc .ds-input { background: #0b1420; border-color: #25384d; color: #e8eef7; }
        html[data-dark] .ds-doc__cta { background: #0b1420; border: 1px solid #25384d; }
        html[data-dark] .ds-doc .page-prose { color: #c7d3e1; }
        html[data-dark] .ds-doc .page-prose h2, html[data-dark] .ds-doc .page-prose h3 { color: #e8eef7; }
        html[data-dark] .ds-doc .page-prose a { color: #e8eef7; }
        html[data-dark] .ds-doc__rows { border-color: #25384d; }
        html[data-dark] .ds-doc__row { border-color: #25384d; }
        html[data-dark] .ds-doc__row b { color: #e8eef7; }
        html[data-dark] .ds-doc__row span, html[data-dark] .ds-doc__note { color: #93a4bb; }
    </style>
@endonce
