<?php

namespace App\Push;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Product\Repositories\ProductRepository;

/**
 * Admin page to send an offer to every app user, with a history of what was sent.
 */
class OfferAdminController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected PushOfferRepository $pushOfferRepository,
        protected ProductRepository $productRepository,
        protected CategoryRepository $categoryRepository,
        protected Notifier $notifier,
        protected Firebase $firebase,
    ) {}

    /**
     * The send form and the latest offers.
     */
    public function index(): View
    {
        abort_unless(bouncer()->hasPermission('marketing.harbouredge-offers'), 401);

        return view('harbouredge.admin.offers', [
            'configured' => $this->firebase->configured(),
            'offers' => $this->pushOfferRepository->getModel()->orderByDesc('id')->limit(30)->get(),
            'categories' => $this->categoryRepository->getVisibleCategoryTree(core()->getCurrentChannel()->root_category_id),
        ]);
    }

    /**
     * Send the offer now.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(bouncer()->hasPermission('marketing.harbouredge-offers'), 401);

        $data = $request->validate([
            'title_en' => ['required', 'string', 'max:120'],
            'title_ar' => ['required', 'string', 'max:120'],
            'body_en' => ['required', 'string', 'max:300'],
            'body_ar' => ['required', 'string', 'max:300'],
            'product_sku' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        $product = null;

        if (! empty($data['product_sku'])) {
            $product = $this->productRepository->findOneByField('sku', trim($data['product_sku']));

            if (! $product) {
                return back()->withInput()->withErrors(['product_sku' => trans('admin::app.harbouredge.offers.sku-not-found')]);
            }
        }

        if (! $this->firebase->configured()) {
            return back()->withInput()->with('error', trans('admin::app.harbouredge.offers.not-configured'));
        }

        $offer = $this->pushOfferRepository->create([
            'title_en' => $data['title_en'],
            'title_ar' => $data['title_ar'],
            'body_en' => $data['body_en'],
            'body_ar' => $data['body_ar'],
            'product_id' => $product?->id,
            'category_id' => $product ? null : ($data['category_id'] ?? null),
            'admin_id' => auth()->guard('admin')->id(),
            'status' => 'sending',
        ]);

        $image = $product ? (product_image()->getProductBaseImage($product)['medium_image_url'] ?? null) : null;

        $sent = $this->notifier->offer($offer, is_string($image) && str_starts_with($image, 'https://') ? $image : null);

        $this->pushOfferRepository->update(['status' => $sent ? 'sent' : 'failed'], $offer->id);

        if (! $sent) {
            return back()->with('error', trans('admin::app.harbouredge.offers.failed'));
        }

        session()->flash('success', trans('admin::app.harbouredge.offers.sent'));

        return redirect()->route('admin.harbouredge.offers.index');
    }
}
