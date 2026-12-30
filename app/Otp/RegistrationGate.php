<?php

namespace App\Otp;

use Illuminate\Validation\ValidationException;
use Webkul\Customer\Contracts\Customer;
use Webkul\Customer\Repositories\CustomerRepository;

/**
 * Stops an account being created, on the website or through the app, without a valid code.
 */
class RegistrationGate
{
    /**
     * Create a new instance.
     */
    public function __construct(
        protected Otp $otp,
        protected CustomerRepository $customerRepository,
    ) {}

    /**
     * Before the account is created: check the mobile number and, when required, the code.
     *
     * @throws ValidationException
     */
    public function check(): void
    {
        $request = request();

        if (! $this->isSelfRegistration()) {
            return;
        }

        $rawPhone = (string) $request->input('phone', '');

        $phone = $this->otp->normalisePhone($rawPhone);

        if ($rawPhone !== '' && ! $phone) {
            throw ValidationException::withMessages(['phone' => trans('shop::app.harbouredge.otp.bad-phone')]);
        }

        if ($phone && $this->phoneTaken($phone)) {
            throw ValidationException::withMessages(['phone' => trans('shop::app.harbouredge.otp.phone-taken')]);
        }

        if (! $this->otp->enabled()) {
            return;
        }

        $email = strtolower(trim((string) $request->input('email', '')));

        $target = $this->otp->channel() === 'email' ? $email : $phone;

        if (! $target) {
            throw ValidationException::withMessages(['phone' => trans('shop::app.harbouredge.otp.phone-required')]);
        }

        try {
            $this->otp->verify($target, $request->input('otp_code', $request->input('otpCode')));
        } catch (OtpException $exception) {
            throw ValidationException::withMessages(['otp_code' => $exception->getMessage()]);
        }
    }

    /**
     * After the account is created on the website: keep the mobile number on the account.
     */
    public function saved(Customer $customer): void
    {
        if (! $this->isSelfRegistration()) {
            return;
        }

        $phone = $this->otp->normalisePhone((string) request()->input('phone', ''));

        if ($phone && empty($customer->phone)) {
            $this->customerRepository->update(['phone' => $this->otp->localPhone($phone)], $customer->id);
        }
    }

    /**
     * Whether a customer is creating their own account (the website form or the app), rather than
     * a company admin adding a team member.
     */
    protected function isSelfRegistration(): bool
    {
        $request = request();

        return $request->routeIs('shop.customers.register.store')
            || ($request->isMethod('post') && $request->is('api/shop/customers'));
    }

    /**
     * Whether another account already uses this number, in either way of writing it.
     */
    public function phoneTaken(string $international): bool
    {
        $local = $this->otp->localPhone($international);

        return $this->customerRepository->getModel()
            ->whereIn('phone', [$local, $international, '+'.$international, substr($local, 1)])
            ->exists();
    }
}
