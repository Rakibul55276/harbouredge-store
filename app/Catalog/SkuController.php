<?php

namespace App\Catalog;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Admin endpoint behind the "Generate SKU" button on the create-product form.
 */
class SkuController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected SkuGenerator $skus) {}

    /**
     * The next free SKU for the chosen category.
     */
    public function next(Request $request): JsonResponse
    {
        abort_unless(bouncer()->hasPermission('catalog.products.create'), 403);

        $sku = $this->skus->next((int) $request->query('category_id'));

        abort_unless($sku, 404);

        return new JsonResponse(['sku' => $sku]);
    }
}
