{{-- Remembers this browser with an anonymous id and records product views and searches for "Suggested for you". --}}
@pushOnce('scripts')
    <script>
        (function () {
            const key = 'he_visitor';

            let visitor = null;

            try {
                visitor = localStorage.getItem(key);

                if (! visitor || ! /^[A-Za-z0-9_-]{16,64}$/.test(visitor)) {
                    const bytes = new Uint8Array(16);

                    crypto.getRandomValues(bytes);

                    visitor = Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');

                    localStorage.setItem(key, visitor);
                }
            } catch (e) {
                return;
            }

            document.cookie = key + '=' + visitor + '; path=/; max-age=31536000; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');

            const xsrf = (document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/) || [])[1];

            const send = (payload) => fetch(@json(route('shop.harbouredge.activity')), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(xsrf ? { 'X-XSRF-TOKEN': decodeURIComponent(xsrf) } : {}),
                },
                body: JSON.stringify({ ...payload, visitor }),
            }).catch(() => {});

            window.addEventListener('load', () => {
                const viewed = document.querySelector('[data-he-view]');

                if (viewed) {
                    send({ kind: 'view', product_id: Number(viewed.dataset.heView) });
                }

                const term = (new URLSearchParams(location.search).get('query') || '').trim();

                if (/\/search\/?$/.test(location.pathname) && term.length >= 2) {
                    send({ kind: 'search', term: term.slice(0, 100) });
                }
            });
        })();
    </script>
@endPushOnce
