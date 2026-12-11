<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Login' }} - {{ $settings['site_name'] ?? config('app.name', 'Gses Chaturji') }}</title>
    <meta name="description" content="{{ $settings['site_tagline'] ?? 'Gujarat School of Excellence System' }}">
    @include('layouts.partials.favicon')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=outfit:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
        body.auth-direct-body { font-family: 'Outfit', ui-sans-serif, system-ui, sans-serif; }
        .login-mobile-brand { display: none; align-items: center; gap: 0.75rem; margin-bottom: 1.5rem; }
        .login-direct-side { display: none !important; }
        @media (min-width: 1024px) and (min-device-width: 1024px) {
            .login-direct-side { display: flex !important; }
        }
        @media (max-width: 1023px), (max-device-width: 1023px) {
            .login-direct { display: block !important; }
            .login-direct-side { display: none !important; }
            .login-mobile-brand { display: flex !important; }
        }
        .join-pay-card { display: flex; align-items: center; gap: 12px; margin-top: 14px; padding: 10px; border: 1px solid #e2e8f0; border-radius: 16px; background: #fff; text-decoration: none; color: inherit; }
        .join-pay-card img { width: 84px; height: 84px; border-radius: 10px; background: #fff; flex: 0 0 auto; }
        .join-pay-card strong { display: block; color: #1a367c; font-size: 14px; }
        .join-pay-card span { display: block; color: #64748b; font-size: 12px; line-height: 1.4; margin-top: 2px; }
    </style>
</head>
<body class="auth-direct-body antialiased text-slate-800">
    {{ $slot }}
</body>
</html>
