<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Webkul\Admin\Tests\AdminTestCase;
use Webkul\BagistoApi\Models\GuestCartTokens;
use Webkul\Checkout\Models\Cart;
use Webkul\Checkout\Models\CartAddress;
use Webkul\Checkout\Models\CartItem;
use Webkul\Checkout\Models\CartPayment;
use Webkul\Checkout\Models\CartShippingRate;
use Webkul\Core\Tests\CoreTestCase;
use Webkul\Customer\Tests\CustomerTestCase;
use Webkul\DataGrid\Tests\DataGridTestCase;
use Webkul\EUWithdrawal\Tests\EUWithdrawalTestCase;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\FPC\Tests\FPCTestCase;
use Webkul\Installer\Tests\InstallerTestCase;
use Webkul\PayGlocal\Tests\PayGlocalTestCase;
use Webkul\Payment\Tests\PaymentTestCase;
use Webkul\Paypal\Tests\PaypalTestCase;
use Webkul\PayU\Tests\PayUTestCase;
use Webkul\Razorpay\Tests\RazorpayTestCase;
use Webkul\Shop\Tests\ShopTestCase;
use Webkul\Stripe\Tests\StripeTestCase;

ini_set('memory_limit', '1024M');

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "uses()" function to bind a different classes or traits.
|
*/

uses(AdminTestCase::class)->in('../packages/Webkul/Admin/tests');
uses(CoreTestCase::class)->in('../packages/Webkul/Core/tests');
uses(CustomerTestCase::class)->in('../packages/Webkul/Customer/tests');
uses(DataGridTestCase::class)->in('../packages/Webkul/DataGrid/tests');
uses(EUWithdrawalTestCase::class)->in('../packages/Webkul/EUWithdrawal/tests');
uses(FPCTestCase::class)->in('../packages/Webkul/FPC/tests');
uses(InstallerTestCase::class)->in('../packages/Webkul/Installer/tests');
uses(PayGlocalTestCase::class)->in('../packages/Webkul/PayGlocal/tests');
uses(PaymentTestCase::class)->in('../packages/Webkul/Payment/tests');
uses(PaypalTestCase::class)->in('../packages/Webkul/Paypal/tests');
uses(PayUTestCase::class)->in('../packages/Webkul/PayU/tests');
uses(RazorpayTestCase::class)->in('../packages/Webkul/Razorpay/tests');
uses(ShopTestCase::class)->in('../packages/Webkul/Shop/tests');
uses(StripeTestCase::class)->in('../packages/Webkul/Stripe/tests');

/*
|--------------------------------------------------------------------------
| Storage Isolation
|--------------------------------------------------------------------------
|
| Editing or removing a theme section deletes its uploads from the disk, and a rolled back
| transaction does not put a deleted file back. The screens that do it work on a temporary
| disk, so a run against a developer's own database leaves that store's media alone.
|
*/

uses()->beforeEach(fn () => Storage::fake())->in('../packages/Webkul/Admin/tests/Feature/Appearance');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/*
|--------------------------------------------------------------------------
| HarbourEdge helpers
|--------------------------------------------------------------------------
*/

/**
 * Build a guest cart with one product, addresses, free shipping and Moyasar selected.
 */
function moyasarCart(): Cart
{
    $product = (new ProductFaker([
        'attributes' => [5 => 'new', 26 => 'guest_checkout'],
        'attribute_value' => [
            'new' => ['boolean_value' => true],
            'guest_checkout' => ['boolean_value' => true],
        ],
    ]))->getSimpleProductFactory()->create();

    $cart = Cart::factory()->create(['shipping_method' => 'free_free']);

    $price = $product->price;

    CartItem::factory()->create([
        'cart_id' => $cart->id,
        'product_id' => $product->id,
        'sku' => $product->sku,
        'quantity' => 2,
        'name' => $product->name,
        'price' => $price,
        'price_incl_tax' => $price,
        'base_price' => $price,
        'base_price_incl_tax' => $price,
        'total' => $price * 2,
        'total_incl_tax' => $price * 2,
        'base_total' => $price * 2,
        'weight' => 1,
        'total_weight' => 2,
        'base_total_weight' => 2,
        'type' => $product->type,
        'additional' => ['product_id' => $product->id, 'quantity' => 2, 'is_buy_now' => '0'],
    ]);

    CartAddress::factory()->create(['cart_id' => $cart->id, 'address_type' => CartAddress::ADDRESS_TYPE_BILLING]);

    $shipping = CartAddress::factory()->create(['cart_id' => $cart->id, 'address_type' => CartAddress::ADDRESS_TYPE_SHIPPING]);

    CartPayment::factory()->create(['cart_id' => $cart->id, 'method' => 'moyasar', 'method_title' => 'Moyasar']);

    CartShippingRate::factory()->create([
        'carrier' => 'free',
        'carrier_title' => 'Free shipping',
        'method' => 'free_free',
        'method_title' => 'Free Shipping',
        'method_description' => 'Free Shipping',
        'cart_address_id' => $shipping->id,
        'cart_id' => $cart->id,
    ]);

    cart()->setCart($cart);

    cart()->collectTotals();

    return $cart->refresh();
}

/**
 * Fake Moyasar's fetch-payment endpoint.
 */
function fakeMoyasarPayment(Cart $cart, string $status = 'paid', ?int $amount = null, ?string $cartId = null): void
{
    Http::fake([
        'api.moyasar.com/v1/payments/pay_test_1' => Http::response([
            'id' => 'pay_test_1',
            'status' => $status,
            'amount' => $amount ?? (int) round($cart->grand_total * 100),
            'currency' => 'SAR',
            'metadata' => ['cart_id' => $cartId ?? (string) $cart->id],
            'source' => ['type' => 'creditcard', 'company' => 'mada', 'message' => $status === 'paid' ? 'APPROVED' : 'Insufficient funds'],
        ]),
        'api.moyasar.com/v1/payments/pay_test_1/refund' => Http::response(['id' => 'pay_test_1', 'status' => 'refunded']),
    ]);
}

/**
 * Headers the mobile app sends: the storefront key, and the cart or customer token if any.
 *
 * @return array<string, string>
 */
function appHeaders(?string $token = null): array
{
    return array_filter([
        'X-STOREFRONT-KEY' => 'pk_test_app',
        'Accept' => 'application/json',
        'Authorization' => $token ? 'Bearer '.$token : null,
    ]);
}

/**
 * A guest API token for a cart.
 */
function cartToken(Cart $cart): string
{
    $token = (string) Str::uuid();

    GuestCartTokens::create(['token' => $token, 'cart_id' => $cart->id]);

    return $token;
}
