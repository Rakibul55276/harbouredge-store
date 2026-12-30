<?php

use App\Checkout\BankDetails;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Shop\Tests\ShopTestCase;

use function Pest\Laravel\getJson;

uses(ShopTestCase::class);

it('cleans and groups a Saudi IBAN', function () {
    expect(BankDetails::normaliseIban(' sa03 8000 0000 6080 1016 7519 '))->toBe('SA0380000000608010167519')
        ->and(BankDetails::displayIban('SA0380000000608010167519'))->toBe('SA03 8000 0000 6080 1016 7519')
        ->and(BankDetails::normaliseIban('  '))->toBeNull();
});

it('returns nothing when no bank account is set', function () {
    expect(app(BankDetails::class)->get())->toBeNull();
});

it('returns the structured bank account entered in the admin', function () {
    $channel = core()->getDefaultChannelCode();

    foreach (['bank_name' => 'Saudi National Bank', 'account_name' => 'HarbourEdge Co.', 'iban' => 'sa03 8000 0000 6080 1016 7519'] as $field => $value) {
        app(CoreConfigRepository::class)->create([
            'code' => BankDetails::CONFIG.'.'.$field,
            'value' => $value,
            'channel_code' => $channel,
            'locale_code' => $field === 'iban' ? null : app()->getLocale(),
        ]);
    }

    $bank = app(BankDetails::class)->get();

    expect($bank['iban'])->toBe('SA0380000000608010167519')
        ->and($bank['iban_display'])->toBe('SA03 8000 0000 6080 1016 7519')
        ->and($bank['bank_name'])->toBe('Saudi National Bank')
        ->and($bank['details'])->toContain('SA03 8000');
});

it('needs the shop key for the app bank details endpoint', function () {
    getJson(route('harbouredge.api.bank-details'))->assertUnauthorized();
});
