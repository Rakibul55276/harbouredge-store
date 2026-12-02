<?php

namespace App\Orders;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Webkul\Sales\Repositories\OrderRepository;

/**
 * Gives the app one order's details with its status, timeline and tracking.
 */
class OrderTrackingApiController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected OrderRepository $orderRepository,
        protected OrderTimeline $orderTimeline,
    ) {}

    /**
     * The signed-in customer's order.
     */
    public function show(int $id): JsonResponse
    {
        $customer = Auth::guard('sanctum')->user();

        if (! $customer) {
            return response()->json(['message' => trans('shop::app.harbouredge.tracking.sign-in')], 401);
        }

        $order = $this->orderRepository->findOneWhere(['id' => $id, 'customer_id' => $customer->id]);

        if (! $order) {
            return response()->json(['message' => trans('shop::app.harbouredge.tracking.not-found')], 404);
        }

        return response()->json(['data' => [
            'id' => $order->id,
            'increment_id' => $order->increment_id,
            'created_at' => $order->created_at?->toIso8601String(),
            'formatted_grand_total' => core()->formatPrice($order->grand_total, $order->order_currency_code),
            'payment_title' => $order->payment?->method_title ?: core()->getConfigData('sales.payment_methods.'.$order->payment?->method.'.title'),
            'shipping_title' => $order->shipping_title,
            'items' => $order->items->whereNull('parent_id')->values()->map(fn ($item) => [
                'name' => $item->name,
                'qty' => (int) $item->qty_ordered,
                'formatted_total' => core()->formatPrice($item->total_incl_tax ?? $item->total, $order->order_currency_code),
            ])->all(),
        ] + $this->orderTimeline->for($order)]);
    }
}
