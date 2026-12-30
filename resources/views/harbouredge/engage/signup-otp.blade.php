@php
    $otp = app(\App\Otp\Otp::class);

    $otpEnabled = $otp->enabled();

    $otpChannel = $otp->channel();
@endphp

<x-shop::form.control-group>
    <x-shop::form.control-group.label @class(['required' => $otpEnabled])>
        @lang('shop::app.harbouredge.otp.phone')
    </x-shop::form.control-group.label>

    <x-shop::form.control-group.control
        type="text"
        class="px-6 py-4 max-md:py-3 max-sm:py-2"
        name="phone"
        :rules="$otpEnabled && $otpChannel === 'sms' ? 'required' : ''"
        :value="old('phone')"
        :label="trans('shop::app.harbouredge.otp.phone')"
        placeholder="05XXXXXXXX"
        :aria-label="trans('shop::app.harbouredge.otp.phone')"
        inputmode="tel"
        autocomplete="tel"
    />

    <x-shop::form.control-group.error control-name="phone" />
</x-shop::form.control-group>

@if ($otpEnabled)
    <v-he-signup-otp></v-he-signup-otp>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-he-signup-otp-template"
        >
            <div class="mb-4">
                <label class="required mb-2.5 block text-base font-medium text-gray-800 max-sm:text-sm">
                    @lang('shop::app.harbouredge.otp.code-label')
                </label>

                <div class="flex gap-3 max-sm:flex-col">
                    <input
                        type="text"
                        name="otp_code"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        maxlength="6"
                        required
                        class="w-full rounded-lg border px-6 py-4 text-base font-normal text-gray-600 transition-all hover:border-gray-400 focus:border-gray-400 max-md:py-3 max-sm:py-2"
                        placeholder="••••••"
                        value="{{ old('otp_code') }}"
                    >

                    <button
                        type="button"
                        class="secondary-button whitespace-nowrap px-6 py-4 max-md:py-3 max-sm:py-2"
                        :disabled="sending || wait > 0"
                        @click="send"
                    >
                        <span v-if="wait > 0">@lang('shop::app.harbouredge.otp.resend-in') @{{ wait }}s</span>
                        <span v-else-if="sent">@lang('shop::app.harbouredge.otp.resend')</span>
                        <span v-else>@lang('shop::app.harbouredge.otp.send')</span>
                    </button>
                </div>

                <p
                    class="mt-2 text-sm"
                    :class="error ? 'text-red-500' : 'text-green-700'"
                    v-if="note"
                >
                    @{{ note }}
                </p>

                @error('otp_code')
                    <p
                        class="mt-1 text-xs italic text-red-500"
                        v-pre
                    >
                        {{ $message }}
                    </p>
                @enderror

                <p class="mt-2 text-xs text-zinc-500">
                    @lang($otpChannel === 'email' ? 'shop::app.harbouredge.otp.help-email' : 'shop::app.harbouredge.otp.help-sms')
                </p>
            </div>
        </script>

        <script type="module">
            app.component('v-he-signup-otp', {
                template: '#v-he-signup-otp-template',

                data() {
                    return {
                        sending: false,
                        sent: false,
                        wait: 0,
                        note: '',
                        error: false,
                        timer: null,
                    };
                },

                beforeUnmount() {
                    clearInterval(this.timer);
                },

                methods: {
                    send() {
                        const form = this.$el.closest('form');

                        const payload = {
                            phone: form?.querySelector('input[name="phone"]')?.value || '',
                            email: form?.querySelector('input[name="email"]')?.value || '',
                        };

                        this.sending = true;

                        this.$axios.post(@json(route('shop.harbouredge.otp.send')), payload)
                            .then(({ data }) => {
                                this.sent = true;
                                this.error = false;
                                this.note = data.message;
                                this.countdown(data.data?.resend_seconds || 60);
                            })
                            .catch((error) => {
                                this.error = true;
                                this.note = error.response?.data?.message || @json(trans('shop::app.harbouredge.otp.send-failed'));
                            })
                            .finally(() => {
                                this.sending = false;
                            });
                    },

                    countdown(seconds) {
                        clearInterval(this.timer);

                        this.wait = seconds;

                        this.timer = setInterval(() => {
                            this.wait = Math.max(0, this.wait - 1);

                            if (! this.wait) {
                                clearInterval(this.timer);
                            }
                        }, 1000);
                    },
                },
            });
        </script>
    @endPushOnce
@endif
