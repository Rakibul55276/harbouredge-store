<?php

namespace App\Quotes;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Webkul\B2BSuite\Models\CustomerQuote;
use Webkul\B2BSuite\Notifications\Notifier;
use Webkul\B2BSuite\Repositories\CustomerQuoteRepository;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\Customer\Contracts\Customer;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\User\Repositories\AdminRepository;

/**
 * Request-a-quote for the mobile app: turns the company customer's cart into a B2B quote,
 * exactly as the website's "Request quote" button does, and lists the customer's quotes.
 */
class QuoteApiController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected CustomerQuoteRepository $customerQuoteRepository,
        protected CartRepository $cartRepository,
        protected AdminRepository $adminRepository,
        protected CustomerRepository $customerRepository,
    ) {}

    /**
     * The signed-in customer's quotes, newest first.
     */
    public function index(Request $request): JsonResponse
    {
        $customer = Auth::guard('sanctum')->user();

        if (! $customer instanceof Customer) {
            return $this->error(trans('shop::app.harbouredge.quote.api.sign-in'), 401);
        }

        $quotes = $this->customerQuoteRepository->scopeQuery(
            fn ($query) => $query->where('customer_id', $customer->id)->orderByDesc('id')
        )->paginate(min(max((int) $request->query('per_page', 20), 1), 50));

        return new JsonResponse([
            'data' => collect($quotes->items())->map(fn (CustomerQuote $quote) => $this->present($quote))->all(),
            'meta' => [
                'current_page' => $quotes->currentPage(),
                'last_page' => $quotes->lastPage(),
                'total' => $quotes->total(),
            ],
        ]);
    }

    /**
     * Request a quote for everything in the signed-in customer's cart.
     */
    public function store(Request $request): JsonResponse
    {
        $customer = Auth::guard('sanctum')->user();

        if (! $customer instanceof Customer) {
            return $this->error(trans('shop::app.harbouredge.quote.api.sign-in'), 401);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:1000'],
        ]);

        $company = $this->customerRepository->find($customer->id)?->companies()->first();

        if (! $company) {
            return $this->error(trans('shop::app.harbouredge.quote.api.company-only'), 403);
        }

        $cart = $this->cartRepository->findOneWhere(['customer_id' => $customer->id, 'is_active' => 1]);

        if (! $cart || ! $cart->items()->count()) {
            return $this->error(trans('shop::app.harbouredge.quote.api.empty-cart'), 422);
        }

        Cart::setCart($cart);

        Cart::collectTotals();

        $cart = Cart::getCart();

        $minimum = (float) core()->getConfigData('b2b.quotes.settings.minimum_amount');

        if ($cart->base_grand_total < $minimum) {
            return $this->error(
                core()->getConfigData('b2b.quotes.settings.minimum_amount_message')
                    ?: trans('b2b::app.shop.checkout.cart.minimum-amount-required'),
                422
            );
        }

        Event::dispatch('b2b.quote.create.before');

        $numbers = $this->customerQuoteRepository->generateQuotationNumber(null);

        $quote = $this->customerQuoteRepository->create([
            'cart' => $cart,
            'quotation_number' => $numbers['quotation_number'],
            'po_number' => $numbers['po_number'],
            'customer_id' => $customer->id,
            'company_id' => $company->id,
            'agent_id' => $company->sales_rep_id ?? $this->adminRepository->first()?->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'name' => $validated['name'],
            'description' => $validated['description'],
            'status' => CustomerQuote::STATUS_OPEN,
        ]);

        Event::dispatch('b2b.quote.create.after', $quote);

        Notifier::quote($quote, 'requested', 'admin');

        return new JsonResponse(['data' => $this->present($quote->refresh())], 201);
    }

    /**
     * The quote fields the app shows.
     *
     * @return array<string, mixed>
     */
    protected function present(CustomerQuote $quote): array
    {
        return [
            'id' => $quote->id,
            'quotation_number' => $quote->quotation_number,
            'name' => $quote->name,
            'description' => $quote->description,
            'status' => $quote->status,
            'total' => (float) $quote->total,
            'negotiated_total' => $quote->negotiated_total !== null ? (float) $quote->negotiated_total : null,
            'expiration_date' => $quote->expiration_date,
            'created_at' => $quote->created_at?->toIso8601String(),
        ];
    }

    /**
     * A JSON error in the same shape as the rest of the API.
     */
    protected function error(string $message, int $status): JsonResponse
    {
        return new JsonResponse(['message' => $message], $status);
    }
}
