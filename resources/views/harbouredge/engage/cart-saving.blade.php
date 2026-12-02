@include('harbouredge.engage.savings-store')

<v-he-cart-saving></v-he-cart-saving>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-he-cart-saving-template"
    >
        <div
            class="flex justify-between rounded-lg px-3 py-2 text-right"
            style="background: #F0FDF4; color: #15803D;"
            v-if="total > 0"
        >
            <p class="text-base font-semibold max-md:text-sm">
                @lang('shop::app.harbouredge.engage.savings.total')
            </p>

            <p
                class="text-base font-semibold max-md:text-sm"
                v-text="formatted"
            ></p>
        </div>
    </script>

    <script type="module">
        app.component('v-he-cart-saving', {
            template: '#v-he-cart-saving-template',

            data() {
                return {
                    total: 0,
                    formatted: '',
                };
            },

            mounted() {
                this.unsubscribe = window.heSavings.subscribe((data) => {
                    this.total = data.total || 0;

                    this.formatted = data.formatted_total || '';
                });

                window.heSavings.load();

                this.$emitter.on('update-mini-cart', () => window.heSavings.load());

                this.$emitter.on('add-flash', () => window.heSavings.load());
            },

            beforeUnmount() {
                this.unsubscribe && this.unsubscribe();
            },
        });
    </script>
@endPushOnce
