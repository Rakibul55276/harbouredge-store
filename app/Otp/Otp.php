<?php

namespace App\Otp;

use App\Otp\Senders\EmailSender;
use App\Otp\Senders\MsegatSender;
use App\Otp\Senders\Sender;
use App\Otp\Senders\TaqnyatSender;
use App\Otp\Senders\UnifonicSender;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * One-time codes that prove a new customer owns their mobile number (or email).
 *
 * Only a keyed hash of the code is kept, in the cache. A code lasts five minutes, a new one can be
 * sent after a minute and at most five an hour, and five wrong tries cancel it.
 */
class Otp
{
    /**
     * Admin settings group.
     */
    public const CONFIG = 'customer.settings.harbouredge_otp';

    /**
     * Minutes a code stays valid.
     */
    public const VALID_MINUTES = 5;

    /**
     * Seconds before another code can be sent.
     */
    public const RESEND_SECONDS = 60;

    /**
     * Codes that can be sent to one number or address in an hour.
     */
    public const MAX_SENDS = 5;

    /**
     * Wrong tries before a code stops working.
     */
    public const MAX_TRIES = 5;

    /**
     * Whether new accounts must be verified.
     */
    public function enabled(): bool
    {
        return (bool) core()->getConfigData(self::CONFIG.'.active');
    }

    /**
     * How codes are sent: sms or email.
     */
    public function channel(): string
    {
        return core()->getConfigData(self::CONFIG.'.channel') === 'email' ? 'email' : 'sms';
    }

    /**
     * A Saudi mobile number in international form (9665XXXXXXXX), or null when it is not one.
     */
    public function normalisePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', strtr((string) $phone, '٠١٢٣٤٥٦٧٨٩', '0123456789'));

        $digits = preg_replace('/^(00966|966|0)/', '', $digits);

        return preg_match('/^5\d{8}$/', $digits) ? '966'.$digits : null;
    }

    /**
     * The number in the local form customers type and see (05XXXXXXXX).
     */
    public function localPhone(string $international): string
    {
        return '0'.substr($international, 3);
    }

    /**
     * Send a new code, enforcing the waiting time and the hourly limit.
     *
     * @throws OtpException
     */
    public function send(string $target, string $locale = 'en'): void
    {
        $key = $this->key($target);

        $state = Cache::get($key, ['sends' => []]);

        $sends = array_values(array_filter($state['sends'] ?? [], fn ($time) => $time > time() - 3600));

        $last = end($sends) ?: 0;

        if ($last > time() - self::RESEND_SECONDS) {
            throw new OtpException(trans('shop::app.harbouredge.otp.wait', ['seconds' => self::RESEND_SECONDS - (time() - $last)]));
        }

        if (count($sends) >= self::MAX_SENDS) {
            throw new OtpException(trans('shop::app.harbouredge.otp.too-many'));
        }

        $code = (string) random_int(100000, 999999);

        $message = trans('shop::app.harbouredge.otp.message', ['code' => $code, 'minutes' => self::VALID_MINUTES], $locale);

        try {
            $delivered = $this->sender()->send($target, $message);
        } catch (Throwable $exception) {
            Log::warning('HarbourEdge OTP send failed', ['error' => $exception->getMessage()]);

            $delivered = false;
        }

        if (! $delivered) {
            throw new OtpException(trans('shop::app.harbouredge.otp.send-failed'));
        }

        $sends[] = time();

        Cache::put($key, [
            'hash' => $this->hash($target, $code),
            'expires_at' => time() + self::VALID_MINUTES * 60,
            'tries' => 0,
            'sends' => $sends,
        ], now()->addHour());
    }

    /**
     * Check a code and use it up when it is right.
     *
     * @throws OtpException
     */
    public function verify(string $target, ?string $code): void
    {
        $key = $this->key($target);

        $state = Cache::get($key);

        $code = preg_replace('/\D+/', '', strtr((string) $code, '٠١٢٣٤٥٦٧٨٩', '0123456789'));

        if (! $state || empty($state['hash']) || $state['expires_at'] < time()) {
            throw new OtpException(trans('shop::app.harbouredge.otp.expired'));
        }

        if ($state['tries'] >= self::MAX_TRIES) {
            throw new OtpException(trans('shop::app.harbouredge.otp.locked'));
        }

        if (! hash_equals($state['hash'], $this->hash($target, $code))) {
            $state['tries']++;

            Cache::put($key, $state, now()->addHour());

            throw new OtpException(trans($state['tries'] >= self::MAX_TRIES ? 'shop::app.harbouredge.otp.locked' : 'shop::app.harbouredge.otp.wrong'));
        }

        unset($state['hash']);

        Cache::put($key, $state, now()->addHour());
    }

    /**
     * The configured way of delivering codes.
     *
     * @throws OtpException
     */
    protected function sender(): Sender
    {
        if ($this->channel() === 'email') {
            return new EmailSender;
        }

        $setting = fn (string $field) => trim((string) core()->getConfigData(self::CONFIG.'.'.$field));

        if ($setting('api_key') === '' || $setting('sender') === '') {
            throw new OtpException(trans('shop::app.harbouredge.otp.not-ready'));
        }

        return match ($setting('provider')) {
            'unifonic' => new UnifonicSender($setting('api_key'), $setting('sender')),
            'msegat' => new MsegatSender($setting('username'), $setting('api_key'), $setting('sender')),
            default => new TaqnyatSender($setting('api_key'), $setting('sender')),
        };
    }

    /**
     * Cache key for a number or address.
     */
    protected function key(string $target): string
    {
        return 'harbouredge.otp.'.hash('sha256', strtolower($target));
    }

    /**
     * Keyed hash of a code, so the code itself is never stored.
     */
    protected function hash(string $target, string $code): string
    {
        return hash_hmac('sha256', strtolower($target).'|'.$code, (string) config('app.key'));
    }
}
