<?php

namespace App\Storefront;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Webkul\Theme\Repositories\SectionRepository;

/**
 * The home page banners (the live image carousel set in Appearance), for the app to show the same photos.
 */
class HomeBanners
{
    /**
     * Create a new instance.
     */
    public function __construct(protected SectionRepository $sectionRepository) {}

    /**
     * Slides of the first live image carousel, in the given locale (falling back to the default).
     *
     * @return array<int, array{image: string, title: string, link: string}>
     */
    public function forLocale(string $locale): array
    {
        $channel = core()->getCurrentChannel();

        $sections = $this->sectionRepository->findAllOfType('image_carousel', $channel->id, $channel->theme, $locale);

        foreach ($sections as $section) {
            $translation = $section->translate($locale) ?? $section->translate(config('app.fallback_locale'));

            $slides = collect($translation?->options['images'] ?? [])
                ->filter(fn ($slide) => is_array($slide) && filled($slide['image'] ?? null))
                ->map(fn ($slide) => [
                    'image' => Storage::url(Str::chopStart($slide['image'], 'storage/')),
                    'title' => (string) ($slide['title'] ?? ''),
                    'link' => (string) ($slide['link'] ?? ''),
                ])
                ->values()
                ->all();

            if ($slides) {
                return $slides;
            }
        }

        return [];
    }
}
