<?php

namespace App\Storefront;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Serves the home banner photos to the app in the language it asks for (X-Locale header or ?locale=).
 */
class HomeBannersController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected HomeBanners $banners) {}

    /**
     * The banners for the requested locale.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $locale = (string) ($request->header('X-Locale') ?: $request->query('locale', app()->getLocale()));

        if (! in_array($locale, ['en', 'ar'], true)) {
            $locale = config('app.fallback_locale', 'en');
        }

        return response()->json(['data' => $this->banners->forLocale($locale)]);
    }
}
