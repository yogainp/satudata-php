<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Konsol Administrator - Satu Data Kalimantan Barat')</title>
    <link rel="icon" type="image/svg+xml" href="/logo-kalbar.svg">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 font-sans antialiased">
    @yield('content')
    @stack('scripts')
</body>
</html>
