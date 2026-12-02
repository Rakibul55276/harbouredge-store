@pushOnce('scripts', 'he-savings-store')
    <script>
        window.heSavings = window.heSavings || (function () {
            let data = { items: {}, total: 0, formatted_total: '' };

            let timer = null;

            const subscribers = new Set();

            return {
                subscribe(callback) {
                    subscribers.add(callback);

                    callback(data);

                    return () => subscribers.delete(callback);
                },

                load() {
                    clearTimeout(timer);

                    timer = setTimeout(() => {
                        fetch("{{ route('harbouredge.cart.savings') }}", {
                            credentials: 'same-origin',
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        })
                            .then((response) => response.json())
                            .then((json) => {
                                data = json.data || data;

                                subscribers.forEach((callback) => callback(data));
                            })
                            .catch(() => {});
                    }, 200);
                },
            };
        })();
    </script>
@endPushOnce
