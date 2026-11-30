<?php

namespace App\Shipping\Saudi\Requests;

use App\Shipping\Saudi\SaudiAddressRules;
use Webkul\Shop\Http\Requests\Customer\AddressRequest;

/**
 * Address book validation limited to Saudi Arabia.
 */
class SaudiCustomerAddressRequest extends AddressRequest
{
    /**
     * Normalise the phone number before validating.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $this->merge(['phone' => SaudiAddressRules::normalisePhone($this->input('phone'))]);
        }
    }

    /**
     * Bagisto's rules plus the Saudi rules.
     */
    public function rules()
    {
        return SaudiAddressRules::apply(parent::rules());
    }

    /**
     * Validation messages.
     */
    public function messages()
    {
        return array_merge(parent::messages(), SaudiAddressRules::messages());
    }
}
