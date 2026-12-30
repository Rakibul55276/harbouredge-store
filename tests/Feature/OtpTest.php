<?php

use App\Otp\Otp;
use App\Otp\OtpException;
use App\Otp\Senders\TaqnyatSender;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Webkul\Admin\Tests\AdminTestCase;

uses(AdminTestCase::class);

it('reads Saudi mobile numbers in every common form', function () {
    $otp = app(Otp::class);

    expect($otp->normalisePhone('0512345678'))->toBe('966512345678')
        ->and($otp->normalisePhone('+966 51 234 5678'))->toBe('966512345678')
        ->and($otp->normalisePhone('00966512345678'))->toBe('966512345678')
        ->and($otp->normalisePhone('٠٥١٢٣٤٥٦٧٨'))->toBe('966512345678')
        ->and($otp->normalisePhone('0112345678'))->toBeNull()
        ->and($otp->localPhone('966512345678'))->toBe('0512345678');
});

it('sends a code through Taqnyat and accepts it once', function () {

    Http::fake(['api.taqnyat.sa/*' => Http::response(['statusCode' => 201], 201)]);

    $otp = Mockery::mock(Otp::class)->makePartial()->shouldAllowMockingProtectedMethods();
    $otp->shouldReceive('channel')->andReturn('sms');
    $otp->shouldReceive('sender')->andReturn(new TaqnyatSender('token', 'HarbourEdge'));

    $otp->send('966512345678');

    Http::assertSent(fn ($request) => $request->url() === 'https://api.taqnyat.sa/v1/messages'
        && $request['recipients'] === ['966512345678']
        && preg_match('/\d{6}/', $request['body'], $match) === 1);

    $sent = Http::recorded()[0][0]['body'];

    preg_match('/\d{6}/', $sent, $match);

    $otp->verify('966512345678', $match[0]);

    $otp->verify('966512345678', $match[0]);
})->throws(OtpException::class);

it('refuses a second code within a minute', function () {
    Cache::put('harbouredge.otp.'.hash('sha256', '966500000000'), ['sends' => [time()]], now()->addHour());

    app(Otp::class)->send('966500000000');
})->throws(OtpException::class);

it('locks a code after five wrong tries', function () {
    $key = 'harbouredge.otp.'.hash('sha256', '966500000001');

    Cache::put($key, ['hash' => 'x', 'expires_at' => time() + 300, 'tries' => 5, 'sends' => [time() - 120]], now()->addHour());

    app(Otp::class)->verify('966500000001', '123456');
})->throws(OtpException::class);

it('leaves registration open when codes are switched off', function () {
    expect(app(Otp::class)->enabled())->toBeFalse();
});
