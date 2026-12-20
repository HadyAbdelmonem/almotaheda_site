<a href="{{ route('compare') }}" wire:navigate class="ds-ico" aria-label="{{ __('store.compare') }}">
    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M9 4v16M15 4v16M4 9h4M16 9h4M4 15h4M16 15h4"/>
    </svg>
    @if($count > 0)
        <b class="ds-count" aria-live="polite">{{ $count }}</b>
    @endif
</a>
