<v-free-delivery-bar class="{{ $class ?? '' }}"></v-free-delivery-bar>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-free-delivery-bar-template"
    >
        <div
            class="rounded-xl border border-zinc-200 px-4 py-3 text-sm"
            v-if="progress && progress.enabled && progress.percent > 0"
        >
            <p
                class="font-semibold"
                style="color: #15803D;"
                v-if="progress.reached"
            >
                @lang('shop::app.harbouredge.engage.free-delivery.reached')
            </p>

            <p
                class="font-medium"
                v-else
                v-html="trans.remaining.replace(':amount', '<b>' + progress.formatted_remaining + '</b>')"
            ></p>

            <div
                class="mt-2 w-full overflow-hidden rounded-full"
                style="height: 8px; background: #E4E4E7;"
                role="progressbar"
                :aria-valuenow="progress.percent"
                aria-valuemin="0"
                aria-valuemax="100"
            >
                <div
                    class="h-full rounded-full"
                    :style="{ width: progress.percent + '%', background: progress.reached ? '#16A34A' : '#F59E0B', transition: 'width .4s' }"
                ></div>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-free-delivery-bar', {
            template: '#v-free-delivery-bar-template',

            data() {
                return {
                    progress: null,
                    trans: {
                        remaining: @json(trans('shop::app.harbouredge.engage.free-delivery.remaining')),
                    },
                };
            },

            mounted() {
                this.load();

                this.$emitter.on('update-mini-cart', () => this.load());

                this.$emitter.on('add-flash', () => this.load());
            },

            methods: {
                load() {
                    this.$axios.get("{{ route('harbouredge.location.quotes') }}")
                        .then((response) => {
                            this.progress = response.data.free_delivery || null;
                        })
                        .catch(() => {});
                },
            },
        });
    </script>
@endPushOnce
