@php
    $tracking = app(\App\Orders\OrderTimeline::class)->for($order);

    $badge = match ($tracking['status']) {
        'delivered' => ['#DCFCE7', '#15803D'],
        'shipped' => ['#DBEAFE', '#1D4ED8'],
        'confirmed' => ['#E0E7FF', '#4338CA'],
        'canceled', 'refunded' => ['#FEE2E2', '#B91C1C'],
        default => ['#FEF3C7', '#B45309'],
    };
@endphp

<div class="mt-6 rounded-xl border border-zinc-200 p-5 max-md:p-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-lg font-semibold">@lang('shop::app.harbouredge.tracking.title')</p>

        <span
            class="rounded-full px-3 py-1 text-sm font-semibold"
            style="background: {{ $badge[0] }}; color: {{ $badge[1] }};"
        >
            {{ $tracking['status_label'] }}
        </span>
    </div>

    <ol class="mt-5 grid gap-4 md:grid-cols-4">
        @foreach ($tracking['steps'] as $step)
            <li class="flex items-start gap-3 md:flex-col md:items-center md:text-center">
                <span
                    class="flex shrink-0 items-center justify-center rounded-full text-sm font-bold"
                    style="width: 32px; height: 32px; {{ $step['done'] ? 'background: #0F1B2D; color: #fff;' : 'background: #F4F4F5; color: #A1A1AA; border: 1px solid #E4E4E7;' }}"
                    aria-hidden="true"
                >
                    {!! $step['done'] ? '&#10003;' : $loop->iteration !!}
                </span>

                <span>
                    <span class="block text-sm font-semibold {{ $step['done'] ? '' : 'text-zinc-400' }}">{{ $step['label'] }}</span>

                    @if ($step['date'])
                        <span class="block text-xs text-zinc-500">{{ $step['date'] }}</span>
                    @endif
                </span>
            </li>
        @endforeach
    </ol>

    @foreach ($tracking['shipments'] as $shipment)
        <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1 rounded-lg bg-zinc-50 px-4 py-3 text-sm">
            <span class="font-semibold">@lang('shop::app.harbouredge.tracking.shipment')</span>

            @if ($shipment['carrier'])
                <span>@lang('shop::app.harbouredge.tracking.carrier'): {{ $shipment['carrier'] }}</span>
            @endif

            @if ($shipment['track_number'])
                <span>
                    @lang('shop::app.harbouredge.tracking.number'):
                    <bdi class="font-semibold">{{ $shipment['track_number'] }}</bdi>
                </span>
            @endif

            @if ($shipment['date'])
                <span class="text-zinc-500">{{ $shipment['date'] }}</span>
            @endif
        </div>
    @endforeach

    <p class="mt-4 text-sm text-zinc-500">@lang('shop::app.harbouredge.tracking.help')</p>
</div>

@include('harbouredge.engage.bank-details', ['order' => $order])

@include('harbouredge.engage.order-note-view', ['order' => $order])
