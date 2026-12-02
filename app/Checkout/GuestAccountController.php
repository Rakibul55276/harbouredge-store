<?php

namespace App\Checkout;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Webkul\Customer\Contracts\Customer;
use Webkul\Sales\Repositories\OrderRepository;

/**
 * Lets a guest turn the order they just placed into an account.
 *
 * The confirmation page links here with a signed link (Bagisto forgets the order once that page has
 * been shown, and the signature stops anyone pointing the link at another order); we remember the order
 * in the session and open the sign-up form
 * filled with the order's name and email. When the account is created with that same email, the order
 * moves into it, so it shows under My Orders.
 */
class GuestAccountController
{
    /**
     * Session key holding the guest order waiting for an account.
     */
    public const SESSION_KEY = 'harbouredge.guest_order_id';

    /**
     * Create a new controller instance.
     */
    public function __construct(protected OrderRepository $orderRepository) {}

    /**
     * Signed link to start an account for a guest order, valid for a day.
     */
    public static function linkFor(int $orderId): string
    {
        return URL::temporarySignedRoute('harbouredge.guest-account', now()->addDay(), ['order' => $orderId]);
    }

    /**
     * Open the sign-up form for the guest order just placed.
     */
    public function start(Request $request): RedirectResponse
    {
        abort_unless($request->hasValidSignature(), 403);

        $order = $this->orderRepository->find((int) $request->query('order'));

        if (! $order || ! $order->is_guest) {
            return redirect()->route('shop.customers.register.index');
        }

        session()->put(self::SESSION_KEY, $order->id);

        return redirect()->route('shop.customers.register.index')->withInput([
            'first_name' => $order->customer_first_name,
            'last_name' => $order->customer_last_name,
            'email' => $order->customer_email,
        ]);
    }

    /**
     * Move the remembered guest order into the account just created, when the emails match.
     */
    public function attach(Customer $customer): void
    {
        $orderId = session()->pull(self::SESSION_KEY);

        $order = $orderId ? $this->orderRepository->find($orderId) : null;

        if (! $order || ! $order->is_guest || strcasecmp((string) $order->customer_email, (string) $customer->email) !== 0) {
            return;
        }

        $this->orderRepository->update([
            'customer_id' => $customer->id,
            'customer_type' => $customer->getMorphClass(),
            'is_guest' => 0,
        ], $order->id);
    }
}
