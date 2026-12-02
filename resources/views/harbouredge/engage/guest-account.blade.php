@if ($order?->is_guest)
    <div
        class="mx-auto my-6 w-full max-w-xl rounded-xl border border-zinc-200 p-5 text-start"
    >
        <p class="text-lg font-semibold">
            @lang('shop::app.harbouredge.guest-account.title')
        </p>

        <p class="mt-1 text-sm text-zinc-600">
            @lang('shop::app.harbouredge.guest-account.text')
        </p>

        <a
            href="{{ \App\Checkout\GuestAccountController::linkFor($order->id) }}"
            class="mt-4 inline-block rounded-xl bg-navyBlue px-6 py-3 text-sm font-medium text-white"
        >
            @lang('shop::app.harbouredge.guest-account.button')
        </a>
    </div>
@endif
