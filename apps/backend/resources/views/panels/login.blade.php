<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log in · Vendora</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('brand/favicon-mark.png') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-mark.png') }}?v=2">
    @vite(['resources/css/app.css', 'resources/js/login.tsx'])
    <style>
        html, body, #login-app { min-height: 100%; }
        body { margin: 0; }
        .login-screen { min-height: 100vh; display: grid; place-items: center; padding: 24px; background: var(--color-background-body, #f1f4f7); }
        .login-card-wrap { width: min(400px, 100%); }
        .login-logo { width: 40px; height: 40px; object-fit: contain; display: block; }
    </style>
</head>
<body>
    @php
        $loginPayload = [
            'action' => route('login.store'),
            'csrf' => csrf_token(),
            'email' => old('email', ''),
            'error' => $errors->first('email') ?: null,
            'demo' => app()->environment('local') ? [
                ['email' => 'platform@vendora.test', 'label' => 'Platform admin'],
                ['email' => 'owner@alpha.test', 'label' => 'Marketplace admin'],
                ['email' => 'seller@alpha.test', 'label' => 'Vendor'],
            ] : [],
        ];
    @endphp
    <div id="login-app"></div>
    <script type="application/json" id="login-payload">@json($loginPayload)</script>
</body>
</html>
