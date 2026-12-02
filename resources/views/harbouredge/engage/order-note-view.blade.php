@php($customerNote = isset($order) ? app(\App\Checkout\OrderNotes::class)->forOrder($order) : null)

@if ($customerNote)
    <div class="mt-4 rounded-xl border border-zinc-200 p-4">
        <p class="text-sm font-medium">@lang('shop::app.harbouredge.order-note.yours')</p>

        <p
            class="mt-1 text-sm text-zinc-600"
            style="white-space: pre-line;"
            dir="auto"
        >{{ $customerNote }}</p>
    </div>
@endif
