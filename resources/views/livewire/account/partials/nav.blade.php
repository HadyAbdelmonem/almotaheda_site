@php
    $navItems = [
        ['route' => 'account.orders', 'label' => __('store.my_orders'), 'active' => request()->routeIs('account.orders*')],
        ['route' => 'account.addresses', 'label' => __('store.my_addresses'), 'active' => request()->routeIs('account.addresses')],
        ['route' => 'account.wishlist', 'label' => __('store.my_wishlist'), 'active' => request()->routeIs('account.wishlist')],
        ['route' => 'compare', 'label' => __('store.compare'), 'active' => request()->routeIs('compare')],
        ['route' => 'account.profile', 'label' => __('store.my_profile'), 'active' => request()->routeIs('account.profile')],
    ];
@endphp
<nav class="flex flex-wrap items-center gap-2" aria-label="{{ __('store.account') }}">
    @foreach($navItems as $item)
        <a href="{{ route($item['route']) }}" wire:navigate
           @if($item['active']) aria-current="page" @endif
           class="ds-pill {{ $item['active'] ? '!border-[#c49a45] !text-[#c49a45]' : 'bg-white' }}">{{ $item['label'] }}</a>
    @endforeach
    <form method="POST" action="{{ route('logout') }}" class="ms-2 shrink-0">
        @csrf
        <button type="submit" class="inline-flex min-h-11 items-center px-2 text-[13px] font-semibold text-muted transition-colors hover:text-[#c49a45]">{{ __('store.logout') }}</button>
    </form>
</nav>
