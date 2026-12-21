<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'TransJakarta Demand Intelligence')</title>
    @php
        $viteAssets = ['resources/css/app.css', 'resources/js/app.js'];
        if (request()->routeIs('smart-nearby-transit.index')) {
            $viteAssets[] = 'resources/js/smart-nearby-transit.js';
        }
    @endphp
    @vite($viteAssets)
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-slate-50 text-slate-900">
<nav class="sticky top-0 z-20 border-b border-slate-200 bg-white">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3">
        <a href="{{ route('dashboard') }}" class="font-bold text-emerald-700">TransJakarta Demand Intelligence</a>
        <div class="hidden gap-5 text-sm md:flex">
            <a href="{{ route('dashboard') }}">Dasbor</a>
            <a href="{{ route('predict.create') }}">Prediksi</a>
            <a href="{{ route('routes.index') }}">Analitik Rute</a>
            <a href="{{ route('journey-planner.index') }}">Perencana Perjalanan</a>
            <a href="{{ route('smart-nearby-transit.index') }}">Transit Terdekat Pintar</a>
            <a href="{{ route('historical.index') }}">Data Historis</a>
            <a href="{{ route('sus.create') }}">Evaluasi SUS</a>
        </div>
        <a href="{{ route('smart-nearby-transit.index') }}" class="rounded-lg bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 md:hidden">Transit Terdekat</a>
    </div>
</nav>
<main class="mx-auto min-h-screen max-w-7xl px-4 py-8">@yield('content')</main>
</body>
</html>
