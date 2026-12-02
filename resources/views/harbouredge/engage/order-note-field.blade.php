<v-he-order-note></v-he-order-note>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-he-order-note-template"
    >
        <div class="mt-6 rounded-xl border border-zinc-200 p-4">
            <label
                for="he-order-note"
                class="block text-base font-medium"
            >
                @lang('shop::app.harbouredge.order-note.label')
                <span class="text-sm font-normal text-zinc-500">@lang('shop::app.harbouredge.order-note.optional')</span>
            </label>

            <textarea
                id="he-order-note"
                class="mt-2 w-full rounded-lg border border-zinc-200 px-4 py-3 text-sm"
                rows="3"
                maxlength="{{ \App\Checkout\OrderNotes::MAX_LENGTH }}"
                placeholder="@lang('shop::app.harbouredge.order-note.placeholder')"
                v-model="note"
                @input="queueSave"
                @blur="save"
            ></textarea>

            <p class="mt-1 flex justify-between text-xs text-zinc-500">
                <span v-text="status"></span>
                <span v-text="note.length + ' / {{ \App\Checkout\OrderNotes::MAX_LENGTH }}'"></span>
            </p>
        </div>
    </script>

    <script type="module">
        app.component('v-he-order-note', {
            template: '#v-he-order-note-template',

            data() {
                return {
                    note: @json(app(\App\Checkout\OrderNotes::class)->forCart((int) (\Webkul\Checkout\Facades\Cart::getCart()?->id)) ?? ''),
                    saved: @json(app(\App\Checkout\OrderNotes::class)->forCart((int) (\Webkul\Checkout\Facades\Cart::getCart()?->id)) ?? ''),
                    status: '',
                    timer: null,
                };
            },

            methods: {
                queueSave() {
                    clearTimeout(this.timer);

                    this.status = '';

                    this.timer = setTimeout(() => this.save(), 800);
                },

                save() {
                    clearTimeout(this.timer);

                    if (this.note === this.saved) {
                        return;
                    }

                    const note = this.note;

                    this.$axios.post("{{ route('harbouredge.checkout.note') }}", { note })
                        .then(() => {
                            this.saved = note;

                            this.status = @json(trans('shop::app.harbouredge.order-note.saved'));
                        })
                        .catch(() => {
                            this.status = @json(trans('shop::app.harbouredge.order-note.not-saved'));
                        });
                },
            },
        });
    </script>
@endPushOnce
