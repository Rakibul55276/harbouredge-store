@if (request()->routeIs('shop.checkout.onepage.success') && session('order_id'))
    @php($successOrder = app(\Webkul\Sales\Repositories\OrderRepository::class)->find(session('order_id')))

    @include('harbouredge.engage.bank-details', ['order' => $successOrder])

    @include('harbouredge.engage.guest-account', ['order' => $successOrder])
@endif
