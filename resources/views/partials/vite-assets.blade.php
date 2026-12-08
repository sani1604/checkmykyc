{{--
    Build assets with ROOT-RELATIVE URLs (/build/assets/…): the browser
    resolves them against whatever origin the preview is served on, so
    CSS/JS can never break from host/proxy/scheme mismatches (the failure
    mode that renders the site as unstyled text). Falls back to @vite when
    the vite dev server (hot file) is running.
--}}
@if (file_exists(public_path('build/hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@else
    @php
        $manifestPath = public_path('build/manifest.json');
        $buildManifest = file_exists($manifestPath) ? (json_decode(file_get_contents($manifestPath), true) ?: []) : [];
    @endphp
    @isset($buildManifest['resources/css/app.css']['file'])
        <link rel="preload" as="style" href="/build/{{ $buildManifest['resources/css/app.css']['file'] }}">
        <link rel="stylesheet" href="/build/{{ $buildManifest['resources/css/app.css']['file'] }}">
    @endisset
    @isset($buildManifest['resources/js/app.js']['file'])
        <script type="module" src="/build/{{ $buildManifest['resources/js/app.js']['file'] }}"></script>
    @endisset
@endif
