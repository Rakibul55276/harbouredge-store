@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-checkout-address-form-template"
    >
        <div class="mt-2 max-md:mt-3">
            <div class="mb-4 flex flex-wrap items-center gap-3 rounded-xl border px-4 py-3" style="border-color: #FFAE0B; background-color: #FFF8E6;">
                <button
                    type="button"
                    class="flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold text-white disabled:opacity-60"
                    style="background-color: #0F1B2D;"
                    :disabled="locating"
                    @click="useMyLocation"
                >
                    <span class="icon-location text-lg"></span>

                    <span v-if="locating">@lang('shop::app.harbouredge.shipping.locating')</span>

                    <span v-else>@lang('shop::app.harbouredge.shipping.use-location')</span>
                </button>

                <span
                    class="text-sm"
                    :class="locationError ? 'text-red-600' : 'text-zinc-600'"
                    v-text="locationMessage || '@lang('shop::app.harbouredge.shipping.saudi-only-note')'"
                ></span>
            </div>

            <div
                v-if="savedLocations.length"
                class="mb-4"
            >
                <p class="mb-2 text-sm font-medium text-zinc-700">@lang('shop::app.harbouredge.location.saved-title')</p>

                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        v-for="saved in savedLocations"
                        :key="saved.id"
                        class="flex items-center gap-1.5 rounded-full border border-zinc-300 px-3 py-1.5 text-sm hover:border-navyBlue"
                        @click="useSavedLocation(saved)"
                    >
                        <span class="icon-location text-base"></span>

                        <span v-text="saved.label"></span>
                    </button>
                </div>
            </div>

            <div class="mb-4 rounded-xl border border-zinc-200 px-4 py-3">
                <p class="mb-2 text-sm font-medium text-zinc-700">@lang('shop::app.harbouredge.location.national')</p>

                <div class="grid grid-cols-3 gap-3 max-sm:grid-cols-1">
                    <div class="flex gap-2">
                        <input
                            type="text"
                            v-model="national.short_address"
                            maxlength="8"
                            class="w-full rounded-lg border px-3 py-2.5 text-sm uppercase"
                            placeholder="@lang('shop::app.harbouredge.location.short-hint')"
                            aria-label="@lang('shop::app.harbouredge.location.short')"
                            @change="saveNational"
                        >

                        <button
                            type="button"
                            class="secondary-button px-3 py-2 text-sm"
                            :disabled="findingShort"
                            @click="findShortAddress"
                        >
                            @lang('shop::app.harbouredge.location.find')
                        </button>
                    </div>

                    <input
                        type="text"
                        v-model="national.building_number"
                        inputmode="numeric"
                        maxlength="4"
                        class="w-full rounded-lg border px-3 py-2.5 text-sm"
                        placeholder="@lang('shop::app.harbouredge.location.building')"
                        aria-label="@lang('shop::app.harbouredge.location.building')"
                        @change="saveNational"
                    >

                    <input
                        type="text"
                        v-model="national.additional_number"
                        inputmode="numeric"
                        maxlength="4"
                        class="w-full rounded-lg border px-3 py-2.5 text-sm"
                        placeholder="@lang('shop::app.harbouredge.location.additional')"
                        aria-label="@lang('shop::app.harbouredge.location.additional')"
                        @change="saveNational"
                    >
                </div>
            </div>

            <div
                v-if="mapOpen"
                style="position: fixed; inset: 0; z-index: 10000; background: rgba(15, 27, 45, 0.6); display: flex; align-items: center; justify-content: center; padding: 16px;"
            >
                <div style="width: 100%; max-width: 560px; background: #fff; border-radius: 16px; overflow: hidden;">
                    <div style="padding: 14px 16px;">
                        <p class="text-lg font-semibold text-navyBlue">@lang('shop::app.harbouredge.location.title')</p>

                        <p class="mt-1 text-sm text-zinc-600">@lang('shop::app.harbouredge.location.drag')</p>

                        <p
                            class="mt-1 text-sm font-medium"
                            :style="{ color: gpsAccuracy > 50 ? '#B45309' : '#047857' }"
                            v-text="accuracyText"
                        ></p>
                    </div>

                    <div style="position: relative; height: 380px;">
                        <div
                            ref="mapCanvas"
                            style="position: absolute; inset: 0;"
                        ></div>

                        <svg
                            width="38"
                            height="50"
                            viewBox="0 0 38 50"
                            style="position: absolute; left: 50%; top: 50%; transform: translate(-50%, -100%); pointer-events: none;"
                            aria-hidden="true"
                        >
                            <path d="M19 0C8.5 0 0 8.5 0 19c0 14.3 19 31 19 31s19-16.7 19-31C38 8.5 29.5 0 19 0z" fill="#0F1B2D"/>
                            <circle cx="19" cy="19" r="8" fill="#FFAE0B"/>
                        </svg>
                    </div>

                    <div style="display: flex; flex-wrap: wrap; gap: 8px; justify-content: space-between; padding: 12px 16px;">
                        <button
                            type="button"
                            class="text-sm font-medium text-navyBlue underline"
                            @click="recentreMap"
                        >
                            @lang('shop::app.harbouredge.location.my-spot')
                        </button>

                        <div style="display: flex; gap: 8px;">
                            <button
                                type="button"
                                class="secondary-button px-5 py-2.5"
                                @click="mapOpen = false"
                            >
                                @lang('shop::app.harbouredge.location.cancel')
                            </button>

                            <button
                                type="button"
                                class="primary-button px-5 py-2.5"
                                @click="confirmMapPin"
                            >
                                @lang('shop::app.harbouredge.location.confirm')
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <x-shop::form.control-group class="hidden">
                <x-shop::form.control-group.control
                    type="text"
                    ::name="controlName + '.id'"
                    ::value="address.id"
                />
            </x-shop::form.control-group>

            <!-- Company Name -->
            <x-shop::form.control-group>
                <x-shop::form.control-group.label>
                    @lang('shop::app.checkout.onepage.address.company-name')
                </x-shop::form.control-group.label>

                <x-shop::form.control-group.control
                    type="text"
                    ::name="controlName + '.company_name'"
                    ::value="address.company_name"
                    :placeholder="trans('shop::app.checkout.onepage.address.company-name')"
                />
            </x-shop::form.control-group>

            {!! view_render_event('bagisto.shop.checkout.onepage.address.form.company_name.after') !!}

            <!-- First Name -->
            <div class="grid grid-cols-2 gap-x-5 max-md:grid-cols-1">
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="required !mt-0">
                        @lang('shop::app.checkout.onepage.address.first-name')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.first_name'"
                        ::value="address.first_name"
                        rules="required"
                        :label="trans('shop::app.checkout.onepage.address.first-name')"
                        :placeholder="trans('shop::app.checkout.onepage.address.first-name')"
                    />

                    <x-shop::form.control-group.error ::name="controlName + '.first_name'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.first_name.after') !!}

                <!-- Last Name -->
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="required !mt-0">
                        @lang('shop::app.checkout.onepage.address.last-name')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.last_name'"
                        ::value="address.last_name"
                        rules="required"
                        :label="trans('shop::app.checkout.onepage.address.last-name')"
                        :placeholder="trans('shop::app.checkout.onepage.address.last-name')"
                    />

                    <x-shop::form.control-group.error ::name="controlName + '.last_name'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.last_name.after') !!}
            </div>

            <!-- Email -->
            <x-shop::form.control-group>
                <x-shop::form.control-group.label class="required !mt-0">
                    @lang('shop::app.checkout.onepage.address.email')
                </x-shop::form.control-group.label>

                <x-shop::form.control-group.control
                    type="email"
                    ::name="controlName + '.email'"
                    ::value="address.email"
                    rules="required|email"
                    :label="trans('shop::app.checkout.onepage.address.email')"
                    placeholder="email@example.com"
                />

                <x-shop::form.control-group.error ::name="controlName + '.email'" />
            </x-shop::form.control-group>

            {!! view_render_event('bagisto.shop.checkout.onepage.address.form.email.after') !!}

            <!-- Vat ID -->
            <template v-if="controlName=='billing'">
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label>
                        @lang('shop::app.checkout.onepage.address.vat-id')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.vat_id'"
                        ::value="address.vat_id"
                        :label="trans('shop::app.checkout.onepage.address.vat-id')"
                        :placeholder="trans('shop::app.checkout.onepage.address.vat-id')"
                    />

                    <x-shop::form.control-group.error ::name="controlName + '.vat_id'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.vat_id.after') !!}
            </template>

            <!-- Street Address -->
            <x-shop::form.control-group>
                <x-shop::form.control-group.label class="required !mt-0">
                    @lang('shop::app.checkout.onepage.address.street-address')
                </x-shop::form.control-group.label>

                <x-shop::form.control-group.control
                    type="text"
                    ::name="controlName + '.address.[0]'"
                    ::value="address.address[0]"
                    rules="required|address"
                    :label="trans('shop::app.checkout.onepage.address.street-address')"
                    :placeholder="trans('shop::app.checkout.onepage.address.street-address')"
                />

                <x-shop::form.control-group.error
                    class="mb-2"
                    ::name="controlName + '.address.[0]'"
                />

                @if (core()->getConfigData('customer.address.information.street_lines') > 1)
                    @for ($i = 1; $i < core()->getConfigData('customer.address.information.street_lines'); $i++)
                        <x-shop::form.control-group.control
                            type="text"
                            ::name="controlName + '.address.[{{ $i }}]'"
                            rules="address"
                            :label="trans('shop::app.checkout.onepage.address.street-address')"
                            :placeholder="trans('shop::app.checkout.onepage.address.street-address')"
                        />

                        <x-shop::form.control-group.error
                            class="mb-2"
                            ::name="controlName + '.address.[{{ $i }}]'"
                        />
                    @endfor
                @endif
            </x-shop::form.control-group>

            {!! view_render_event('bagisto.shop.checkout.onepage.address.form.address.after') !!}

            <div class="grid grid-cols-2 gap-x-5 max-md:grid-cols-1">
                <!-- Country -->
                <x-shop::form.control-group class="!mb-4">
                    <x-shop::form.control-group.label class="{{ core()->isCountryRequired() ? 'required' : '' }} !mt-0">
                        @lang('shop::app.checkout.onepage.address.country')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="select"
                        ::name="controlName + '.country'"
                        ::value="address.country"
                        v-model="selectedCountry"
                        rules="{{ core()->isCountryRequired() ? 'required' : '' }}"
                        :label="trans('shop::app.checkout.onepage.address.country')"
                        :placeholder="trans('shop::app.checkout.onepage.address.country')"
                        @change="selectedState = ''"
                    >
                        <option value="">
                            @lang('shop::app.checkout.onepage.address.select-country')
                        </option>

                        <option
                            v-for="country in countries"
                            :value="country.code"
                        >
                            @{{ country.code === 'SA' ? saudiName : country.name }}
                        </option>
                    </x-shop::form.control-group.control>

                    <x-shop::form.control-group.error ::name="controlName + '.country'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.country.after') !!}

                <!-- State -->
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="{{ core()->isStateRequired() ? 'required' : '' }} !mt-0">
                        @lang('shop::app.harbouredge.shipping.region')
                    </x-shop::form.control-group.label>

                    <template v-if="states">
                        <template v-if="haveStates">
                            <x-shop::form.control-group.control
                                type="select"
                                ::name="controlName + '.state'"
                                rules="{{ core()->isStateRequired() ? 'required' : '' }}"
                                ::value="address.state"
                                v-model="selectedState"
                                :label="trans('shop::app.checkout.onepage.address.state')"
                                :placeholder="trans('shop::app.checkout.onepage.address.state')"
                            >
                                <option value="">
                                    @lang('shop::app.harbouredge.shipping.select-region')
                                </option>

                                <option
                                    v-for='(state, index) in states[selectedCountry]'
                                    :value="state.code"
                                >
                                    @{{ regionNames[state.code] || state.default_name }}
                                </option>
                            </x-shop::form.control-group.control>
                        </template>

                        <template v-else>
                            <x-shop::form.control-group.control
                                type="text"
                                ::name="controlName + '.state'"
                                ::value="address.state"
                                v-model="selectedState"
                                rules="{{ core()->isStateRequired() ? 'required' : '' }}"
                                :label="trans('shop::app.checkout.onepage.address.state')"
                                :placeholder="trans('shop::app.checkout.onepage.address.state')"
                            />
                        </template>
                    </template>

                    <x-shop::form.control-group.error ::name="controlName + '.state'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.state.after') !!}
            </div>

            <div class="grid grid-cols-2 gap-x-5 max-md:grid-cols-1">
                <!-- City -->
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="required !mt-0">
                        @lang('shop::app.checkout.onepage.address.city')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.city'"
                        ::value="address.city"
                        rules="required"
                        list="he-saudi-cities"
                        autocomplete="address-level2"
                        :label="trans('shop::app.checkout.onepage.address.city')"
                        :placeholder="trans('shop::app.harbouredge.shipping.city-hint')"
                    />

                    <datalist id="he-saudi-cities">
                        @foreach (\App\Shipping\Saudi\SaudiRegions::REGIONS as $region)
                            @foreach ($region['cities'] as [$cityEn, $cityAr])
                                <option value="{{ app()->getLocale() === 'ar' ? $cityAr : $cityEn }}"></option>
                            @endforeach
                        @endforeach
                    </datalist>

                    <x-shop::form.control-group.error ::name="controlName + '.city'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.city.after') !!}

                <!-- Postcode -->
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="{{ core()->isPostCodeRequired() ? 'required' : '' }} !mt-0">
                        @lang('shop::app.checkout.onepage.address.postcode')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.postcode'"
                        ::value="address.postcode"
                        rules="required|digits:5"
                        inputmode="numeric"
                        maxlength="5"
                        autocomplete="postal-code"
                        :label="trans('shop::app.checkout.onepage.address.postcode')"
                        :placeholder="trans('shop::app.checkout.onepage.address.postcode')"
                    />

                    <x-shop::form.control-group.error ::name="controlName + '.postcode'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.postcode.after') !!}
            </div>

            <!-- Phone Number -->
            <x-shop::form.control-group>
                <x-shop::form.control-group.label class="required !mt-0">
                    @lang('shop::app.checkout.onepage.address.telephone')
                </x-shop::form.control-group.label>

                <x-shop::form.control-group.control
                    type="text"
                    ::name="controlName + '.phone'"
                    ::value="address.phone"
                    rules="required|sa_phone"
                    inputmode="tel"
                    autocomplete="tel"
                    placeholder="05XXXXXXXX"
                    :label="trans('shop::app.checkout.onepage.address.telephone')"
                />

                <x-shop::form.control-group.error ::name="controlName + '.phone'" />
            </x-shop::form.control-group>

            {!! view_render_event('bagisto.shop.checkout.onepage.address.form.phone.after') !!}
        </div>
    </script>

    <script type="module">
        defineRule('sa_phone', (value) => {
            if (! value) {
                return true;
            }

            const digits = String(value)
                .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d))
                .replace(/[\s\-()]/g, '');

            return /^(?:\+?966|0)5\d{8}$/.test(digits) || "@lang('shop::app.harbouredge.shipping.phone')";
        });

        app.component('v-checkout-address-form', {
            template: '#v-checkout-address-form-template',

            props: {
                controlName: {
                    type: String,
                    required: true,
                },

                address: {
                    type: Object,

                    default: () => ({
                        id: 0,
                        company_name: '',
                        first_name: '',
                        last_name: '',
                        email: '',
                        address: [],
                        country: '',
                        state: '',
                        city: '',
                        postcode: '',
                        phone: '',
                    }),
                },
            },

            data() {
                return {
                    selectedCountry: this.address.country || 'SA',

                    selectedState: this.address.state,

                    countries: [],

                    states: null,

                    locating: false,

                    regionNames: @json(collect(\App\Shipping\Saudi\SaudiRegions::REGIONS)->map(fn ($region) => app()->getLocale() === 'ar' ? $region['ar'] : $region['en'])),

                    saudiName: @json(app()->getLocale() === 'ar' ? 'المملكة العربية السعودية' : 'Saudi Arabia'),

                    locationMessage: '',

                    locationError: false,

                    mapOpen: false,

                    gps: null,

                    gpsAccuracy: 0,

                    national: { short_address: '', building_number: '', additional_number: '' },

                    findingShort: false,

                    savedLocations: [],

                    mapsKey: @json(trim((string) core()->getConfigData('sales.checkout.harbouredge_maps.browser_key'))),
                }
            },

            computed: {
                accuracyText() {
                    const meters = Math.round(this.gpsAccuracy);

                    return (meters > 50
                        ? @json(trans('shop::app.harbouredge.location.weak'))
                        : @json(trans('shop::app.harbouredge.location.accuracy'))
                    ).replace(':meters', meters);
                },

                haveStates() {
                    return !! this.states[this.selectedCountry]?.length;
                },
            },

            mounted() {
                this.getCountries();

                this.getStates();

                @auth('customer')
                    this.$axios.get("{{ route('harbouredge.checkout.saved-locations') }}")
                        .then(response => this.savedLocations = response.data.data || [])
                        .catch(() => {});
                @endauth
            },

            methods: {
                getCountries() {
                    this.$axios.get("{{ route('shop.api.core.countries') }}")
                        .then(response => {
                            this.countries = response.data.data.filter(country => country.code === 'SA');
                        })
                        .catch(() => {});
                },

                getStates() {
                    this.$axios.get("{{ route('shop.api.core.states') }}")
                        .then(response => {
                            this.states = response.data.data;
                        })
                        .catch(() => {});
                },

                useMyLocation() {
                    if (! navigator.geolocation) {
                        this.showLocationMessage("@lang('shop::app.harbouredge.shipping.locate-failed')", true);

                        return;
                    }

                    this.locating = true;

                    this.bestPosition()
                        .then(position => {
                            this.gps = { lat: position.coords.latitude, lng: position.coords.longitude };

                            this.gpsAccuracy = position.coords.accuracy || 0;

                            if (! this.mapsKey) {
                                return this.confirmLocation(this.gps.lat, this.gps.lng, false);
                            }

                            return this.openMap().catch(() => {
                                this.showLocationMessage(@json(trans('shop::app.harbouredge.location.map-failed')), false);

                                return this.confirmLocation(this.gps.lat, this.gps.lng, false);
                            });
                        })
                        .catch(() => {
                            this.showLocationMessage("@lang('shop::app.harbouredge.shipping.locate-denied')", true);
                        })
                        .finally(() => this.locating = false);
                },

                bestPosition() {
                    return new Promise((resolve, reject) => {
                        let best = null;

                        const finish = () => {
                            navigator.geolocation.clearWatch(watchId);

                            clearTimeout(timer);

                            best ? resolve(best) : reject();
                        };

                        const watchId = navigator.geolocation.watchPosition(
                            position => {
                                if (! best || position.coords.accuracy < best.coords.accuracy) {
                                    best = position;
                                }

                                if (position.coords.accuracy <= 15) {
                                    finish();
                                }
                            },
                            () => finish(),
                            { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 }
                        );

                        const timer = setTimeout(finish, 10000);
                    });
                },

                loadGoogleMaps() {
                    if (window.google?.maps?.Map) {
                        return Promise.resolve();
                    }

                    window.heGoogleMaps ??= new Promise((resolve, reject) => {
                        window.heGoogleMapsReady = resolve;

                        const script = document.createElement('script');

                        script.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(this.mapsKey)
                            + '&language={{ app()->getLocale() === 'ar' ? 'ar' : 'en' }}&region=SA&loading=async&callback=heGoogleMapsReady';

                        script.async = true;

                        script.onerror = () => {
                            window.heGoogleMaps = null;

                            reject();
                        };

                        document.head.appendChild(script);
                    });

                    return window.heGoogleMaps;
                },

                openMap() {
                    return this.loadGoogleMaps().then(() => {
                        this.mapOpen = true;

                        return new Promise(resolve => this.$nextTick(() => {
                            this.map = new google.maps.Map(this.$refs.mapCanvas, {
                                center: this.gps,
                                zoom: 19,
                                mapTypeId: 'hybrid',
                                gestureHandling: 'greedy',
                                streetViewControl: false,
                                fullscreenControl: false,
                            });

                            this.accuracyCircle = new google.maps.Circle({
                                map: this.map,
                                center: this.gps,
                                radius: this.gpsAccuracy,
                                strokeColor: '#FFAE0B',
                                strokeWeight: 1,
                                fillColor: '#FFAE0B',
                                fillOpacity: 0.12,
                                clickable: false,
                            });

                            resolve();
                        }));
                    });
                },

                recentreMap() {
                    this.map?.panTo(this.gps);
                },

                confirmMapPin() {
                    const centre = this.map.getCenter();

                    this.mapOpen = false;

                    this.locating = true;

                    this.confirmLocation(centre.lat(), centre.lng(), true).finally(() => this.locating = false);
                },

                confirmLocation(lat, lng, confirmed) {
                    const accuracy = confirmed ? null : Math.round(this.gpsAccuracy);

                    this.$axios.post("{{ route('harbouredge.checkout.location') }}", { lat, lng, accuracy, confirmed })
                        .catch(() => {});

                    return this.$axios.get("{{ route('harbouredge.location.reverse') }}", { params: { lat, lng } })
                        .then(response => {
                            this.fillFromLocation(response.data, true);

                            this.showLocationMessage(confirmed
                                ? @json(trans('shop::app.harbouredge.location.saved'))
                                : @json(trans('shop::app.harbouredge.location.saved-gps')).replace(':meters', accuracy), false);
                        })
                        .catch(error => {
                            this.showLocationMessage(error.response?.data?.message || "@lang('shop::app.harbouredge.shipping.locate-failed')", true);
                        });
                },

                saveNational() {
                    const national = Object.fromEntries(Object.entries(this.national).map(([key, value]) => [key, String(value || '').trim()]));

                    return this.$axios.post("{{ route('harbouredge.checkout.location') }}", national).catch(() => {});
                },

                findShortAddress() {
                    const short = String(this.national.short_address || '').replace(/\s+/g, '').toUpperCase();

                    if (! /^[A-Z]{4}[0-9]{4}$/.test(short)) {
                        this.showLocationMessage(@json(trans('shop::app.harbouredge.location.bad-short')), true);

                        return;
                    }

                    this.national.short_address = short;

                    this.findingShort = true;

                    this.$axios.get("{{ route('harbouredge.location.national') }}", { params: { short } })
                        .then(response => {
                            const found = response.data.data || {};

                            if (! response.data.lookup) {
                                this.saveNational();

                                this.showLocationMessage(@json(trans('shop::app.harbouredge.location.short-saved')), false);

                                return;
                            }

                            this.national.building_number = found.building_number || this.national.building_number;

                            this.national.additional_number = found.additional_number || this.national.additional_number;

                            this.saveNational();

                            if (found.lat && found.lng) {
                                this.$axios.post("{{ route('harbouredge.checkout.location') }}", { lat: found.lat, lng: found.lng, confirmed: false }).catch(() => {});
                            }

                            this.fillFromLocation({
                                state: null,
                                city: found.city,
                                postcode: found.postcode,
                                street: [found.building_number, found.street].filter(Boolean).join(' '),
                                district: found.district,
                            }, true);

                            if (found.lat && found.lng) {
                                this.$axios.get("{{ route('harbouredge.location.reverse') }}", { params: { lat: found.lat, lng: found.lng } })
                                    .then(reverse => reverse.data.state && this.fillFromLocation({ state: reverse.data.state }, false))
                                    .catch(() => {});
                            }

                            this.showLocationMessage(@json(trans('shop::app.harbouredge.location.short-found')), false);
                        })
                        .catch(error => {
                            this.showLocationMessage(error.response?.data?.message || @json(trans('shop::app.harbouredge.location.short-not-found')), true);
                        })
                        .finally(() => this.findingShort = false);
                },

                useSavedLocation(saved) {
                    this.national = {
                        short_address: saved.short_address || '',
                        building_number: saved.building_number || '',
                        additional_number: saved.additional_number || '',
                    };

                    this.saveNational();

                    if (saved.lat && saved.lng) {
                        this.$axios.post("{{ route('harbouredge.checkout.location') }}", { lat: saved.lat, lng: saved.lng, confirmed: saved.confirmed }).catch(() => {});
                    }

                    this.fillFromLocation({ state: saved.state, city: saved.city, postcode: saved.postcode, street: saved.street }, true);

                    this.showLocationMessage(@json(trans('shop::app.harbouredge.location.saved-used')), false);
                },

                fillFromLocation(location, overwrite = false) {
                    this.selectedCountry = 'SA';

                    if (location.state) {
                        this.selectedState = location.state;
                    }

                    this.$nextTick(() => {
                        this.setField('state', location.state, 'change');
                        this.setField('city', location.city);
                        this.setField('postcode', location.postcode);

                        const street = [location.street, location.district].filter(Boolean).join(', ');

                        const streetInput = this.$el.querySelector(`[name="${this.controlName}.address.[0]"]`);

                        if (street && streetInput && (overwrite || ! streetInput.value)) {
                            this.setField('address.[0]', street);
                        }
                    });
                },

                setField(field, value, eventName = 'input') {
                    if (! value) {
                        return;
                    }

                    const element = this.$el.querySelector(`[name="${this.controlName}.${field}"]`);

                    if (! element) {
                        return;
                    }

                    element.value = value;

                    element.dispatchEvent(new Event(eventName, { bubbles: true }));

                    if (eventName !== 'input') {
                        element.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                },

                showLocationMessage(message, isError) {
                    this.locationMessage = message;

                    this.locationError = isError;
                },
            }
        });
    </script>
@endPushOnce
