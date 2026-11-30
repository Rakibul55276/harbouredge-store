<?php

namespace App\Payment\Moyasar;

use Webkul\Payment\Payment\Payment;

/**
 * Moyasar payment method: mada, Visa, Mastercard, Apple Pay and STC Pay through Moyasar's hosted form.
 *
 * The order is created only after the payment has been verified server-side against Moyasar's API.
 */
class MoyasarPayment extends Payment
{
    /**
     * Payment method code.
     *
     * @var string
     */
    protected $code = 'moyasar';

    /**
     * Only offer the method once both API keys are configured, so checkout never shows a broken option.
     */
    public function isAvailable()
    {
        return (bool) $this->getConfigData('active')
            && filled($this->getConfigData('publishable_key'))
            && filled($this->getConfigData('secret_key'));
    }

    /**
     * Customers are sent to the payment page after placing the order.
     */
    public function getRedirectUrl()
    {
        return route('moyasar.pay');
    }

    /**
     * Payment logos shown next to the method at checkout.
     */
    public function getImage()
    {
        return $this->getConfigData('image') ?: asset('harbouredge/payment/moyasar-methods.svg');
    }

    /**
     * Methods enabled in admin, limited to those the Moyasar form supports.
     *
     * @return array<int, string>
     */
    public function getEnabledMethods(): array
    {
        $methods = $this->getConfigData('methods') ?: 'creditcard,applepay,stcpay';

        return array_values(array_intersect(
            ['creditcard', 'applepay', 'stcpay'],
            is_array($methods) ? $methods : explode(',', $methods)
        ));
    }
}
