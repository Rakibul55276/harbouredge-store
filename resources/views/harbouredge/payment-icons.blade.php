<div class="{{ $class ?? '' }} flex flex-wrap items-center gap-2" aria-label="@lang('shop::app.harbouredge.payment-icons.label')">
    @foreach (['mada' => 'mada', 'visa' => 'Visa', 'mastercard' => 'Mastercard', 'applepay' => 'Apple Pay', 'stcpay' => 'STC Pay'] as $file => $name)
        <img
            src="{{ asset('harbouredge/payment/'.$file.'.svg') }}"
            alt="{{ $name }}"
            title="{{ $name }}"
            width="{{ $width ?? 48 }}"
            height="{{ round(($width ?? 48) * 2 / 3) }}"
            loading="lazy"
            decoding="async"
        >
    @endforeach
</div>
