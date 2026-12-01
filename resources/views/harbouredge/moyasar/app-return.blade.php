<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ core()->getCurrentLocale()?->direction ?? 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@lang('shop::app.harbouredge.moyasar.api.return-title')</title>
</head>
<body style="font-family: system-ui, sans-serif; display: flex; min-height: 100vh; align-items: center; justify-content: center; margin: 0; background: #F8FAFC; color: #0F1B2D;">
    <div style="text-align: center; padding: 24px;">
        <p style="font-size: 18px; font-weight: 600;">@lang('shop::app.harbouredge.moyasar.api.return-title')</p>

        <p style="color: #64748B;">@lang('shop::app.harbouredge.moyasar.api.return-text')</p>
    </div>
</body>
</html>
