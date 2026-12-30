@php
    $deliveryLocation = app(\App\Location\DeliveryLocations::class)->forOrder($order);
@endphp

@if ($deliveryLocation)
    <div class="box-shadow mb-4 flex items-center justify-between gap-4 rounded bg-white p-4 max-sm:flex-wrap dark:bg-gray-900">
        <div>
            <p class="text-base font-semibold text-gray-800 dark:text-white">
                @lang('admin::app.harbouredge.delivery-location.title')
            </p>

            @if ($deliveryLocation['lat'] !== null)
                <p
                    class="mt-1 text-sm text-gray-600 dark:text-gray-300"
                    v-pre
                >
                    {{ $deliveryLocation['lat'] }}, {{ $deliveryLocation['lng'] }}
                    @if ($deliveryLocation['detail'])
                        · {{ $deliveryLocation['detail'] }}
                    @endif
                </p>
            @endif

            @if ($deliveryLocation['national'])
                <p
                    class="mt-1 text-sm text-gray-600 dark:text-gray-300"
                    v-pre
                >
                    @lang('admin::app.harbouredge.delivery-location.national'): {{ $deliveryLocation['national'] }}
                </p>
            @endif
        </div>

        @if ($deliveryLocation['maps_url'])
        <a
            href="{{ $deliveryLocation['maps_url'] }}"
            target="_blank"
            rel="noopener"
            class="primary-button whitespace-nowrap"
        >
            @lang('admin::app.harbouredge.delivery-location.open')
        </a>
        @endif
    </div>
@endif
