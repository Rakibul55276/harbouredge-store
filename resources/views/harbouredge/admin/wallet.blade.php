@php
    $walletCustomerId = (int) request()->route('id');
    $wallet = app(\App\Wallet\Wallet::class);
    $walletBalance = $wallet->balance($walletCustomerId);
    $walletHistory = $wallet->history($walletCustomerId, 5);
    $walletCanEdit = bouncer()->hasPermission('customers.customers.edit');
@endphp

<div
    class="box-shadow rounded bg-white p-4 dark:bg-gray-900"
    style="border-inline-start: 4px solid #FFC72C;"
    v-pre
>
    <div class="flex items-center justify-between gap-3">
        <p class="text-base font-semibold text-gray-800 dark:text-white">
            @lang('admin::app.harbouredge.wallet.title')
        </p>

        <span style="background: #14161F; color: #FFC72C; padding: 3px 12px; border-radius: 9999px; font-weight: 700; font-size: 14px;">
            {{ core()->formatBasePrice($walletBalance) }}
        </span>
    </div>

    @if ($walletCanEdit)
        <form
            method="POST"
            action="{{ route('admin.harbouredge.customers.wallet', $walletCustomerId) }}"
            class="mt-3 grid gap-2"
        >
            @csrf

            <div class="flex gap-4 text-sm text-gray-700 dark:text-gray-300">
                <label class="flex items-center gap-1.5">
                    <input type="radio" name="action" value="add" checked>
                    @lang('admin::app.harbouredge.wallet.add')
                </label>

                <label class="flex items-center gap-1.5">
                    <input type="radio" name="action" value="deduct">
                    @lang('admin::app.harbouredge.wallet.deduct')
                </label>
            </div>

            <input
                type="number"
                name="amount"
                step="0.01"
                min="0.01"
                max="100000"
                required
                placeholder="@lang('admin::app.harbouredge.wallet.amount')"
                class="w-full rounded-md border px-3 py-2 text-sm text-gray-600 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300"
            >

            <input
                type="text"
                name="reason"
                maxlength="190"
                required
                placeholder="@lang('admin::app.harbouredge.wallet.reason-placeholder')"
                aria-label="@lang('admin::app.harbouredge.wallet.reason')"
                class="w-full rounded-md border px-3 py-2 text-sm text-gray-600 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300"
            >

            <button type="submit" class="primary-button justify-center">
                @lang('admin::app.harbouredge.wallet.save')
            </button>
        </form>
    @endif

    <p class="mt-4 text-xs font-semibold uppercase text-gray-500">
        @lang('admin::app.harbouredge.wallet.recent')
    </p>

    @forelse ($walletHistory as $walletEntry)
        <div class="flex items-start justify-between gap-3 border-b py-2 text-sm last:border-b-0 dark:border-gray-800">
            <div class="min-w-0">
                <p class="font-medium text-gray-800 dark:text-white">
                    @lang('shop::app.harbouredge.wallet.types.'.$walletEntry->type)
                </p>

                <p class="truncate text-xs text-gray-500">
                    {{ $walletEntry->reason }} · {{ core()->formatDate($walletEntry->created_at, 'd M Y') }}
                </p>
            </div>

            <span style="font-weight: 700; color: {{ $walletEntry->amount >= 0 ? '#15803D' : '#B91C1C' }}; white-space: nowrap;">
                {{ $walletEntry->amount >= 0 ? '+' : '−' }}{{ core()->formatBasePrice(abs($walletEntry->amount)) }}
            </span>
        </div>
    @empty
        <p class="mt-2 text-sm text-gray-500">@lang('admin::app.harbouredge.wallet.none')</p>
    @endforelse
</div>
