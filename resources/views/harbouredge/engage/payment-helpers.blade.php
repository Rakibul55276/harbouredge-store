@php
    $heBank = app(\App\Checkout\BankDetails::class)->get();
    $heCustomer = auth()->guard('customer')->user();
    $heWallet = $heCustomer ? app(\App\Wallet\Wallet::class)->balance($heCustomer->id) : 0;
@endphp

<v-he-payment-helpers></v-he-payment-helpers>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-he-payment-helpers-template"
    >
        <div>
            <p
                class="mt-4 flex items-center gap-2 rounded-xl px-4 py-3 text-sm"
                style="background: #FFF8E1; color: #7A5B00;"
                v-if="walletBalance > 0 && ! walletOffered"
            >
                <span class="icon-dollar-sign text-lg" aria-hidden="true"></span>
                <span v-text="walletText"></span>
            </p>

            <button
                type="button"
                class="mt-4 text-sm font-semibold underline"
                v-if="bankSelected"
                @click="open = true"
            >
                @lang('shop::app.harbouredge.bank-transfer.show-details')
            </button>

            <div
                class="fixed inset-0 flex items-center justify-center p-4"
                style="z-index: 10000; background: rgba(20, 22, 31, .55);"
                v-if="open"
                @click.self="open = false"
                role="dialog"
                aria-modal="true"
                aria-labelledby="he-bank-title"
            >
                <div
                    class="rounded-2xl bg-white p-6 shadow-2xl"
                    style="width: 100%; max-width: 440px;"
                >
                    <div class="flex items-center gap-3">
                        <span
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-xl"
                            style="background: #FFC72C; color: #14161F;"
                            aria-hidden="true"
                        >&#127974;</span>

                        <p
                            id="he-bank-title"
                            class="text-lg font-semibold"
                        >
                            @lang('shop::app.harbouredge.bank-transfer.popup-title')
                        </p>
                    </div>

                    <p class="mt-3 text-sm text-zinc-600">
                        @lang('shop::app.harbouredge.bank-transfer.popup-intro')
                    </p>

                    <template v-if="bank && bank.iban">
                        <dl
                            class="mt-4 grid gap-3 rounded-xl p-4 text-sm"
                            style="background: #F4F4F5;"
                        >
                            <div v-if="bank.bank_name">
                                <dt class="text-zinc-500">@lang('shop::app.harbouredge.bank-transfer.bank')</dt>
                                <dd class="font-semibold" v-text="bank.bank_name"></dd>
                            </div>

                            <div v-if="bank.account_name">
                                <dt class="text-zinc-500">@lang('shop::app.harbouredge.bank-transfer.account-name')</dt>
                                <dd class="font-semibold" v-text="bank.account_name"></dd>
                            </div>

                            <div>
                                <dt class="text-zinc-500">@lang('shop::app.harbouredge.bank-transfer.iban')</dt>
                                <dd class="flex items-center justify-between gap-3">
                                    <span
                                        class="text-base font-semibold"
                                        style="font-family: ui-monospace, monospace; letter-spacing: .02em;"
                                        dir="ltr"
                                        v-text="bank.iban_display"
                                    ></span>

                                    <button
                                        type="button"
                                        class="shrink-0 rounded-full px-4 py-1.5 text-sm font-semibold"
                                        style="background: #14161F; color: #FFC72C;"
                                        @click="copy(bank.iban)"
                                        v-text="copied ? labels.copied : labels.copy"
                                    ></button>
                                </dd>
                            </div>
                        </dl>

                        <p
                            class="mt-3 text-sm text-zinc-600"
                            v-if="bank.instructions"
                            v-text="bank.instructions"
                        ></p>
                    </template>

                    <p
                        class="mt-4 whitespace-pre-line rounded-xl p-4 text-sm font-medium"
                        style="background: #F4F4F5;"
                        dir="auto"
                        v-else-if="bank && bank.details"
                        v-text="bank.details"
                    ></p>

                    <p
                        class="mt-4 text-sm text-zinc-600"
                        v-else
                    >
                        @lang('shop::app.harbouredge.bank-transfer.not-set')
                    </p>

                    <button
                        type="button"
                        class="primary-button mt-5 w-full justify-center py-3"
                        @click="open = false"
                    >
                        @lang('shop::app.harbouredge.bank-transfer.got-it')
                    </button>
                </div>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-he-payment-helpers', {
            template: '#v-he-payment-helpers-template',

            data() {
                return {
                    bank: @json($heBank),
                    walletBalance: {{ (float) $heWallet }},
                    walletText: @json(trans('shop::app.harbouredge.wallet.checkout-short', ['balance' => core()->formatBasePrice($heWallet)])),
                    walletOffered: false,
                    bankSelected: false,
                    open: false,
                    copied: false,
                    labels: @json(['copy' => trans('shop::app.harbouredge.bank-transfer.copy'), 'copied' => trans('shop::app.harbouredge.bank-transfer.copied')]),
                };
            },

            mounted() {
                this.onChange = (event) => {
                    if (event.target?.name !== 'payment[method]') {
                        return;
                    }

                    this.bankSelected = event.target.id === 'moneytransfer';

                    if (this.bankSelected) {
                        this.open = true;
                    }
                };

                document.addEventListener('change', this.onChange);

                this.observer = new MutationObserver(() => {
                    const wallet = document.getElementById('wallet');

                    this.walletOffered = !! wallet;

                    if (wallet && wallet !== this.checkedWallet) {
                        this.checkedWallet = wallet;

                        this.checkWallet(wallet);
                    }
                });

                this.observer.observe(document.body, { childList: true, subtree: true });

                this.walletOffered = !! document.getElementById('wallet');
            },

            beforeUnmount() {
                document.removeEventListener('change', this.onChange);

                this.observer?.disconnect();
            },

            methods: {
                checkWallet(wallet) {
                    this.$axios.get(@json(route('shop.harbouredge.checkout.wallet-status')))
                        .then(({ data }) => {
                            const enough = data?.data?.enough;
                            const card = wallet.parentElement;

                            wallet.disabled = ! enough;

                            if (card) {
                                card.style.opacity = enough ? '' : '0.55';
                                card.style.cursor = enough ? '' : 'not-allowed';
                                card.style.pointerEvents = enough ? '' : 'none';
                                card.title = enough ? '' : @json(trans('shop::app.harbouredge.wallet.disabled-title'));
                            }

                            if (! enough && wallet.checked) {
                                wallet.checked = false;
                            }
                        })
                        .catch(() => {});
                },

                copy(text) {
                    const done = () => {
                        this.copied = true;

                        setTimeout(() => this.copied = false, 2000);
                    };

                    if (navigator.clipboard?.writeText) {
                        navigator.clipboard.writeText(text).then(done).catch(() => this.fallbackCopy(text, done));
                    } else {
                        this.fallbackCopy(text, done);
                    }
                },

                fallbackCopy(text, done) {
                    const field = document.createElement('textarea');

                    field.value = text;
                    field.style.position = 'fixed';
                    field.style.opacity = '0';
                    document.body.appendChild(field);
                    field.select();
                    document.execCommand('copy');
                    field.remove();
                    done();
                },
            },
        });
    </script>
@endPushOnce
