<x-shop::layouts.account>
    <x-slot:title>
        @lang('shop::app.harbouredge.wallet.title')
    </x-slot>

    <div class="max-md:hidden">
        <x-shop::layouts.account.navigation />
    </div>

    <div class="mx-4 flex-auto max-md:mx-6 max-sm:mx-4">
        <div class="mb-8 flex items-center max-md:mb-5">
            <a
                class="grid md:hidden"
                href="{{ route('shop.customers.account.index') }}"
            >
                <span class="icon-arrow-left rtl:icon-arrow-right text-2xl"></span>
            </a>

            <h2 class="text-2xl font-medium max-md:text-xl max-sm:text-base ltr:ml-2.5 md:ltr:ml-0 rtl:mr-2.5 md:rtl:mr-0">
                @lang('shop::app.harbouredge.wallet.title')
            </h2>
        </div>

        <div class="he-wallet-card">
            <div>
                <p class="he-wallet-label">@lang('shop::app.harbouredge.wallet.balance')</p>

                <p class="he-wallet-amount">{{ core()->formatBasePrice($balance) }}</p>

                <p class="he-wallet-sub">@lang('shop::app.harbouredge.wallet.subtitle')</p>
            </div>

            <span class="icon-dollar-sign he-wallet-icon" aria-hidden="true"></span>
        </div>

        <p class="mt-4 rounded-xl bg-zinc-100 px-4 py-3 text-sm text-zinc-700">
            @lang('shop::app.harbouredge.wallet.how')
        </p>

        <h3 class="mb-3 mt-8 text-lg font-semibold">@lang('shop::app.harbouredge.wallet.history')</h3>

        @forelse ($transactions as $entry)
            <div class="flex items-center justify-between gap-4 border-b border-zinc-200 py-4 last:border-b-0">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="he-wallet-dot {{ $entry['amount'] >= 0 ? 'is-in' : 'is-out' }}">
                        {{ $entry['amount'] >= 0 ? '+' : '−' }}
                    </span>

                    <div class="min-w-0">
                        <p class="font-medium">{{ $entry['label'] }}</p>

                        <p class="truncate text-sm text-zinc-500">
                            {{ $entry['reason'] }}{{ $entry['reason'] && $entry['date'] ? ' · ' : '' }}{{ $entry['date'] }}
                        </p>
                    </div>
                </div>

                <span class="whitespace-nowrap font-semibold {{ $entry['amount'] >= 0 ? 'text-green-700' : 'text-zinc-800' }}">
                    {{ $entry['formatted_amount'] }}
                </span>
            </div>
        @empty
            <div class="grid justify-items-center gap-4 rounded-2xl border border-dashed border-zinc-300 px-6 py-10 text-center">
                <p class="max-w-md text-zinc-600">@lang('shop::app.harbouredge.wallet.empty')</p>

                <a href="{{ route('shop.home.index') }}" class="primary-button px-8 py-3">
                    @lang('shop::app.harbouredge.wallet.shop')
                </a>
            </div>
        @endforelse
    </div>
</x-shop::layouts.account>
