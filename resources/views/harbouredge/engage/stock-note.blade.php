@php
    $typeInstance = $product->getTypeInstance();

    $threshold = (int) config('harbouredge.low_stock_threshold');

    $quantity = $typeInstance->isStockable() ? (int) $typeInstance->totalQuantity() : 0;
@endphp

@if ($threshold > 0 && $quantity > 0 && $quantity <= $threshold)
    <p
        class="mt-3 flex items-center gap-2 text-sm font-semibold"
        style="color: #B45309;"
    >
        <span class="icon-toast-exclamation-mark text-lg"></span>

        @lang('shop::app.harbouredge.engage.stock.low', ['qty' => $quantity])
    </p>
@endif
