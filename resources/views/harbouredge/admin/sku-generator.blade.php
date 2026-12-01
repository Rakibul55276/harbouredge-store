<x-admin::form.control-group>
    <x-admin::form.control-group.label>
        @lang('admin::app.harbouredge.sku.category')
    </x-admin::form.control-group.label>

    <x-admin::form.control-group.control
        type="select"
        name="he_sku_category_id"
        :label="trans('admin::app.harbouredge.sku.category')"
    >
        <option value="">@lang('admin::app.harbouredge.sku.choose')</option>

        @foreach (app(\App\Catalog\SkuGenerator::class)->categories() as $category)
            <option
                value="{{ $category['id'] }}"
                v-pre
            >
                {{ $category['name'] }} (HE-{{ $category['code'] }})
            </option>
        @endforeach
    </x-admin::form.control-group.control>

    <p class="mt-1 text-xs text-gray-600 dark:text-gray-300">
        @lang('admin::app.harbouredge.sku.help')
    </p>
</x-admin::form.control-group>

@pushOnce('scripts')
    <script>
        document.addEventListener('change', (event) => {
            if (event.target.name !== 'he_sku_category_id' || ! event.target.value) {
                return;
            }

            const form = event.target.closest('form');

            fetch("{{ route('admin.harbouredge.sku.next') }}?category_id=" + encodeURIComponent(event.target.value), {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            })
                .then((response) => response.ok ? response.json() : null)
                .then((data) => {
                    const input = form?.querySelector('input[name="sku"]');

                    if (! data || ! input) {
                        return;
                    }

                    input.value = data.sku;

                    input.dispatchEvent(new Event('input', { bubbles: true }));
                });
        });
    </script>
@endPushOnce
