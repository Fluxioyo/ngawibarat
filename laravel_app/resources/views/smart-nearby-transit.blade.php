@extends('layout')

@section('title', 'Transit Terdekat Pintar')

@section('content')
<div id="smart-nearby-transit"
     data-stops-url="{{ route('smart-nearby-transit.stops') }}"
     data-demand-url="{{ route('smart-nearby-transit.demand') }}"
     data-demo-lat="-6.193598"
     data-demo-lng="106.97335"
     data-demo-stop="Kota Harapan Indah 1">
    <header class="mb-8 max-w-3xl">
        <p class="text-sm font-bold uppercase tracking-wide text-emerald-700">TransJakarta Demand Intelligence</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Transit Terdekat Pintar</h1>
        <p class="mt-3 text-slate-600">Temukan halte di sekitar Anda dan pahami pola historis permintaan rute sebelum bepergian. Estimasi menunjukkan transaksi tap-in tercatat, bukan kepadatan penumpang saat ini.</p>
    </header>

    <section class="grid min-w-0 gap-6 lg:grid-cols-[minmax(0,1.5fr)_minmax(19rem,0.8fr)]">
        <div class="min-w-0 space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                    <button id="smart-use-location" type="button" class="rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">Gunakan Lokasi Saya</button>
                    <button id="smart-demo-location" type="button" class="rounded-lg border border-emerald-700 px-4 py-2.5 text-sm font-semibold text-emerald-800 hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-500">Coba Demo: Harapan Indah, Bekasi</button>
                    <button id="smart-manual-location" type="button" aria-pressed="false" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-400">Pilih di peta</button>
                </div>
                <p class="mt-3 text-sm text-slate-600">Izin lokasi hanya diminta setelah Anda menekan tombol lokasi. Koordinat lokasi Anda tetap di browser dan tidak dikirim ke Laravel atau disimpan ke basis data.</p>
                <p id="smart-location-status" role="status" aria-live="polite" class="mt-2 text-sm font-medium text-slate-700">Pilih lokasi atau gunakan lokasi demo yang diberi label untuk mencari halte.</p>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3 sm:px-5">
                    <div>
                        <h2 class="font-semibold text-slate-900">Peta halte terdekat</h2>
                        <p id="smart-map-status" class="text-xs text-slate-500">Peta menggunakan ubin OpenStreetMap.</p>
                    </div>
                    <div class="flex items-center gap-2 text-sm">
                        <label for="smart-radius" class="font-medium text-slate-700">Radius pencarian</label>
                        <select id="smart-radius" class="rounded-lg border-slate-300 py-1.5 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                            <option value="500">500 m</option>
                            <option value="1000" selected>1 km</option>
                            <option value="2000">2 km</option>
                            <option value="5000">5 km</option>
                        </select>
                        <button id="smart-recenter" type="button" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50" disabled>Pusatkan ulang</button>
                    </div>
                </div>
                <div id="smart-transit-map" class="smart-transit-map h-80 w-full sm:h-96" role="application" aria-label="Peta halte transit terdekat"></div>
                <p class="border-t border-slate-100 px-4 py-3 text-xs leading-5 text-slate-500 sm:px-5">Permintaan ubin peta OpenStreetMap memberi tahu penyedia peta area yang sedang dilihat. Peta hanya menampilkan halte, bukan posisi kendaraan secara langsung.</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold text-slate-900">Halte di sekitar</h2>
                        <p id="smart-stop-count" class="mt-1 text-sm text-slate-600">Menunggu lokasi.</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">Koordinat dari sumber data</span>
                </div>
                <p id="smart-stop-error" role="alert" class="mt-3 hidden text-sm text-rose-700"></p>
                <ul id="smart-stop-list" class="mt-4 divide-y divide-slate-100"></ul>
                <button id="smart-show-more" type="button" class="mt-3 hidden rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Tampilkan halte lainnya</button>
                <p id="smart-selected-stop" class="mt-4 hidden rounded-lg bg-emerald-50 p-3 text-sm text-emerald-950"></p>
                <p class="mt-3 text-xs leading-5 text-slate-500">Posisi halte berasal dari koordinat yang dilaporkan dalam dataset transaksi historis; koordinat ini belum diverifikasi secara independen terhadap GTFS. Kode rute mengikuti asosiasi yang tercatat. Moda transportasi hanya ditampilkan jika metadatanya sudah terverifikasi.</p>
            </div>
        </div>

        <aside class="min-w-0 space-y-4">
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold text-slate-900">Ringkasan permintaan penumpang</h2>
                        <p class="mt-1 text-sm text-slate-600">Halte dan rute terpilih</p>
                    </div>
                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800">Historis / estimasi model</span>
                </div>
                <p class="mt-4 text-sm text-slate-700">Waktu lokal saat ini: <time id="smart-current-time" class="font-semibold text-slate-950"></time></p>
                <label for="smart-route" class="mt-4 block text-sm font-medium text-slate-700">Rute</label>
                <select id="smart-route" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600" disabled>
                    <option value="">Pilih halte terlebih dahulu</option>
                </select>
                <label for="smart-direction" class="mt-3 block text-sm font-medium text-slate-700">Arah pada data sumber</label>
                <select id="smart-direction" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600" disabled>
                    <option value="">Pilih rute terlebih dahulu</option>
                </select>
                <label for="smart-hour" class="mt-3 block text-sm font-medium text-slate-700">Jam keberangkatan (waktu lokal)</label>
                <select id="smart-hour" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"></select>
                <p id="smart-demand-status" role="status" aria-live="polite" class="mt-4 text-sm text-slate-600">Pilih halte dan rute untuk melihat informasi permintaan.</p>
                <div id="smart-demand-result" class="mt-4 hidden"></div>
                <p id="smart-demand-error" role="alert" class="mt-3 hidden text-sm text-rose-700"></p>
            </section>

            <section class="rounded-2xl border border-emerald-100 bg-emerald-50/70 p-4 sm:p-5">
                <h2 class="font-semibold text-slate-900">Alternatif waktu keberangkatan</h2>
                <div id="smart-alternative" class="mt-2 text-sm leading-6 text-slate-700">Perbandingan historis akan muncul setelah rute dan jam dipilih.</div>
                <p class="mt-3 text-xs leading-5 text-slate-600">Rekomendasi membandingkan rata-rata historis per rute dan arah. Ini bukan ramalan kepadatan dan tidak menjamin perjalanan akan lebih lengang.</p>
            </section>

            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:p-5">
                <h2 class="font-semibold text-amber-950">Cara membaca informasi ini</h2>
                <p class="mt-2 text-sm leading-6 text-amber-900">Informasi permintaan merupakan estimasi berdasarkan pola transaksi penumpang historis. Informasi ini tidak mewakili jumlah penumpang yang sedang menunggu atau keterisian kendaraan secara langsung.</p>
                <p class="mt-2 text-xs leading-5 text-amber-900">Estimasi model berlaku pada tingkat rute dan arah dalam transaksi tap-in per jam, bukan prediksi untuk halte tertentu. Rata-rata historis dan estimasi model memiliki cakupan waktu berbeda dan dijelaskan pada rinciannya.</p>
            </section>
        </aside>
    </section>
</div>
@endsection
