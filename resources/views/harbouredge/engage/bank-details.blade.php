@php
    $awaitingTransfer = $order?->payment?->method === 'moneytransfer'
        && in_array($order->status, ['pending', 'pending_payment'])
        && $order->invoices->isEmpty();

    $bank = $awaitingTransfer ? app(\App\Checkout\BankDetails::class)->get() : null;

    $amount = $awaitingTransfer ? core()->formatBasePrice($order->base_grand_total) : '';

    $receiptLink = $bank && $bank['whatsapp']
        ? 'https://wa.me/'.$bank['whatsapp'].'?text='.rawurlencode(trans('shop::app.harbouredge.bank-transfer.receipt-text', ['order' => $order->increment_id, 'amount' => $amount]))
        : null;
@endphp

@if ($awaitingTransfer)
    <div
        class="mx-auto my-6 w-full max-w-xl rounded-2xl border p-5 text-start"
        style="border-color: #FDE68A; background: #FFFBEB;"
        v-pre
    >
        <p class="text-lg font-semibold">
            @lang('shop::app.harbouredge.bank-transfer.title')
        </p>

        <p class="mt-1 text-sm text-zinc-600">
            @lang('shop::app.harbouredge.bank-transfer.intro', [
                'amount' => $amount,
                'order'  => $order->increment_id,
            ])
        </p>

        @if ($bank && $bank['iban'])
            <dl class="mt-4 grid gap-3 rounded-xl bg-white p-4 text-sm">
                @if ($bank['bank_name'])
                    <div>
                        <dt class="text-zinc-500">@lang('shop::app.harbouredge.bank-transfer.bank')</dt>
                        <dd class="font-semibold">{{ $bank['bank_name'] }}</dd>
                    </div>
                @endif

                @if ($bank['account_name'])
                    <div>
                        <dt class="text-zinc-500">@lang('shop::app.harbouredge.bank-transfer.account-name')</dt>
                        <dd class="font-semibold">{{ $bank['account_name'] }}</dd>
                    </div>
                @endif

                @foreach ([['iban', $bank['iban_display'], $bank['iban']], ['reference', '#'.$order->increment_id, $order->increment_id]] as [$label, $shown, $copyValue])
                    <div>
                        <dt class="text-zinc-500">@lang('shop::app.harbouredge.bank-transfer.'.$label)</dt>
                        <dd class="flex items-center justify-between gap-3">
                            <span
                                class="text-base font-semibold"
                                style="font-family: ui-monospace, monospace; letter-spacing: .02em;"
                                dir="ltr"
                            >{{ $shown }}</span>

                            <button
                                type="button"
                                class="shrink-0 rounded-full px-4 py-1.5 text-sm font-semibold"
                                style="background: #14161F; color: #FFC72C;"
                                data-he-copy="{{ $copyValue }}"
                                data-he-copied="@lang('shop::app.harbouredge.bank-transfer.copied')"
                            >@lang('shop::app.harbouredge.bank-transfer.copy')</button>
                        </dd>
                    </div>
                @endforeach
            </dl>

            @if ($bank['instructions'])
                <p class="mt-3 text-sm text-zinc-600">{{ $bank['instructions'] }}</p>
            @endif
        @elseif ($bank && $bank['details'])
            <p
                class="mt-3 whitespace-pre-line rounded-xl bg-white p-4 font-medium"
                dir="auto"
            >{{ $bank['details'] }}</p>
        @else
            <p class="mt-3 text-sm text-zinc-600">@lang('shop::app.harbouredge.bank-transfer.not-set')</p>
        @endif

        @if ($receiptLink)
            <a
                href="{{ $receiptLink }}"
                target="_blank"
                rel="noopener"
                class="mt-4 flex w-full items-center justify-center gap-2 rounded-full px-5 py-3 font-semibold text-white"
                style="background: #25D366;"
            >@lang('shop::app.harbouredge.bank-transfer.send-receipt')</a>
        @endif

        <p class="mt-3 text-sm text-zinc-600">
            @lang('shop::app.harbouredge.bank-transfer.after')
        </p>
    </div>

    @pushOnce('scripts')
        <script>
            document.addEventListener('click', (event) => {
                const button = event.target.closest('[data-he-copy]');

                if (! button) {
                    return;
                }

                const text = button.dataset.heCopy;
                const label = button.textContent;
                const done = () => {
                    button.textContent = button.dataset.heCopied;

                    setTimeout(() => button.textContent = label, 2000);
                };

                if (navigator.clipboard?.writeText) {
                    navigator.clipboard.writeText(text).then(done);
                } else {
                    const field = document.createElement('textarea');

                    field.value = text;
                    document.body.appendChild(field);
                    field.select();
                    document.execCommand('copy');
                    field.remove();
                    done();
                }
            });
        </script>
    @endPushOnce
@endif
