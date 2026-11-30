<?php

namespace App\Shipping\Saudi;

use Illuminate\Validation\Rule;

/**
 * Extra validation for Saudi delivery addresses, added on top of Bagisto's own address rules.
 */
class SaudiAddressRules
{
    /**
     * Saudi mobile: 05XXXXXXXX, 9665XXXXXXXX or +9665XXXXXXXX (spaces and dashes allowed).
     */
    public const PHONE_PATTERN = '/^(?:\+?966|0)5\d{8}$/';

    /**
     * Add Saudi rules to every address prefix found in the given rules (e.g. "billing.", "shipping." or "").
     *
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    public static function apply(array $rules): array
    {
        foreach (array_keys($rules) as $key) {
            if (! preg_match('/^(.*?)(country|state|postcode|phone)$/', $key, $matches)) {
                continue;
            }

            $extra = match ($matches[2]) {
                'country' => ['required', Rule::in(['SA'])],
                'state' => ['required', Rule::in(SaudiRegions::codes())],
                'postcode' => ['required', 'digits:5'],
                'phone' => ['regex:'.self::PHONE_PATTERN],
            };

            $rules[$key] = array_merge((array) $rules[$key], $extra);
        }

        return $rules;
    }

    /**
     * Friendly messages for the Saudi rules.
     *
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            '*.country.in' => trans('shop::app.harbouredge.shipping.only-saudi'),
            'country.in' => trans('shop::app.harbouredge.shipping.only-saudi'),
            '*.state.in' => trans('shop::app.harbouredge.shipping.choose-region'),
            'state.in' => trans('shop::app.harbouredge.shipping.choose-region'),
            '*.postcode.digits' => trans('shop::app.harbouredge.shipping.postcode'),
            'postcode.digits' => trans('shop::app.harbouredge.shipping.postcode'),
            '*.phone.regex' => trans('shop::app.harbouredge.shipping.phone'),
            'phone.regex' => trans('shop::app.harbouredge.shipping.phone'),
        ];
    }

    /**
     * Normalise a phone number before validation (remove spaces and dashes, Arabic digits to Latin).
     */
    public static function normalisePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $phone = strtr($phone, array_combine(
            ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9']
        ));

        return preg_replace('/[\s\-()]/', '', $phone);
    }
}
