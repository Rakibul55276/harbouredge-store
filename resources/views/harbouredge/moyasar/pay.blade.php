<x-shop::layouts
    :has-header="true"
    :has-feature="false"
    :has-footer="true"
>
    <x-slot:title>
        @lang('shop::app.harbouredge.moyasar.page-title')
    </x-slot>

    @push('styles')
        <link rel="stylesheet" href="https://cdn.moyasar.com/mpf/1.15.0/moyasar.css">

        <style>
            .he-pay-grid { display: grid; gap: 2rem; grid-template-columns: minmax(0, 1fr) 340px; max-width: 960px; margin: 0 auto; }
            @media (max-width: 767px) { .he-pay-grid { grid-template-columns: minmax(0, 1fr); } }
        </style>
    @endpush

    <div class="container mt-8 px-[60px] max-lg:px-8 max-md:px-4">
        <div class="he-pay-grid">
            <div>
                <h1 class="text-2xl font-medium max-md:text-xl">
                    @lang('shop::app.harbouredge.moyasar.heading')
                </h1>

                <p class="mt-2 text-zinc-500">
                    @lang('shop::app.harbouredge.moyasar.subheading')
                </p>

                @if (session('error'))
                    <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        {{ session('error') }}
                    </div>
                @endif

                <div class="mysr-form mt-6"></div>

                <div class="mt-6 flex items-center gap-2 text-xs text-zinc-500">
                    <span class="icon-lock text-base"></span>

                    @lang('shop::app.harbouredge.moyasar.secure')
                </div>
            </div>

            <div class="h-fit rounded-xl border border-zinc-200 p-6">
                <h2 class="text-lg font-medium">
                    @lang('shop::app.harbouredge.moyasar.summary')
                </h2>

                <div class="mt-4 grid gap-2 text-sm">
                    <div class="flex justify-between">
                        <span>@lang('shop::app.harbouredge.moyasar.items', ['count' => (int) $cart->items_qty])</span>

                        <span>{{ core()->formatPrice($cart->sub_total_incl_tax ?? $cart->sub_total) }}</span>
                    </div>

                    @if ($cart->selected_shipping_rate)
                        <div class="flex justify-between">
                            <span>@lang('shop::app.harbouredge.moyasar.shipping')</span>

                            <span>{{ core()->formatPrice($cart->selected_shipping_rate->price_incl_tax ?? $cart->selected_shipping_rate->price) }}</span>
                        </div>
                    @endif

                    @if ($cart->discount_amount > 0)
                        <div class="flex justify-between text-green-700">
                            <span>@lang('shop::app.harbouredge.moyasar.discount')</span>

                            <span>-{{ core()->formatPrice($cart->discount_amount) }}</span>
                        </div>
                    @endif

                    <div class="flex justify-between text-zinc-500">
                        <span>@lang('shop::app.harbouredge.moyasar.vat')</span>

                        <span>{{ core()->formatPrice($cart->tax_total) }}</span>
                    </div>

                    <div class="mt-2 flex justify-between border-t border-zinc-200 pt-3 text-base font-semibold">
                        <span>@lang('shop::app.harbouredge.moyasar.total')</span>

                        <span>{{ core()->formatPrice($cart->grand_total) }}</span>
                    </div>
                </div>

                @include('harbouredge.payment-icons', ['class' => 'mt-5'])

                <a
                    href="{{ route('shop.checkout.onepage.index') }}"
                    class="mt-5 block text-center text-sm text-zinc-500 underline"
                >
                    @lang('shop::app.harbouredge.moyasar.back')
                </a>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="https://cdn.moyasar.com/mpf/1.15.0/moyasar.js"></script>

        <script>
            window.addEventListener('load', () => {
                Moyasar.init({
                    element: '.mysr-form',
                    language: @json(app()->getLocale() === 'ar' ? 'ar' : 'en'),
                    amount: @json($amount),
                    currency: @json($currency),
                    description: @json($storeName.' - cart #'.$cart->id),
                    publishable_api_key: @json($publishableKey),
                    callback_url: @json(route('moyasar.callback')),
                    methods: @json($methods),
                    supported_networks: ['mada', 'visa', 'mastercard'],
                    metadata: { cart_id: @json((string) $cart->id) },
                    fixed_width: false,
                    apple_pay: {
                        country: 'SA',
                        label: @json($storeName),
                        validate_merchant_url: 'https://api.moyasar.com/v1/applepay/initiate',
                    },
                });
            });
        </script>
    @endpush
</x-shop::layouts>
