<?php

namespace App\Otp;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Webkul\Customer\Repositories\CustomerRepository;

/**
 * Sends registration codes for the website and the app, and tells them whether a code is needed.
 */
class OtpController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected Otp $otp,
        protected RegistrationGate $registrationGate,
        protected CustomerRepository $customerRepository,
    ) {}

    /**
     * Whether registration needs a code, and where it is sent.
     */
    public function settings(): JsonResponse
    {
        return response()->json(['data' => [
            'enabled' => $this->otp->enabled(),
            'channel' => $this->otp->channel(),
            'valid_minutes' => Otp::VALID_MINUTES,
            'resend_seconds' => Otp::RESEND_SECONDS,
        ]]);
    }

    /**
     * Send a code to the mobile number (or email) being registered.
     */
    public function send(Request $request): JsonResponse
    {
        if (! $this->otp->enabled()) {
            return response()->json(['message' => trans('shop::app.harbouredge.otp.not-needed')], 422);
        }

        if ($this->otp->channel() === 'email') {
            $data = $request->validate(['email' => ['required', 'email', 'max:191']]);

            $target = strtolower(trim($data['email']));

            if ($this->customerRepository->getModel()->where('email', $target)->exists()) {
                return response()->json(['message' => trans('shop::app.harbouredge.otp.email-taken')], 422);
            }
        } else {
            $target = $this->otp->normalisePhone((string) $request->input('phone'));

            if (! $target) {
                return response()->json(['message' => trans('shop::app.harbouredge.otp.bad-phone')], 422);
            }

            if ($this->registrationGate->phoneTaken($target)) {
                return response()->json(['message' => trans('shop::app.harbouredge.otp.phone-taken')], 422);
            }
        }

        $locale = in_array($request->header('X-Locale', app()->getLocale()), ['en', 'ar'], true)
            ? $request->header('X-Locale', app()->getLocale())
            : 'en';

        try {
            $this->otp->send($target, $locale);
        } catch (OtpException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['data' => [
            'sent' => true,
            'channel' => $this->otp->channel(),
            'resend_seconds' => Otp::RESEND_SECONDS,
        ], 'message' => trans('shop::app.harbouredge.otp.sent')]);
    }
}
