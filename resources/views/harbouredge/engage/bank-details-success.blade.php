@if (request()->routeIs('shop.checkout.onepage.success') && session('order_id'))
    @include('harbouredge.engage.bank-details', [
        'order' => app(\Webkul\Sales\Repositories\OrderRepository::class)->find(session('order_id')),
    ])
@endif
