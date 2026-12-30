<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.harbouredge.offers.title')
    </x-slot>

    <div class="flex items-center justify-between gap-4 max-sm:flex-wrap">
        <p class="text-xl font-bold text-gray-800 dark:text-white">
            @lang('admin::app.harbouredge.offers.title')
        </p>
    </div>

    @if (! $configured)
        <div class="mt-4 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
            @lang('admin::app.harbouredge.offers.setup', ['file' => 'storage/'.\App\Push\Firebase::KEY_FILE])
        </div>
    @endif

    <div class="mt-4 flex gap-4 max-xl:flex-wrap">
        <form
            method="POST"
            action="{{ route('admin.harbouredge.offers.store') }}"
            class="box-shadow flex-1 rounded bg-white p-4 dark:bg-gray-900"
            v-pre
        >
            @csrf

            <p class="mb-4 text-base font-semibold text-gray-800 dark:text-white">
                @lang('admin::app.harbouredge.offers.new')
            </p>

            <div class="grid grid-cols-2 gap-4 max-md:grid-cols-1">
                @foreach (['en' => 'English', 'ar' => 'العربية'] as $code => $language)
                    <div @if ($code === 'ar') dir="rtl" @endif>
                        <p class="mb-2 text-sm font-semibold text-gray-600 dark:text-gray-300">{{ $language }}</p>

                        <label class="mb-1 block text-xs font-medium text-gray-800 dark:text-white">
                            @lang('admin::app.harbouredge.offers.notification-title') *
                        </label>

                        <input
                            type="text"
                            name="title_{{ $code }}"
                            value="{{ old('title_'.$code) }}"
                            maxlength="120"
                            required
                            class="mb-3 w-full rounded-md border px-3 py-2 text-sm text-gray-700 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300"
                        >

                        <label class="mb-1 block text-xs font-medium text-gray-800 dark:text-white">
                            @lang('admin::app.harbouredge.offers.message') *
                        </label>

                        <textarea
                            name="body_{{ $code }}"
                            rows="3"
                            maxlength="300"
                            required
                            class="w-full rounded-md border px-3 py-2 text-sm text-gray-700 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300"
                        >{{ old('body_'.$code) }}</textarea>
                    </div>
                @endforeach
            </div>

            <p class="mb-2 mt-5 text-sm font-semibold text-gray-600 dark:text-gray-300">
                @lang('admin::app.harbouredge.offers.opens')
            </p>

            <div class="grid grid-cols-2 gap-4 max-md:grid-cols-1">
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-800 dark:text-white">
                        @lang('admin::app.harbouredge.offers.product-sku')
                    </label>

                    <input
                        type="text"
                        name="product_sku"
                        value="{{ old('product_sku') }}"
                        placeholder="HE-FT-101"
                        class="w-full rounded-md border px-3 py-2 text-sm text-gray-700 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300"
                    >

                    @error('product_sku')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-800 dark:text-white">
                        @lang('admin::app.harbouredge.offers.category')
                    </label>

                    <select
                        name="category_id"
                        class="w-full rounded-md border px-3 py-2 text-sm text-gray-700 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300"
                    >
                        <option value="">@lang('admin::app.harbouredge.offers.home')</option>

                        @foreach ($categories as $category)
                            <option
                                value="{{ $category->id }}"
                                @selected(old('category_id') == $category->id)
                            >
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                @lang('admin::app.harbouredge.offers.opens-help')
            </p>

            @foreach (['title_en', 'title_ar', 'body_en', 'body_ar', 'category_id'] as $field)
                @error($field)
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            @endforeach

            <button
                type="submit"
                class="primary-button mt-5"
                onclick="return confirm(@js(trans('admin::app.harbouredge.offers.confirm')))"
                @disabled(! $configured)
            >
                @lang('admin::app.harbouredge.offers.send')
            </button>
        </form>

        <div class="box-shadow w-[420px] rounded bg-white p-4 max-xl:w-full dark:bg-gray-900">
            <p class="mb-4 text-base font-semibold text-gray-800 dark:text-white">
                @lang('admin::app.harbouredge.offers.history')
            </p>

            @forelse ($offers as $offer)
                <div
                    class="border-b py-3 last:border-0 dark:border-gray-800"
                    v-pre
                >
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-sm font-semibold text-gray-800 dark:text-white">{{ $offer->title_en }}</p>

                        <span class="text-xs {{ $offer->status === 'sent' ? 'text-green-600' : 'text-red-600' }}">
                            @lang('admin::app.harbouredge.offers.status.'.$offer->status)
                        </span>
                    </div>

                    <p class="mt-1 text-xs text-gray-600 dark:text-gray-300">{{ $offer->body_en }}</p>

                    <p class="mt-1 text-xs text-gray-400">{{ core()->formatDate($offer->created_at, 'd M Y, h:i A') }}</p>
                </div>
            @empty
                <p class="text-sm text-gray-500">@lang('admin::app.harbouredge.offers.none')</p>
            @endforelse
        </div>
    </div>
</x-admin::layouts>
