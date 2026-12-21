@extends('layout')
@section('title', 'Perencana Perjalanan Demo')
@section('content')
<header class="mb-6 rounded-2xl border border-amber-300 bg-amber-50 p-6 md:p-8">
    <span class="inline-flex rounded-full bg-amber-200 px-3 py-1 text-xs font-bold uppercase tracking-wide text-amber-950">Demo · bukan rute terverifikasi</span>
    <h1 class="mt-3 text-3xl font-bold">Perencana perjalanan</h1>
    <p class="mt-2 max-w-3xl text-slate-700">
        Contoh Harapan Indah–Pulo Gadung ini menggunakan titik dan durasi simulasi. Itinerary bukan
        petunjuk perjalanan nyata, tidak memakai model prediksi, dan tidak mengklaim koneksi transit yang tervalidasi.
    </p>
</header>

<form method="GET" action="{{ route('journey-planner.index') }}" class="grid gap-4 rounded-xl border bg-white p-5 md:grid-cols-2">
    <label class="text-sm font-medium">
        Asal (lokasi demo)
        <select name="origin" required class="mt-1 w-full rounded-lg border p-2">
            <option value="">Pilih lokasi demo</option>
            @foreach($locations as $code => $name)
                <option value="{{ $code }}" @selected($selectedOrigin === $code)>{{ $name }}</option>
            @endforeach
        </select>
    </label>
    <label class="text-sm font-medium">
        Tujuan (lokasi demo)
        <select name="destination" required class="mt-1 w-full rounded-lg border p-2">
            <option value="">Pilih lokasi demo</option>
            @foreach($locations as $code => $name)
                <option value="{{ $code }}" @selected($selectedDestination === $code)>{{ $name }}</option>
            @endforeach
        </select>
    </label>
    <label class="text-sm font-medium">
        Tanggal perjalanan demo
        <input type="date" name="departure_date" value="{{ $departureDate }}" class="mt-1 w-full rounded-lg border p-2" />
    </label>
    <label class="text-sm font-medium">
        Jam keberangkatan
        <select name="departure_hour" class="mt-1 w-full rounded-lg border p-2">
            @for($hour = 0; $hour < 24; $hour++)
                <option value="{{ $hour }}" @selected($departureHour === $hour)>{{ sprintf('%02d:00', $hour) }}</option>
            @endfor
        </select>
    </label>
    <div class="md:col-span-2">
        <button class="rounded-lg bg-slate-900 px-5 py-2 font-semibold text-white">Tampilkan itinerary demo</button>
    </div>
</form>

@if($journey)
    <section class="mt-6 grid gap-6 lg:grid-cols-3">
        <article class="rounded-xl border border-amber-300 bg-white p-5 lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-bold">{{ $journey['origin'] }} <span aria-hidden="true">→</span> {{ $journey['destination'] }}</h2>
                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-950">SIMULASI</span>
            </div>
            <p class="mt-2 text-sm text-slate-600">Perjalanan demo untuk {{ $departureDate }}, pukul {{ sprintf('%02d:00', $departureHour) }}.</p>
            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                <div class="rounded-lg bg-slate-50 p-4"><p class="text-sm text-slate-500">Durasi simulasi</p><p class="mt-1 text-2xl font-bold">~{{ $journey['duration_minutes'] }} menit</p></div>
                <div class="rounded-lg bg-slate-50 p-4"><p class="text-sm text-slate-500">Perpindahan simulasi</p><p class="mt-1 text-2xl font-bold">{{ $journey['transfer_count'] }}</p></div>
            </div>
            <ol class="mt-5 space-y-3">
                @foreach($journey['steps'] as $index => $step)
                    <li class="flex gap-3 rounded-lg border p-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-amber-100 text-sm font-bold">{{ $index + 1 }}</span>
                        <div><p class="font-medium">{{ $step['name'] }}</p><p class="text-xs text-slate-500">{{ $step['kind'] }} · lokasi tidak diverifikasi</p></div>
                    </li>
                @endforeach
            </ol>
            <p class="mt-4 text-sm font-medium text-amber-900">Jangan gunakan durasi, titik, atau perpindahan di atas sebagai panduan perjalanan nyata.</p>
        </article>

        <article class="rounded-xl border bg-white p-5">
            <h2 class="font-semibold">Konteks historis pada jam pilihan</h2>
            <p class="mt-1 text-sm text-slate-500">Bukan ramalan untuk rute demo atau kondisi waktu nyata.</p>
            @if($demandContext['average'] !== null)
                @php
                    $levelLabels = ['low' => 'Rendah', 'moderate' => 'Sedang', 'high' => 'Tinggi'];
                    $levelClasses = ['low' => 'bg-sky-100 text-sky-900', 'moderate' => 'bg-amber-100 text-amber-900', 'high' => 'bg-rose-100 text-rose-900'];
                @endphp
                <p class="mt-4"><span class="rounded-full px-3 py-1 text-sm font-bold {{ $levelClasses[$demandContext['level']] }}">{{ $levelLabels[$demandContext['level']] }} · relatif historis</span></p>
                <p class="mt-4 text-3xl font-bold">{{ number_format($demandContext['average'], 2) }}</p>
                <p class="text-sm text-slate-600">rata-rata transaksi per grup rute-arah-jam pada {{ number_format($demandContext['groups']) }} observasi historis jam {{ sprintf('%02d:00', $departureHour) }}.</p>
                <p class="mt-4 rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
                    Ambang dihitung dari sepertiga (tertil) dan dua pertiga distribusi rata-rata per jam
                    di seluruh jam yang memiliki observasi, menggunakan interpolasi linear persentil.
                    Batas: rendah ≤ {{ number_format($demandContext['low_threshold'], 2) }},
                    sedang ≤ {{ number_format($demandContext['high_threshold'], 2) }}; nilai kosong dikecualikan.
                </p>
                <p class="mt-3 text-xs text-slate-500">Populasi: semua rute-arah teramati, 1–30 April 2023. Bukan estimasi jumlah penumpang di kendaraan.</p>
            @else
                <p class="mt-4 rounded-lg bg-slate-50 p-4 text-sm text-slate-600">Tidak ada observasi historis untuk jam ini; klasifikasi tidak tersedia.</p>
            @endif
        </article>
    </section>
@endif
@endsection
