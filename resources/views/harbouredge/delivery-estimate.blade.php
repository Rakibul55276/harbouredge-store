<v-delivery-estimate class="{{ $class ?? '' }}"></v-delivery-estimate>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-delivery-estimate-template"
    >
        <div class="max-w-[470px] rounded-xl border border-zinc-200 px-4 py-3 text-sm">
            <div class="flex flex-wrap items-center gap-2">
                <span class="icon-truck text-xl" style="color: #0F1B2D;"></span>

                <label
                    class="font-medium"
                    for="he-delivery-region"
                >
                    @lang('shop::app.harbouredge.shipping.estimate-to')
                </label>

                <select
                    id="he-delivery-region"
                    class="rounded-md border border-zinc-300 bg-white px-2 py-1 text-sm"
                    v-model="region"
                    @change="remember"
                >
                    <option value="">@lang('shop::app.harbouredge.shipping.select-region')</option>

                    @foreach (\App\Shipping\Saudi\SaudiRegions::REGIONS as $code => $saudiRegion)
                        <option value="{{ $code }}">{{ app()->getLocale() === 'ar' ? $saudiRegion['ar'] : $saudiRegion['en'] }}</option>
                    @endforeach
                </select>

                <button
                    type="button"
                    class="flex items-center gap-1 text-sm underline disabled:opacity-60"
                    style="color: #0F1B2D;"
                    :disabled="locating"
                    @click="detect"
                >
                    <span class="icon-location"></span>

                    @lang('shop::app.harbouredge.shipping.detect')
                </button>
            </div>

            <p
                class="mt-2 font-semibold"
                v-if="quote"
            >
                <template v-if="quote.free">
                    @{{ trans.free.replace(':days', quote.days) }}
                </template>

                <template v-else>
                    @{{ trans.line.replace(':price', quote.formatted_rate).replace(':days', quote.days) }}
                </template>
            </p>

            <p
                class="mt-1 text-red-600"
                v-if="message"
                v-text="message"
            ></p>

            <p
                class="mt-1 text-zinc-500"
                v-if="quote && quote.free_threshold > 0 && ! quote.free"
            >
                @{{ trans.freeFrom.replace(':amount', quote.formatted_free_threshold) }}
            </p>

            <p class="mt-1 text-zinc-500">
                @lang('shop::app.harbouredge.shipping.estimate-pickup')
            </p>
        </div>
    </script>

    <script type="module">
        app.component('v-delivery-estimate', {
            template: '#v-delivery-estimate-template',

            data() {
                let saved = '';

                try {
                    saved = localStorage.getItem('he_delivery_region') || '';
                } catch (e) {}

                return {
                    region: saved,
                    quotes: {},
                    locating: false,
                    message: '',
                    trans: {
                        line: @json(trans('shop::app.harbouredge.shipping.estimate-line')),
                        free: @json(trans('shop::app.harbouredge.shipping.estimate-free')),
                        freeFrom: @json(trans('shop::app.harbouredge.shipping.estimate-free-from')),
                        failed: @json(trans('shop::app.harbouredge.shipping.locate-failed')),
                        denied: @json(trans('shop::app.harbouredge.shipping.locate-denied')),
                    },
                };
            },

            computed: {
                quote() {
                    return this.quotes[this.region] || null;
                },
            },

            mounted() {
                this.loadQuotes();

                this.$emitter.on('update-mini-cart', () => this.loadQuotes());
            },

            methods: {
                loadQuotes() {
                    this.$axios.get("{{ route('harbouredge.location.quotes') }}")
                        .then(response => this.quotes = response.data.data)
                        .catch(() => {});
                },

                remember() {
                    this.message = '';

                    try {
                        localStorage.setItem('he_delivery_region', this.region);
                    } catch (e) {}
                },

                detect() {
                    if (! navigator.geolocation) {
                        this.message = this.trans.failed;

                        return;
                    }

                    this.locating = true;

                    navigator.geolocation.getCurrentPosition(
                        position => {
                            this.$axios.get("{{ route('harbouredge.location.reverse') }}", {
                                params: { lat: position.coords.latitude, lng: position.coords.longitude },
                            })
                                .then(response => {
                                    if (response.data.state) {
                                        this.region = response.data.state;

                                        this.remember();
                                    }
                                })
                                .catch(error => this.message = error.response?.data?.message || this.trans.failed)
                                .finally(() => this.locating = false);
                        },
                        () => {
                            this.locating = false;

                            this.message = this.trans.denied;
                        },
                        { timeout: 15000, maximumAge: 300000 }
                    );
                },
            },
        });
    </script>
@endPushOnce
