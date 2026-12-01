@php
    $baseImage = product_image()->getProductBaseImage($product);

    $viewedProduct = [
        'id' => $product->id,
        'name' => $product->name,
        'url' => route('shop.product_or_category.index', $product->url_key),
        'image' => $baseImage['medium_image_url'] ?? $baseImage['small_image_url'] ?? null,
    ];
@endphp

<v-recently-viewed :current='@json($viewedProduct)'></v-recently-viewed>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-recently-viewed-template"
    >
        <div
            class="container mt-14 px-[60px] max-lg:px-8 max-md:mt-8 max-sm:px-4"
            v-if="items.length"
        >
            <h2 class="text-2xl font-medium max-sm:text-lg">
                @lang('shop::app.harbouredge.engage.recently-viewed.title')
            </h2>

            <div
                class="mt-6 flex gap-4 overflow-x-auto pb-3"
                style="scrollbar-width: thin;"
            >
                <a
                    v-for="item in items"
                    :key="item.id"
                    :href="item.url"
                    class="block shrink-0 rounded-xl border border-zinc-200"
                    style="width: 170px;"
                >
                    <img
                        v-if="item.image"
                        :src="item.image"
                        :alt="item.name"
                        loading="lazy"
                        class="rounded-xl"
                        style="width: 100%; height: 170px; object-fit: contain; background: #F4F4F5;"
                    >

                    <p
                        class="p-3 text-sm font-medium"
                        style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;"
                        v-text="item.name"
                    ></p>
                </a>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-recently-viewed', {
            template: '#v-recently-viewed-template',

            props: ['current'],

            data() {
                return {
                    items: [],
                };
            },

            mounted() {
                const key = 'he_recently_viewed';

                const limit = {{ (int) config('harbouredge.recently_viewed') }};

                let stored = [];

                try {
                    stored = JSON.parse(localStorage.getItem(key) || '[]');
                } catch (e) {}

                if (! Array.isArray(stored)) {
                    stored = [];
                }

                stored = stored.filter((item) => item && item.id !== this.current.id);

                this.items = stored.slice(0, limit);

                try {
                    localStorage.setItem(key, JSON.stringify([this.current, ...stored].slice(0, limit)));
                } catch (e) {}
            },
        });
    </script>
@endPushOnce
