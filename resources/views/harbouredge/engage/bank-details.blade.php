@php
    $awaitingTransfer = $order?->payment?->method === 'moneytransfer'
        && in_array($order->status, ['pending', 'pending_payment'])
        && $order->invoices->isEmpty();

    $bankDetails = $awaitingTransfer
        ? trim((string) core()->getConfigData('sales.payment_methods.moneytransfer.mailing_address'))
        : '';
@endphp

@if ($bankDetails !== '')
    <div
        class="mx-auto my-6 w-full max-w-xl rounded-xl border p-5 text-start"
        style="border-color: #BFDBFE; background: #EFF6FF;"
    >
        <p class="text-lg font-semibold">
            @lang('shop::app.harbouredge.bank-transfer.title')
        </p>

        <p class="mt-1 text-sm text-zinc-600">
            @lang('shop::app.harbouredge.bank-transfer.intro', [
                'amount' => core()->formatBasePrice($order->base_grand_total),
                'order'  => $order->increment_id,
            ])
        </p>

        <p
            class="mt-3 rounded-lg bg-white p-3 font-medium"
            dir="auto"
        >{!! nl2br(e($bankDetails)) !!}</p>

        <p class="mt-3 text-sm text-zinc-600">
            @lang('shop::app.harbouredge.bank-transfer.after')
        </p>
    </div>
@endif
