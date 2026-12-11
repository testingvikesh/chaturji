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
        .login-mobile-brand { display: none !important; }
        .login-direct { display: flex !important; flex-direction: column !important; height: auto !important; min-height: 100vh; }
        .login-direct-side {
            display: flex !important;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            width: 100%;
            max-height: none !important;
            overflow: visible !important;
            padding: 28px 16px 8px !important;
        }
        .login-direct-slider { width: 100%; padding-top: 8px !important; padding-bottom: 8px !important; }
        .login-phone-stage { width: min(280px, 86vw) !important; height: min(460px, 58vh) !important; margin: 0 auto; }
        .login-phone {
            width: min(210px, 58vw) !important;
            height: min(430px, 52vh) !important;
            margin: 8px auto 0 !important;
            transform: none !important;
        }
        .login-phone-ghost { display: none !important; }
        .login-phone-img { width: min(160px, 42vw) !important; max-height: 46% !important; }
        .login-direct-form-wrap { position: static !important; max-height: none !important; overflow: visible !important; min-height: 0 !important; width: 100%; }
        @media (min-width: 1024px) {
            .login-direct { flex-direction: row !important; align-items: stretch; height: 100vh !important; overflow: hidden; }
            .login-direct-side { width: 50%; height: 100vh; justify-content: space-between; overflow: auto !important; padding: 32px 24px !important; }
            .login-direct-form-wrap { width: 50%; min-height: 100vh !important; max-height: 100vh !important; overflow: auto !important; }
            .login-phone-ghost { display: block !important; }
            .login-phone-stage { height: min(500px, 62vh) !important; perspective: 1200px; }
            .login-phone { transform: rotateY(14deg) rotateX(6deg) !important; }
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
