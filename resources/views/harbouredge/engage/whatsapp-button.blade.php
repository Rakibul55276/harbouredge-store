@php($whatsapp = preg_replace('/\D/', '', (string) config('harbouredge.whatsapp')))

@if ($whatsapp)
    <a
        id="he-whatsapp"
        href="https://wa.me/{{ $whatsapp }}"
        target="_blank"
        rel="noopener"
        aria-label="@lang('shop::app.harbouredge.engage.whatsapp.label')"
        title="@lang('shop::app.harbouredge.engage.whatsapp.label')"
        style="position: fixed; bottom: 20px; inset-inline-end: 20px; z-index: 40; display: flex; align-items: center; gap: 8px; padding: 12px 16px; border-radius: 9999px; background: #25D366; color: #fff; font-weight: 600; font-size: 15px; box-shadow: 0 6px 20px rgba(0, 0, 0, .2); text-decoration: none;"
    >
        <svg
            width="24"
            height="24"
            viewBox="0 0 24 24"
            fill="currentColor"
            aria-hidden="true"
        >
            <path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.07c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.22 1.36.19 1.87.12.57-.09 1.76-.72 2-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35zM12.04 21.5h-.01a9.45 9.45 0 0 1-4.82-1.32l-.35-.21-3.58.94.96-3.49-.23-.36a9.43 9.43 0 0 1-1.45-5.03c0-5.22 4.25-9.47 9.48-9.47a9.4 9.4 0 0 1 6.7 2.78 9.4 9.4 0 0 1 2.77 6.7c0 5.22-4.25 9.46-9.47 9.46zm8.06-17.53A11.33 11.33 0 0 0 12.04.63C5.77.63.66 5.73.66 12.01c0 2 .52 3.96 1.52 5.69L.57 23.6l6.03-1.58a11.37 11.37 0 0 0 5.44 1.39h.01c6.27 0 11.38-5.11 11.38-11.39 0-3.04-1.18-5.9-3.33-8.05z" />
        </svg>

        <span class="max-sm:hidden">@lang('shop::app.harbouredge.engage.whatsapp.button')</span>
    </a>

    @pushOnce('scripts')
        <script>
            (function () {
                const link = document.getElementById('he-whatsapp');

                if (! link) {
                    return;
                }

                link.addEventListener('click', function () {
                    const heading = document.querySelector('h1');

                    const subject = heading ? heading.textContent.trim() : document.title;

                    const text = @json(trans('shop::app.harbouredge.engage.whatsapp.message'))
                        .replace(':page', subject)
                        .replace(':url', window.location.href);

                    link.href = 'https://wa.me/{{ $whatsapp }}?text=' + encodeURIComponent(text);
                });
            })();
        </script>
    @endPushOnce
@endif
