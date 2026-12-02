@include('harbouredge.engage.savings-store')

<v-he-item-saving :item-id="item.id"></v-he-item-saving>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-he-item-saving-template"
    >
        <p
            class="mt-1 flex flex-wrap items-center gap-2 text-sm"
            v-if="saving"
        >
            <bdi
                class="text-zinc-500"
                style="text-decoration: line-through;"
                v-text="saving.formatted_regular_price"
            ></bdi>

            <span
                class="rounded-full px-2 font-semibold"
                style="background: #DCFCE7; color: #15803D;"
                v-html="trans.replace(':amount', '<bdi>' + saving.formatted_saving + '</bdi>').replace(':percent', '<bdi>' + saving.percent + '%</bdi>')"
            ></span>
        </p>
    </script>

    <script type="module">
        app.component('v-he-item-saving', {
            template: '#v-he-item-saving-template',

            props: ['itemId'],

            data() {
                return {
                    saving: null,
                    trans: @json(trans('shop::app.harbouredge.engage.savings.item')),
                };
            },

            mounted() {
                this.unsubscribe = window.heSavings.subscribe((data) => {
                    this.saving = (data.items || {})[this.itemId] || null;
                });

                window.heSavings.load();

                this.$emitter.on('update-mini-cart', () => window.heSavings.load());
            },

            beforeUnmount() {
                this.unsubscribe && this.unsubscribe();
            },
        });
    </script>
@endPushOnce
