<?php

namespace App\Shipping\Saudi;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the Saudi address rules to the shop API, the same ones the web checkout uses.
 *
 * Covers checkout addresses (billing* / shipping* fields) and saved customer addresses. Phone
 * numbers are normalised (Arabic digits, spaces, dashes) before they reach the API.
 */
class ValidateApiAddresses
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)) {
            return $next($request);
        }

        if ($request->is('api/shop/checkout-addresses')) {
            $prefixes = ['billing'];

            if (! $request->boolean('useForShipping', false)) {
                $prefixes[] = 'shipping';
            }

            return $this->validate($request, $next, $prefixes, 'PhoneNumber');
        }

        if ($request->is('api/shop/customer-addresses', 'api/shop/customer-addresses/*')) {
            return $this->validate($request, $next, [''], 'phone');
        }

        return $next($request);
    }

    /**
     * Normalise phone numbers and validate country, region, postcode and phone for each prefix.
     *
     * @param  array<int, string>  $prefixes
     */
    protected function validate(Request $request, Closure $next, array $prefixes, string $phoneField): Response
    {
        $data = $request->isJson() ? $request->json()->all() : $request->all();

        $rules = [];

        $messages = [];

        foreach ($prefixes as $prefix) {
            $field = fn (string $name) => $prefix === '' ? lcfirst($name) : $prefix.ucfirst($name);

            $phoneKey = $prefix === '' ? $phoneField : $prefix.$phoneField;

            if (filled($data[$phoneKey] ?? null)) {
                $data[$phoneKey] = SaudiAddressRules::normalisePhone((string) $data[$phoneKey]);
            }

            $fieldRules = SaudiAddressRules::apply([
                'country' => [],
                'state' => [],
                'postcode' => [],
                'phone' => ['required'],
            ]);

            $rules[$field('country')] = $fieldRules['country'];
            $rules[$field('state')] = $fieldRules['state'];
            $rules[$field('postcode')] = $fieldRules['postcode'];
            $rules[$phoneKey] = $fieldRules['phone'];

            $messages[$field('country').'.in'] = trans('shop::app.harbouredge.shipping.only-saudi');
            $messages[$field('state').'.in'] = trans('shop::app.harbouredge.shipping.choose-region');
            $messages[$field('postcode').'.digits'] = trans('shop::app.harbouredge.shipping.postcode');
            $messages[$phoneKey.'.regex'] = trans('shop::app.harbouredge.shipping.phone');
        }

        $validator = Validator::make($data, $rules, $messages);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        if ($request->isJson()) {
            $this->replaceJsonBody($request, $data);
        } else {
            $request->merge($data);
        }

        return $next($request);
    }

    /**
     * Swap the raw JSON body for the normalised data, since the API reads the body directly.
     *
     * @param  array<string, mixed>  $data
     */
    protected function replaceJsonBody(Request $request, array $data): void
    {
        $request->initialize(
            $request->query->all(),
            $request->request->all(),
            $request->attributes->all(),
            $request->cookies->all(),
            $request->files->all(),
            $request->server->all(),
            json_encode($data),
        );

        $request->setJson(null);
    }
}
