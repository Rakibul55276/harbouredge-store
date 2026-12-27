<?php

namespace App\Catalog;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Answers the app's request for ratings and deal end times of the products on screen.
 */
class ProductExtrasController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected ProductExtras $extras) {}

    /**
     * Extras for the comma-separated product ids in ?ids=.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $ids = explode(',', (string) $request->query('ids', ''));

        return response()->json(['data' => (object) $this->extras->forProducts($ids)]);
    }
}
