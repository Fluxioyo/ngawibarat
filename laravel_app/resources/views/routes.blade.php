@extends('layout')
@section('title', 'Direktori dan Analitik Rute')
@section('content')
<header class="mb-6">
    <p class="text-sm font-semibold uppercase tracking-wide text-emerald-700">Data historis TransJakarta</p>
    <h1 class="mt-2 text-3xl font-bold">Direktori dan analitik rute</h1>
    <p class="mt-2 max-w-4xl text-slate-600">
        {{ number_format($routeCount) }} ID rute ditemukan. Nama rute yang tersedia disalin dari kolom
        <code>corridorName</code>; nama, moda, dan titik asal/tujuan belum diverifikasi secara independen.
        Agregat memakai seluruh baris observed hourly, bukan hanya sampel model-ready.
    </p>
</header>

<form method="GET" action="{{ route('routes.index') }}" class="mb-6 grid gap-4 rounded-xl border bg-white p-5 md:grid-cols-2 xl:grid-cols-5">
    <label class="text-sm font-medium">
        Cari ID atau nama rute
        <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Mis. 4 atau Pulo Gadung"
               class="mt-1 w-full rounded-lg border p-2" />
    </label>
    <label class="text-sm font-medium">
        Moda transportasi
        <select name="mode" @disabled(!$modesAvailable) class="mt-1 w-full rounded-lg border p-2 disabled:bg-slate-100">
            @if(!$modesAvailable)
                <option value="">Moda tidak tersedia pada dataset</option>
            @else
                <option value="">Semua moda terverifikasi</option>
                @foreach($supportedModes as $mode)
                    <option value="{{ $mode }}" @selected($filters['mode'] === $mode)>{{ $mode }}</option>
                @endforeach
            @endif
        </select>
        @if(!$modesAvailable)
            <span class="mt-1 block text-xs text-slate-500">Filter dinonaktifkan karena sumber tidak menyediakan klasifikasi moda.</span>
        @endif
    </label>
    <label class="text-sm font-medium">
        Dari tanggal
        <input type="date" name="from" value="{{ $filters['from'] }}" max="{{ $filters['to'] }}"
               class="mt-1 w-full rounded-lg border p-2" />
    </label>
    <label class="text-sm font-medium">
        Sampai tanggal
        <input type="date" name="to" value="{{ $filters['to'] }}" min="{{ $filters['from'] }}"
               class="mt-1 w-full rounded-lg border p-2" />
    </label>
    <div class="flex items-end gap-2">
        @if($filters['route'] !== '')
            <input type="hidden" name="route" value="{{ $filters['route'] }}" />
        @endif
        <button class="rounded-lg bg-emerald-700 px-4 py-2 font-semibold text-white">Terapkan filter</button>
        <a href="{{ route('routes.index') }}" class="rounded-lg border px-4 py-2">Reset</a>
    </div>
</form>

<section class="mb-6 grid gap-4 sm:grid-cols-3">
    <article class="rounded-xl border bg-white p-5">
        <p class="text-sm text-slate-500">Periode data yang cocok</p>
        <p class="mt-2 font-semibold">{{ $historical['selected_start_date'] ?? 'Tidak ada catatan' }} – {{ $historical['selected_end_date'] ?? '—' }}</p>
    </article>
    <article class="rounded-xl border bg-white p-5">
        <p class="text-sm text-slate-500">Transaksi tap-in tercatat</p>
        <p class="mt-2 text-2xl font-bold">{{ number_format($historical['overall_transactions']) }}</p>
        <p class="mt-1 text-xs text-slate-500">{{ number_format($historical['overall_groups']) }} grup jam-rute-arah; {{ number_format($historical['overall_dates']) }} hari berisi catatan.</p>
    </article>
    <article class="rounded-xl border bg-white p-5">
        <p class="text-sm text-slate-500">Populasi grafik per jam</p>
        <p class="mt-2 text-2xl font-bold">{{ number_format($historical['selected_groups']) }}</p>
        <p class="mt-1 text-xs text-slate-500">Grup tercatat{{ $filters['route'] !== '' ? ' untuk rute '.$filters['route'] : ' untuk semua rute' }}.</p>
    </article>
</section>

@if($selectedRoute)
    <section class="mb-6 rounded-xl border border-emerald-200 bg-white p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Detail rute · ID {{ $selectedRoute->route_code }}</p>
                <h2 class="mt-1 text-2xl font-bold">{{ $selectedRoute->route_name ?: 'Nama rute belum tersedia' }}</h2>
                <p class="mt-2 text-sm text-slate-600">
                    @if($selectedRoute->metadata_verified)
                        Metadata telah diverifikasi.
                    @else
                        Nama merupakan label sumber yang belum diverifikasi secara independen.
                    @endif
                    Moda: {{ $selectedRoute->transport_mode ?: 'tidak tercatat' }}.
                    Asal/tujuan: {{ $selectedRoute->origin ?: 'belum diverifikasi' }} /
                    {{ $selectedRoute->destination ?: 'belum diverifikasi' }}.
                </p>
                <p class="mt-1 text-xs text-slate-500">Sumber label: {{ $selectedRoute->metadata_source ?: 'belum dicatat' }} · Status: {{ $selectedRoute->metadata_status }}</p>
            </div>
            <div class="rounded-lg bg-slate-50 p-4 text-right">
                <p class="text-sm text-slate-500">Tap-in tercatat pada periode</p>
                <p class="text-2xl font-bold">{{ number_format($historical['route_totals'][$selectedRoute->route_code] ?? 0) }}</p>
                <p class="text-xs text-slate-500">{{ number_format($historical['route_observation_counts'][$selectedRoute->route_code] ?? 0) }} grup pengamatan</p>
            </div>
        </div>
        <div class="mt-5 border-t pt-4">
            <h3 class="font-semibold">Titik tap-in/tap-out yang tercatat</h3>
            <p class="mt-1 text-sm text-slate-500">Catatan transaksi historis, bukan urutan halte lengkap atau jadwal rute.</p>
            @if($selectedStops->isNotEmpty())
                <ul class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($selectedStops as $stop)
                        <li class="rounded-lg bg-slate-50 p-3 text-sm">
                            <p class="font-medium">{{ $stop->stop_name }}</p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $stop->observation_type === 'tap_in' ? 'Tap-in teramati' : 'Tap-out teramati' }}
                                · arah {{ $stop->direction }}
                                · {{ $stop->sequence >= 0 ? 'urutan sumber '.$stop->sequence : 'urutan tidak tercatat' }}
                            </p>
                            <p class="mt-1 text-xs text-slate-500">{{ number_format($stop->observation_count) }} observasi · ID {{ $stop->stop_id }}</p>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-3 text-sm text-slate-500">Belum ada catatan titik untuk rute ini.</p>
            @endif
        </div>
    </section>
@endif

<section class="mb-6 grid gap-6 lg:grid-cols-2">
    <article class="min-w-0 rounded-xl border bg-white p-5">
        <h2 class="font-semibold">10 rute terbanyak pada periode terpilih</h2>
        <p class="mb-4 mt-1 text-sm text-slate-500">Batang dapat dipilih untuk menampilkan detail rute.</p>
        <canvas id="routeChart" aria-label="Grafik sepuluh rute dengan transaksi tercatat terbanyak"></canvas>
    </article>
    <article class="min-w-0 rounded-xl border bg-white p-5">
        <h2 class="font-semibold">Rata-rata transaksi pada jam teramati</h2>
        <p class="mb-4 mt-1 text-sm text-slate-500">
            Per grup rute-arah-jam yang tercatat pada periode terpilih.
            {{ $filters['route'] !== '' ? 'Rute '.$filters['route'].'.' : 'Semua rute.' }}
        </p>
        <canvas id="hourChart" aria-label="Grafik rata-rata transaksi tap-in pada jam teramati"></canvas>
    </article>
</section>

<section class="rounded-xl border bg-white p-5">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
        <div>
            <h2 class="text-xl font-semibold">Direktori rute</h2>
            <p class="mt-1 text-sm text-slate-500">Nilai historis mengikuti rentang tanggal; detail menampilkan label dan titik yang benar-benar ditemukan di sumber.</p>
        </div>
        <p class="text-sm text-slate-500">Halaman {{ $routeDirectory->currentPage() }} dari {{ $routeDirectory->lastPage() }}</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[700px] text-left text-sm">
            <thead class="bg-slate-100 text-slate-600"><tr>
                <th class="p-3">ID rute</th><th class="p-3">Label sumber</th>
                <th class="p-3">Status metadata</th><th class="p-3 text-right">Tap-in</th><th class="p-3 text-right">Grup teramati</th>
            </tr></thead>
            <tbody>
            @forelse($routeDirectory as $route)
                <tr class="border-t hover:bg-slate-50">
                    <td class="p-3 font-semibold"><a class="text-emerald-800 hover:underline" href="{{ route('routes.index', array_merge($filters, ['route' => $route->route_code])) }}">{{ $route->route_code }}</a></td>
                    <td class="p-3">{{ $route->route_name ?: 'Nama rute belum tersedia' }}</td>
                    <td class="p-3"><span class="rounded-full bg-amber-50 px-2 py-1 text-xs text-amber-800">{{ $route->metadata_verified ? 'Terverifikasi' : 'Label sumber · belum diverifikasi' }}</span></td>
                    <td class="p-3 text-right">{{ number_format($route->historical_transactions) }}</td>
                    <td class="p-3 text-right">{{ number_format($route->observed_records) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="p-6 text-center text-slate-500">Tidak ada rute yang cocok dengan pencarian.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $routeDirectory->links() }}</div>
</section>

<p class="mt-5 text-xs text-slate-500">
    Sumber: transjakarta_hourly_observed.csv. Total transaksi adalah jumlah tap-in tercatat,
    bukan jumlah penumpang di kendaraan. Periode: {{ $historical['source_start_date'] }} – {{ $historical['source_end_date'] }}.
</p>

<script>
const routeCodes = @json($topRoutes->pluck('code'));
const routeLabels = @json($topRoutes->map(fn ($route) => $route['name'] ? $route['code'].' · '.$route['name'] : $route['code']));
new Chart(document.getElementById('routeChart'), {
    type: 'bar',
    data: {labels: routeLabels, datasets: [{label: 'Tap-in tercatat', data: @json($topRoutes->pluck('total')), backgroundColor: '#059669'}]},
    options: {
        responsive: true,
        onClick: (_event, elements) => {
            if (elements.length) {
                const url = new URL(window.location.href);
                url.searchParams.set('route', routeCodes[elements[0].index]);
                window.location.href = url.toString();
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
