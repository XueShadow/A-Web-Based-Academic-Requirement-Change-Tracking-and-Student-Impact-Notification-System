<!doctype html>
<html lang="en" data-bs-theme="dark" data-theme-mode="purple">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#10051f">
    <title>RequirementPulse</title>
    <link rel="stylesheet" href="/file/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="/file/assets/css/icons.min.css">
    <link rel="stylesheet" href="/file/assets/css/app.min.css">
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
    <link rel="stylesheet" href="/css/app.css?v={{ filemtime(public_path('css/app.css')) }}">
    <script type="module" src="/js/app.js?v={{ filemtime(public_path('js/app.js')) }}"></script>
    @endif
</head>
<body data-topbar="dark" data-sidebar="dark" data-sidebar-size="lg">
    <div id="app">
        <div class="boot-screen">
            <span class="brand-mark brand-mark-large">R</span>
            <p>Loading your workspace…</p>
        </div>
    </div>
    <script src="/file/assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>
