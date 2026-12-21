@extends('layout')
@section('title', 'Dashboard Permintaan')
@section('content')
<section class="rounded-2xl bg-slate-900 p-7 text-white md:p-10">
    <p class="text-sm font-semibold uppercase tracking-wide text-emerald-300">TransJakarta · data historis</p>
    <h1 class="mt-3 text-3xl font-bold md:text-4xl">Memahami pola permintaan perjalanan</h1>
    <p class="mt-3 max-w-3xl text-slate-300">
        Analitik ini merangkum transaksi tap-in yang tercatat pada April 2023. Ini bukan okupansi,
        kondisi waktu nyata, atau jaminan semua jam dan rute tercatat.
    </p>
    <div class="mt-6 flex flex-wrap gap-3">
        <a href="{{ route('routes.index') }}" class="rounded-lg bg-emerald-500 px-4 py-2 font-semibold text-slate-950">Jelajahi direktori rute</a>
        <a href="{{ route('journey-planner.index') }}" class="rounded-lg border border-slate-500 px-4 py-2 font-semibold">Coba planner demo</a>
    </div>
</section>

<section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <article class="rounded-xl border bg-white p-5">
        <p class="text-sm text-slate-500">Rute dalam data historis</p>
        <p class="mt-2 text-3xl font-bold">{{ number_format($totalRoutes) }}</p>
        <p class="mt-1 text-xs text-slate-500">Label berasal dari corridorName pada sumber.</p>
    </article>
    <article class="rounded-xl border bg-white p-5">
        <p class="text-sm text-slate-500">Transaksi tap-in tercatat</p>
        <p class="mt-2 text-3xl font-bold">{{ number_format($historical['overall_transactions']) }}</p>
        <p class="mt-1 text-xs text-slate-500">Jumlah pada {{ number_format($historical['overall_groups']) }} grup jam-rute-arah teramati.</p>
    </article>
    <article class="rounded-xl border bg-white p-5">
        <p class="text-sm text-slate-500">Observasi siap model</p>
        <p class="mt-2 text-3xl font-bold">{{ number_format($routeCount) }}</p>
        <p class="mt-1 text-xs text-slate-500">Baris model-ready, bukan seluruh data historis.</p>
    </article>
    <article class="rounded-xl border bg-white p-5">
        <p class="text-sm text-slate-500">Klasifikasi moda</p>
        <p class="mt-2 text-xl font-bold">Belum tersedia</p>
        <p class="mt-1 text-xs text-slate-500">Sumber hanya mengidentifikasi layanan TransJakarta, bukan sub-moda.</p>
    </article>
</section>

<section class="mt-6 grid gap-4 md:grid-cols-2">
    <article class="rounded-xl border border-emerald-200 bg-emerald-50 p-5">
        <h2 class="font-semibold text-emerald-950">Smart insight · jam dengan rata-rata tertinggi</h2>
        @if($peakHour !== null)
            <p class="mt-2 text-2xl font-bold text-emerald-950">{{ sprintf('%02d:00', $peakHour) }}</p>
            <p class="mt-1 text-sm text-emerald-900">
                Rata-rata {{ number_format($historical['hourly_averages'][$peakHour], 2) }} transaksi per grup
                jam-rute-arah yang tercatat, dari {{ number_format($historical['hourly_groups'][$peakHour]) }} observasi.
            </p>
        @else
            <p class="mt-2 text-sm text-emerald-900">Belum ada kelompok jam yang tercatat.</p>
        @endif
    </article>
    <article class="rounded-xl border bg-white p-5">
        <h2 class="font-semibold">Alternatif waktu historis</h2>
        @if($lowHour !== null)
            <p class="mt-2 text-2xl font-bold">{{ sprintf('%02d:00', $lowHour) }}</p>
            <p class="mt-1 text-sm text-slate-600">
                Jam dengan rata-rata terendah: {{ number_format($historical['hourly_averages'][$lowHour], 2) }}
                transaksi per grup pada {{ number_format($historical['hourly_groups'][$lowHour]) }} observasi.
                Ini pola historis, bukan jaminan waktu depan lebih lengang.
            </p>
        @else
            <p class="mt-2 text-sm text-slate-600">Belum ada kelompok jam yang tercatat.</p>
        @endif
    </article>
    <article class="rounded-xl border bg-white p-5">
        <h2 class="font-semibold">Cakupan dan batas interpretasi</h2>
        <p class="mt-2 text-sm text-slate-600">
            {{ $historical['source_start_date'] }} — {{ $historical['source_end_date'] }}.
            Setiap baris sumber adalah kombinasi tanggal, rute, arah, dan jam dengan transaksi tercatat.
            Jam yang tidak tercantum diperlakukan sebagai tidak diketahui, bukan nol.
        </p>
    </article>
    <article class="rounded-xl border border-amber-200 bg-amber-50 p-5">
        <h2 class="font-semibold text-amber-950">Kepadatan kendaraan tidak dapat dinilai</h2>
        <p class="mt-2 text-sm text-amber-900">
            Data berisi transaksi tap-in, bukan okupansi atau kapasitas kendaraan. Tidak ada
            peringatan crowding/overload yang dapat divalidasi dari sumber ini.
        </p>
    </article>
</section>

<section class="mt-6 grid gap-6 lg:grid-cols-2">
    <article class="min-w-0 rounded-xl border bg-white p-5">
        <h2 class="font-semibold">10 rute dengan transaksi tercatat terbanyak</h2>
        <p class="mb-4 mt-1 text-sm text-slate-500">Berdasarkan seluruh data observed hourly; pilih batang untuk membuka detail rute.</p>
        <canvas id="routesChart" aria-label="Grafik 10 rute dengan transaksi tap-in terbanyak"></canvas>
        <ol class="mt-4 divide-y">
            @foreach($topRoutes as $route)
                <li class="py-2">
                    <a class="flex justify-between gap-4 text-sm hover:text-emerald-700"
                       href="{{ route('routes.index', ['route' => $route['code']]) }}">
                        <span><strong>{{ $route['code'] }}</strong> · {{ $route['name'] ?: 'Nama rute belum tersedia' }}</span>
                        <span class="whitespace-nowrap">{{ number_format($route['total']) }} tap-in</span>
                    </a>
                </li>
            @endforeach
        </ol>
    </article>
    <article class="min-w-0 rounded-xl border bg-white p-5">
        <h2 class="font-semibold">Rata-rata transaksi per jam pengamatan</h2>
        <p class="mb-4 mt-1 text-sm text-slate-500">Rata-rata per grup rute-arah-jam yang memiliki catatan; nilai kosong tidak dianggap nol.</p>
        <canvas id="hourChart" aria-label="Grafik rata-rata transaksi tap-in pada setiap jam"></canvas>
    </article>
</section>

<section class="mt-6 rounded-xl border bg-white p-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="font-semibold">Prediksi model terbaru</h2>
            <p class="mt-1 text-sm text-slate-500">Estimasi tap-in per jam; terpisah dari agregat historis dan planner demo.</p>
        </div>
        <a href="{{ route('predict.create') }}" class="text-sm font-semibold text-emerald-700">Buat prediksi</a>
    </div>
    @forelse($latestPredictions as $prediction)
        <div class="border-t py-3 text-sm">
            {{ $prediction->route }} · {{ $prediction->prediction_date->format('Y-m-d') }} · Jam {{ $prediction->hour }}
            · <strong>{{ number_format($prediction->predicted_passenger_demand, 2) }}</strong> transaksi tap-in/jam
        </div>
    @empty
        <p class="mt-4 text-sm text-slate-500">Belum ada prediksi tersimpan.</p>
    @endforelse
</section>

<script>
const routeCodes = @json($topRoutes->pluck('code'));
const routeNames = @json($topRoutes->map(fn ($route) => $route['name'] ? $route['code'].' · '.$route['name'] : $route['code']));
new Chart(document.getElementById('routesChart'), {
    type: 'bar',
    data: {labels: routeNames, datasets: [{label: 'Transaksi tap-in tercatat', data: @json($topRoutes->pluck('total')), backgroundColor: '#059669'}]},
    options: {
        responsive: true,
        onClick: (_event, elements) => {
            if (elements.length) {
                window.location.href = `{{ route('routes.index') }}?route=${encodeURIComponent(routeCodes[elements[0].index])}`;
            }
        },
        plugins: {tooltip: {callbacks: {footer: (items) => `ID rute: ${routeCodes[items[0].dataIndex]}`}}}
    }
});
new Chart(document.getElementById('hourChart'), {
    type: 'line',
    data: {labels: Array.from({length: 24}, (_, hour) => `${String(hour).padStart(2, '0')}:00`), datasets: [{
        label: 'Rata-rata tap-in per grup rute-arah-jam',
        data: @json(array_values($historical['hourly_averages'])),
        borderColor: '#059669',
        backgroundColor: '#d1fae5',
        spanGaps: false,
        tension: 0.25
    }]},
    options: {responsive: true, scales: {y: {beginAtZero: true}}}
});
</script>
@endsection
