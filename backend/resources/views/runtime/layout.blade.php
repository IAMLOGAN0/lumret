<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light dark">
    <title>@yield('title', 'LUMRET')</title>
    @php($runtimeScript = app(\App\Kernel\Runtime\RuntimeAssets::class)->entryScriptUrl())
    @if ($runtimeScript !== null)
        <script type="module" src="{{ $runtimeScript }}" nonce="{{ $cspNonce }}"></script>
    @endif
</head>
<body>
    <main id="main-content">
        @yield('content')
    </main>
</body>
</html>
