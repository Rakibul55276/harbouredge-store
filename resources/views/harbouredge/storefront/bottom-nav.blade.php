@php
    $items = [
        ['route' => 'shop.home.index', 'label' => 'home', 'icon' => 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1v-9.5Z'],
        ['route' => 'shop.search.index', 'label' => 'categories', 'icon' => 'M4 4h7v7H4V4Zm9 0h7v7h-7V4ZM4 13h7v7H4v-7Zm9 0h7v7h-7v-7Z'],
        ['route' => 'shop.checkout.cart.index', 'label' => 'cart', 'icon' => 'M6 7h12l-1 13H7L6 7Zm3 0V6a3 3 0 0 1 6 0v1'],
        ['route' => 'shop.customers.account.index', 'label' => 'account', 'icon' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-8 9a8 8 0 0 1 16 0'],
    ];
@endphp

<nav
    id="he-bottom-nav"
    class="md:hidden"
    aria-label="@lang('shop::app.harbouredge.storefront.nav.label')"
    style="position: fixed; inset-inline: 0; bottom: 0; z-index: 30; display: flex; justify-content: space-around; background: #fff; border-top: 1px solid #E8ECF2; box-shadow: 0 -6px 20px rgba(20, 22, 31, .06); padding: 6px 4px calc(6px + env(safe-area-inset-bottom));"
>
    @foreach ($items as $item)
        @php($active = request()->routeIs($item['route']))

        <a
            href="{{ route($item['route']) }}"
            style="flex: 1; display: flex; flex-direction: column; align-items: center; gap: 2px; padding: 4px 0; text-decoration: none; color: {{ $active ? '#14161F' : '#64748B' }}; font-size: 11.5px; font-weight: {{ $active ? 800 : 600 }};"
            @if ($active) aria-current="page" @endif
        >
            <span style="display: flex; align-items: center; justify-content: center; width: 52px; height: 30px; border-radius: 9999px; background: {{ $active ? '#FFF7DB' : 'transparent' }};">
                <svg
                    width="22"
                    height="22"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.9"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="{{ $item['icon'] }}" />
                </svg>
            </span>

            @lang('shop::app.harbouredge.storefront.nav.'.$item['label'])
        </a>
    @endforeach
</nav>
