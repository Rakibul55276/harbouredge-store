<?php

namespace App\Shipping\Saudi\Requests;

use App\Shipping\Saudi\SaudiAddressRules;
use Webkul\Shop\Http\Requests\CartAddressRequest;

/**
 * Checkout address validation limited to Saudi Arabia.
 */
class SaudiCartAddressRequest extends CartAddressRequest
{
    /**
     * Normalise phone numbers before validating.
     */
    protected function prepareForValidation(): void
    {
        foreach (['billing', 'shipping'] as $type) {
            if ($this->has("{$type}.phone")) {
                $this->merge([$type => array_merge($this->input($type), [
                    'phone' => SaudiAddressRules::normalisePhone($this->input("{$type}.phone")),
                ])]);
            }
        }
    }

    /**
     * Bagisto's rules plus the Saudi rules.
     */
    public function rules(): array
    {
        return SaudiAddressRules::apply(parent::rules());
    }

    /**
     * Validation messages.
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), SaudiAddressRules::messages());
    }
}
