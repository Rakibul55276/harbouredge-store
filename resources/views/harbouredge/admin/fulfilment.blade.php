@php
    $timeline = app(\App\Orders\OrderTimeline::class)->for($order);
    $status = $timeline['status'];
    $shipment = collect($timeline['shipments'] ?? [])->last();
    $address = $order->shipping_address ?? $order->billing_address;
    $digits = preg_replace('/\D/', '', (string) ($address?->phone ?? ''));
    $digits = str_starts_with($digits, '00') ? substr($digits, 2) : $digits;
    $digits = str_starts_with($digits, '05') ? '966'.substr($digits, 1) : $digits;
    $digits = (strlen($digits) === 9 && str_starts_with($digits, '5')) ? '966'.$digits : $digits;
    $replace = [
        'name'     => trim((string) $order->customer_first_name),
        'order'    => $order->increment_id,
        'total'    => core()->formatBasePrice($order->base_grand_total),
        'carrier'  => $shipment['carrier'] ?? '',
        'tracking' => $shipment['track_number'] ?? '-',
    ];
    $message = fn (string $locale) => preg_replace('/\s+([.,،])/u', '$1', trans('admin::app.harbouredge.fulfilment.wa.'.$status, $replace, $locale));
    $steps = ['received', 'confirmed', 'shipped', 'delivered'];
    $rank = array_search($status === 'awaiting_payment' ? 'received' : $status, $steps);
    $colors = [
        'delivered' => ['#DCFCE7', '#15803D'],
        'shipped'   => ['#DBEAFE', '#1D4ED8'],
        'confirmed' => ['#E0E7FF', '#4338CA'],
        'canceled'  => ['#FEE2E2', '#B91C1C'],
        'refunded'  => ['#FEE2E2', '#B91C1C'],
    ][$status] ?? ['#FEF3C7', '#B45309'];
@endphp

<div class="box-shadow rounded bg-white p-4 dark:bg-gray-900" style="border-inline-start: 4px solid #FFC72C;">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-base font-semibold text-gray-800 dark:text-white">
            @lang('admin::app.harbouredge.fulfilment.title')
        </p>

        <span style="background: {{ $colors[0] }}; color: {{ $colors[1] }}; padding: 3px 12px; border-radius: 9999px; font-weight: 700; font-size: 13px;">
            {{ $timeline['status_label'] }}
        </span>
    </div>

    @if ($rank !== false)
        <div class="mt-4 flex items-center gap-2">
            @foreach ($steps as $index => $step)
                <div class="flex flex-1 flex-col items-center gap-1 text-center">
                    <span style="width: 28px; height: 28px; border-radius: 9999px; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 13px; background: {{ $index <= $rank ? '#14161F' : '#E8ECF2' }}; color: {{ $index <= $rank ? '#FFC72C' : '#64748B' }};">
                        {{ $index + 1 }}
                    </span>

                    <span class="text-xs font-semibold {{ $index <= $rank ? 'text-gray-800 dark:text-white' : 'text-gray-400' }}">
                        @lang('admin::app.harbouredge.fulfilment.step.'.$step)
                    </span>
                </div>
            @endforeach
        </div>
    @endif

    <p class="mt-4 rounded bg-gray-50 p-3 text-sm text-gray-700 dark:bg-gray-800 dark:text-gray-300">
        <span class="font-semibold">@lang('admin::app.harbouredge.fulfilment.next'):</span>
        @lang('admin::app.harbouredge.fulfilment.hint.'.$status)
    </p>

    <div class="mt-4 flex flex-wrap items-center gap-2.5">
        @if ($status === 'shipped' && bouncer()->hasPermission('sales.shipments.create'))
            <form
                method="POST"
                action="{{ route('admin.harbouredge.orders.delivered', $order->id) }}"
                class="flex flex-wrap items-center gap-2"
            >
                @csrf

                <input
                    type="text"
                    name="note"
                    maxlength="200"
                    class="rounded-md border px-3 py-2 text-sm dark:border-gray-800 dark:bg-gray-900"
                    placeholder="@lang('admin::app.harbouredge.fulfilment.note')"
                >

                <button
                    type="submit"
                    class="primary-button"
                >
                    @lang('admin::app.harbouredge.fulfilment.mark-delivered')
                </button>
            </form>
        @endif

        @if ($digits && ! in_array($status, ['canceled', 'refunded']))
            @foreach (['en' => 'English', 'ar' => 'العربية'] as $locale => $language)
                <a
                    href="https://wa.me/{{ $digits }}?text={{ rawurlencode($message($locale)) }}"
                    target="_blank"
                    rel="noopener"
                    class="secondary-button"
                    style="display: inline-flex; gap: 6px; align-items: center;"
                >
                    @lang('admin::app.harbouredge.fulfilment.whatsapp', ['language' => $language])
                </a>
            @endforeach
        @endif
    </div>
</div>
