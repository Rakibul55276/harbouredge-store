{{-- "Suggested for you" on the home page, kept just below the banner and the trust strip. --}}
<div
    id="he-suggestions"
    class="he-suggestions"
>
    <x-shop::products.carousel
        :title="trans('shop::app.harbouredge.suggestions.title')"
        :src="route('shop.harbouredge.suggestions')"
        aria-label="{{ trans('shop::app.harbouredge.suggestions.title') }}"
    />
</div>

@pushOnce('scripts')
    <script>
        (function () {
            const place = () => {
                const row = document.getElementById('he-suggestions');

                const main = document.getElementById('main');

                if (! row || ! main || row.parentElement === main || ! main.firstElementChild) {
                    return;
                }

                const strip = main.querySelector(':scope > .he-strip');

                (strip || main.firstElementChild).after(row);
            };

            window.addEventListener('load', () => {
                place();

                const app = document.getElementById('app');

                if (app) {
                    new MutationObserver(place).observe(app, { childList: true });
                }
            });
        })();
    </script>
@endPushOnce
