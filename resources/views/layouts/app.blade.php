<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', portal('name').' - Portal Data Terbuka Resmi')</title>
    <meta name="description" content="@yield('meta_description', 'Portal resmi integrasi data terbuka deret waktu terverifikasi '.portal('provinceName').'. Menyajikan indikator pembangunan, ekonomi, kedaulatan pangan, dan kesehatan untuk seluruh masyarakat, akademisi, dan pimpinan daerah.')">
    <link rel="icon" type="image/svg+xml" href="/logo-kalbar.svg">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-full flex flex-col bg-slate-50 text-slate-800 font-sans antialiased">
    @include('partials.navbar')
    <main class="flex-1">
        @yield('content')
    </main>
    @include('partials.footer')
    @stack('scripts')
</body>
</html>
