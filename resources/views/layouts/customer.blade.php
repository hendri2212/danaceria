<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#123a36">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>@yield('title', 'Beranda') · DanaCeria</title>
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" href="{{ asset('icons/icon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet"
        href="{{ asset('assets/customer.css') }}?v={{ filemtime(public_path('assets/customer.css')) }}">
    <script src="{{ asset('assets/customer.js') }}?v={{ filemtime(public_path('assets/customer.js')) }}" defer></script>
    @stack('styles')
    <script src="{{ asset('assets/local-time.js') }}?v={{ filemtime(public_path('assets/local-time.js')) }}" defer></script>
    @stack('scripts')
</head>

<body class="@yield('body-class')">
    <a class="skip-link" href="#main-content">Langsung ke konten</a>
    @yield('shell')
</body>

</html>
