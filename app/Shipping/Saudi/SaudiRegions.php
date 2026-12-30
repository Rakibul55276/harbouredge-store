<?php

namespace App\Shipping\Saudi;

/**
 * The 13 administrative regions of Saudi Arabia (ISO 3166-2:SA) with Arabic names and main cities.
 *
 * The English name is used as the state code stored on addresses, so orders and invoices read naturally.
 */
class SaudiRegions
{
    /**
     * Regions keyed by state code.
     *
     * @var array<string, array{iso: string, en: string, ar: string, cities: array<int, array{0: string, 1: string}>}>
     */
    public const REGIONS = [
        'Riyadh' => ['iso' => 'SA-01', 'en' => 'Riyadh', 'ar' => 'منطقة الرياض', 'cities' => [['Riyadh', 'الرياض'], ['Al Kharj', 'الخرج'], ['Al Majmaah', 'المجمعة'], ['Ad Diriyah', 'الدرعية']]],
        'Makkah' => ['iso' => 'SA-02', 'en' => 'Makkah', 'ar' => 'منطقة مكة المكرمة', 'cities' => [['Jeddah', 'جدة'], ['Makkah', 'مكة المكرمة'], ['Taif', 'الطائف'], ['Rabigh', 'رابغ']]],
        'Madinah' => ['iso' => 'SA-03', 'en' => 'Madinah', 'ar' => 'منطقة المدينة المنورة', 'cities' => [['Madinah', 'المدينة المنورة'], ['Yanbu', 'ينبع'], ['Al Ula', 'العلا']]],
        'Eastern Province' => ['iso' => 'SA-04', 'en' => 'Eastern Province', 'ar' => 'المنطقة الشرقية', 'cities' => [['Jubail', 'الجبيل'], ['Dammam', 'الدمام'], ['Al Khobar', 'الخبر'], ['Dhahran', 'الظهران'], ['Al Ahsa', 'الأحساء'], ['Ras Tanura', 'رأس تنورة'], ['Qatif', 'القطيف'], ['Hafar Al Batin', 'حفر الباطن'], ['Abqaiq', 'بقيق']]],
        'Al-Qassim' => ['iso' => 'SA-05', 'en' => 'Al-Qassim', 'ar' => 'منطقة القصيم', 'cities' => [['Buraydah', 'بريدة'], ['Unayzah', 'عنيزة'], ['Ar Rass', 'الرس']]],
        "Ha'il" => ['iso' => 'SA-06', 'en' => "Ha'il", 'ar' => 'منطقة حائل', 'cities' => [["Ha'il", 'حائل']]],
        'Tabuk' => ['iso' => 'SA-07', 'en' => 'Tabuk', 'ar' => 'منطقة تبوك', 'cities' => [['Tabuk', 'تبوك'], ['NEOM', 'نيوم'], ['Duba', 'ضباء']]],
        'Northern Borders' => ['iso' => 'SA-08', 'en' => 'Northern Borders', 'ar' => 'منطقة الحدود الشمالية', 'cities' => [['Arar', 'عرعر'], ['Rafha', 'رفحاء'], ['Turaif', 'طريف']]],
        'Jazan' => ['iso' => 'SA-09', 'en' => 'Jazan', 'ar' => 'منطقة جازان', 'cities' => [['Jazan', 'جازان'], ['Sabya', 'صبيا']]],
        'Najran' => ['iso' => 'SA-10', 'en' => 'Najran', 'ar' => 'منطقة نجران', 'cities' => [['Najran', 'نجران'], ['Sharurah', 'شرورة']]],
        'Al-Bahah' => ['iso' => 'SA-11', 'en' => 'Al-Bahah', 'ar' => 'منطقة الباحة', 'cities' => [['Al Bahah', 'الباحة']]],
        'Al-Jawf' => ['iso' => 'SA-12', 'en' => 'Al-Jawf', 'ar' => 'منطقة الجوف', 'cities' => [['Sakaka', 'سكاكا'], ['Dumat Al Jandal', 'دومة الجندل'], ['Qurayyat', 'القريات']]],
        'Asir' => ['iso' => 'SA-14', 'en' => 'Asir', 'ar' => 'منطقة عسير', 'cities' => [['Abha', 'أبها'], ['Khamis Mushait', 'خميس مشيط'], ['Bisha', 'بيشة']]],
    ];

    /**
     * Common map spellings of city names mapped to the names customers know.
     *
     * @var array<string, string>
     */
    public const CITY_ALIASES = [
        'al jubayl' => 'Jubail',
        'jubayl' => 'Jubail',
        'ad dammam' => 'Dammam',
        'al khubar' => 'Al Khobar',
        'khobar' => 'Al Khobar',
        'az zahran' => 'Dhahran',
        'ar riyad' => 'Riyadh',
        'riyad' => 'Riyadh',
        'jiddah' => 'Jeddah',
        'makkah al mukarramah' => 'Makkah',
        'mecca' => 'Makkah',
        'al madinah al munawwarah' => 'Madinah',
        'medina' => 'Madinah',
        'al hufuf' => 'Al Ahsa',
        'hofuf' => 'Al Ahsa',
        'ra\'s tannurah' => 'Ras Tanura',
        'al qatif' => 'Qatif',
        'buraidah' => 'Buraydah',
        'ta\'if' => 'Taif',
        'at taif' => 'Taif',
    ];

    /**
     * Familiar spelling of a city name (only changes English names found in CITY_ALIASES).
     */
    public static function normaliseCity(?string $city): ?string
    {
        if ($city === null) {
            return null;
        }

        return self::CITY_ALIASES[mb_strtolower(trim($city))] ?? $city;
    }

    /**
     * All region codes.
     *
     * @return array<int, string>
     */
    public static function codes(): array
    {
        return array_keys(self::REGIONS);
    }

    /**
     * Region code for an ISO 3166-2 code such as "SA-04", or null.
     */
    public static function fromIso(?string $iso): ?string
    {
        foreach (self::REGIONS as $code => $region) {
            if ($region['iso'] === $iso) {
                return $code;
            }
        }

        return null;
    }

    /**
     * Region code for a region name as map services write it ("Riyadh Province", "منطقة الرياض"), or null.
     */
    public static function fromName(?string $name): ?string
    {
        $squash = function (string $value): string {
            $value = mb_strtolower(trim($value));

            $value = str_replace(['المنطقة', 'منطقة', 'province', 'region', "'", '’'], '', $value);

            $value = preg_replace('/\bal[\s-]+/u', '', $value);

            return preg_replace('/[^\p{L}]+/u', '', $value);
        };

        $wanted = $squash((string) $name);

        if ($wanted === '') {
            return null;
        }

        foreach (self::REGIONS as $code => $region) {
            if (in_array($wanted, [$squash($code), $squash($region['en']), $squash($region['ar'])], true)) {
                return $code;
            }
        }

        return null;
    }

    /**
     * Region name in the given locale.
     */
    public static function name(string $code, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return self::REGIONS[$code][$locale === 'ar' ? 'ar' : 'en'] ?? $code;
    }
}
