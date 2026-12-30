{{-- "Suggested for you" on the home page, moved just below the first banner once the page has loaded. --}}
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
        window.addEventListener('load', () => {
            const row = document.getElementById('he-suggestions');

            const main = document.getElementById('main');

            const first = main ? main.firstElementChild : null;

            if (row && first) {
                first.after(row);
            }
        });
    </script>
@endPushOnce
