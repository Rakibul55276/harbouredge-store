<?php

namespace App\Location;

use App\Shipping\Saudi\SaudiAddressRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Webkul\Customer\Contracts\Customer;

/**
 * The signed-in customer's saved delivery addresses, for the app.
 */
class AddressBookController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected AddressBook $addressBook) {}

    /**
     * The customer's addresses, the default one first.
     */
    public function index(): JsonResponse
    {
        if (! $customer = $this->customer()) {
            return $this->signIn();
        }

        return response()->json(['data' => $this->addressBook->forCustomer($customer->id)
            ->map(fn ($address) => $this->addressBook->present($address))
            ->values()]);
    }

    /**
     * Save a new address.
     */
    public function store(Request $request): JsonResponse
    {
        if (! $customer = $this->customer()) {
            return $this->signIn();
        }

        if (! $this->addressBook->hasRoom($customer->id)) {
            return response()->json(['message' => trans('shop::app.harbouredge.address-book.full', ['count' => AddressBook::LIMIT])], 422);
        }

        $address = $this->addressBook->save($customer->id, $this->validated($request));

        return response()->json(['data' => $this->addressBook->present($address)], 201);
    }

    /**
     * Change one of the customer's addresses.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        if (! $customer = $this->customer()) {
            return $this->signIn();
        }

        if (! $address = $this->addressBook->find($customer->id, $id)) {
            return $this->notFound();
        }

        $address = $this->addressBook->save($customer->id, $this->validated($request), $address);

        return response()->json(['data' => $this->addressBook->present($address)]);
    }

    /**
     * Make one of the customer's addresses the default.
     */
    public function makeDefault(int $id): JsonResponse
    {
        if (! $customer = $this->customer()) {
            return $this->signIn();
        }

        if (! $address = $this->addressBook->find($customer->id, $id)) {
            return $this->notFound();
        }

        return response()->json(['data' => $this->addressBook->present($this->addressBook->makeDefault($address))]);
    }

    /**
     * Delete one of the customer's addresses.
     */
    public function destroy(int $id): JsonResponse
    {
        if (! $customer = $this->customer()) {
            return $this->signIn();
        }

        if (! $address = $this->addressBook->find($customer->id, $id)) {
            return $this->notFound();
        }

        $this->addressBook->delete($address);

        return response()->json(['data' => ['deleted' => true]]);
    }

    /**
     * The address data sent by the app, checked.
     */
    protected function validated(Request $request): array
    {
        $request->merge(['phone' => SaudiAddressRules::normalisePhone($request->input('phone'))]);

        return $request->validate(AddressBook::rules(), SaudiAddressRules::messages());
    }

    /**
     * The signed-in customer, if any.
     */
    protected function customer(): ?Customer
    {
        return Auth::guard('sanctum')->user();
    }

    /**
     * The answer when nobody is signed in.
     */
    protected function signIn(): JsonResponse
    {
        return response()->json(['message' => trans('shop::app.harbouredge.address-book.sign-in')], 401);
    }

    /**
     * The answer for an address that is not the customer's.
     */
    protected function notFound(): JsonResponse
    {
        return response()->json(['message' => trans('shop::app.harbouredge.address-book.not-found')], 404);
    }
}
