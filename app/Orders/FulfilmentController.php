<?php

namespace App\Orders;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Webkul\Sales\Repositories\OrderRepository;

/**
 * The admin's "Mark as delivered" action on an order.
 */
class FulfilmentController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected OrderRepository $orderRepository,
        protected Deliveries $deliveries,
    ) {}

    /**
     * Record delivery of a shipped order and go back to it.
     */
    public function deliver(Request $request, int $id): RedirectResponse
    {
        abort_unless(bouncer()->hasPermission('sales.shipments.create'), 403);

        $order = $this->orderRepository->findOrFail($id);

        if ($order->shipments->isEmpty()) {
            session()->flash('warning', trans('admin::app.harbouredge.fulfilment.ship-first'));

            return back();
        }

        $this->deliveries->markDelivered($order, $request->string('note')->limit(200)->toString());

        session()->flash('success', trans('admin::app.harbouredge.fulfilment.delivered-saved'));

        return back();
    }
}
