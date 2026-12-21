import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { findNearbyStops } from './geo.js';

const root = document.querySelector('#smart-nearby-transit');
if (!root) {
    // This entry is shared by all pages; initialize the map only on its own page.
} else {
    const element = (id) => document.getElementById(id);
    const locationStatus = element('smart-location-status');
    const mapStatus = element('smart-map-status');
    const stopCount = element('smart-stop-count');
    const stopList = element('smart-stop-list');
    const stopError = element('smart-stop-error');
    const selectedStopDetails = element('smart-selected-stop');
    const routeSelect = element('smart-route');
    const directionSelect = element('smart-direction');
    const hourSelect = element('smart-hour');
    const demandStatus = element('smart-demand-status');
    const demandResult = element('smart-demand-result');
    const demandError = element('smart-demand-error');
    const alternative = element('smart-alternative');
    const radiusSelect = element('smart-radius');
    const showMoreButton = element('smart-show-more');
    const recenterButton = element('smart-recenter');
    const manualButton = element('smart-manual-location');
    const currentTime = element('smart-current-time');
    const nearbyMap = L.map('smart-transit-map', {
        scrollWheelZoom: false,
        zoomControl: false,
    })
        .setView([-6.2, 106.9], 11);
    L.control.zoom({
        zoomInTitle: 'Perbesar peta',
        zoomOutTitle: 'Perkecil peta',
    }).addTo(nearbyMap);
    const stopLayer = L.layerGroup().addTo(nearbyMap);
    const tileLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors',
    }).addTo(nearbyMap);

    let sourceStops = [];
    let nearbyStops = [];
    let currentLocation = null;
    let locationMarker = null;
    let selectedStop = null;
    let manualSelection = false;
    let radiusMeters = Number(radiusSelect.value);
    let visibleStopCount = 20;
    let demandRequestNumber = 0;
    let mapTilesUnavailable = false;

    function setText(node, value) {
        node.textContent = value;
    }

    function hide(node) {
        node.classList.add('hidden');
    }

    function show(node) {
        node.classList.remove('hidden');
    }

    function createElement(tag, className, text) {
        const node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text !== undefined) {
            node.textContent = text;
        }
        return node;
    }

    function formatDistance(distance) {
        return distance < 1000
            ? `${Math.round(distance).toLocaleString('id-ID')} m`
            : `${formatNumber(distance / 1000, 1)} km`;
    }

    function formatNumber(value, digits = 2) {
        return new Intl.NumberFormat('id-ID', {
            minimumFractionDigits: digits,
            maximumFractionDigits: digits,
        }).format(Number(value));
    }

    function localDate() {
        const now = new Date();
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }

    function updateClock() {
        const now = new Date();
        currentTime.dateTime = now.toISOString();
        setText(currentTime, new Intl.DateTimeFormat('id-ID', {
            dateStyle: 'medium',
            timeStyle: 'short',
        }).format(now));
    }

    function makeHours() {
        const now = new Date();
        for (let hour = 0; hour < 24; hour += 1) {
            hourSelect.append(createElement(
                'option',
                '',
                `${String(hour).padStart(2, '0')}:00`,
            ));
            hourSelect.lastElementChild.value = String(hour);
        }
        hourSelect.value = String(now.getHours());
    }

    function popupContent(stop, distance) {
        const popup = createElement('div');
        popup.append(createElement('strong', '', stop.name));
        popup.append(createElement('p', 'mt-1 text-sm', formatDistance(distance)));
        popup.append(createElement(
            'p',
            'mt-1 text-xs',
            `Rute tercatat: ${stop.routes.map((route) => route.code).join(', ') || 'belum tercatat'}`,
        ));
        return popup;
    }

    function renderMapStops() {
        stopLayer.clearLayers();
        const mapStops = nearbyStops.slice(0, 100);
        if (selectedStop && !mapStops.some((stop) => stop.id === selectedStop.id)) {
            mapStops.push(selectedStop);
        }
        mapStops.forEach((stop) => {
            const isSelected = selectedStop?.id === stop.id;
            L.circleMarker([stop.latitude, stop.longitude], {
                radius: isSelected ? 9 : 6,
                color: isSelected ? '#065f46' : '#047857',
                fillColor: isSelected ? '#34d399' : '#6ee7b7',
                fillOpacity: 0.9,
                weight: isSelected ? 3 : 1,
            })
                .bindPopup(popupContent(stop, stop.distance_meters))
                .on('click', () => selectStop(stop, true))
                .addTo(stopLayer);
        });
        if (nearbyStops.length > 100) {
            setText(mapStatus, `Peta menampilkan 100 halte terdekat dari total ${nearbyStops.length} halte.`);
        } else {
            setText(
                mapStatus,
                mapTilesUnavailable
                    ? 'Ubin peta gagal dimuat. Data halte dan perhitungan jarak tetap tersedia.'
                    : 'Peta menggunakan OpenStreetMap.',
            );
        }
    }

    function renderStopList() {
        stopList.replaceChildren();
        const visibleStops = nearbyStops.slice(0, visibleStopCount);
        visibleStops.forEach((stop) => {
            const item = createElement('li', 'py-3');
            const button = createElement(
                'button',
                'w-full rounded-lg px-2 py-2 text-left hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-500',
            );
            const topLine = createElement('span', 'flex items-start justify-between gap-3');
            topLine.append(createElement('span', 'font-semibold text-slate-900', stop.name));
            topLine.append(createElement(
                'span',
                'shrink-0 text-sm font-medium text-emerald-800',
                formatDistance(stop.distance_meters),
            ));
            button.append(topLine);
            button.append(createElement(
                'span',
                'mt-1 block text-xs text-slate-600',
                `Halte ${stop.id} · Rute: ${stop.routes.map((route) => route.code).join(', ') || 'belum tercatat'}`,
            ));
            const verifiedModes = stop.routes
                .filter((route) => route.transport_mode)
                .map((route) => `${route.code}: ${route.transport_mode}`);
            if (verifiedModes.length > 0) {
                button.append(createElement(
                    'span',
                    'mt-1 block text-xs text-slate-500',
                    `Moda terverifikasi: ${verifiedModes.join(', ')}`,
                ));
            }
            button.addEventListener('click', () => selectStop(stop, true));
            item.append(button);
            stopList.append(item);
        });
        if (nearbyStops.length > 0) {
            setText(
                stopCount,
                `Ditemukan ${nearbyStops.length.toLocaleString('id-ID')} halte berkoordinat dari sumber data dalam radius ${formatDistance(radiusMeters)}${nearbyStops.length > 100 ? ' (peta menampilkan 100 halte terdekat)' : ''}.`,
            );
            show(showMoreButton);
            if (visibleStops.length >= nearbyStops.length) {
                hide(showMoreButton);
            }
        } else {
            setText(
                stopCount,
                currentLocation
                    ? `Tidak ada halte dengan koordinat sumber data dalam radius ${formatDistance(radiusMeters)}. Coba perbesar radius atau pilih lokasi lain.`
                    : 'Menunggu lokasi.',
            );
            hide(showMoreButton);
        }
        renderMapStops();
    }

    function renderRouteOptions() {
        routeSelect.replaceChildren();
        routeSelect.append(new Option('Pilih rute yang tercatat', ''));
        const routes = selectedStop?.routes ?? [];
        routes.forEach((route) => {
            const label = route.transport_mode
                ? `${route.code} · ${route.transport_mode}`
                : route.code;
            routeSelect.append(new Option(label, route.code));
        });
        routeSelect.disabled = routes.length === 0;

        directionSelect.replaceChildren();
        directionSelect.append(new Option('Pilih arah yang tercatat di sumber data', ''));
        directionSelect.disabled = true;
    }

    function renderSelectedStop() {
        if (!selectedStop) {
            hide(selectedStopDetails);
            renderRouteOptions();
            return;
        }
        selectedStopDetails.replaceChildren();
        selectedStopDetails.append(createElement(
            'span',
            'font-semibold',
            `${selectedStop.name} · ${formatDistance(selectedStop.distance_meters)}`,
        ));
        selectedStopDetails.append(createElement(
            'span',
            'mt-1 block text-xs',
            `ID halte sumber ${selectedStop.id}; koordinat dilaporkan oleh sumber data, tetapi belum diverifikasi secara independen.`,
        ));
        show(selectedStopDetails);
        renderRouteOptions();
    }

    function selectStop(stop, recenter = false) {
        selectedStop = stop;
        renderSelectedStop();
        renderStopList();
        demandResult.replaceChildren();
        hide(demandResult);
        setText(demandStatus, stop.routes.length > 0
            ? 'Pilih rute dan arah yang tercatat untuk melihat informasi permintaan.'
            : 'Tidak ada asosiasi rute yang tersedia untuk halte ini.');
        setText(alternative, 'Perbandingan historis akan muncul setelah rute dan jam dipilih.');
        hide(demandError);
        if (recenter) {
            nearbyMap.setView([stop.latitude, stop.longitude], Math.max(nearbyMap.getZoom(), 15));
            const marker = stopLayer.getLayers().find((layer) => layer.getLatLng
                && layer.getLatLng().lat === stop.latitude
                && layer.getLatLng().lng === stop.longitude);
            marker?.openPopup();
        }
    }

    function renderLocation(location) {
        currentLocation = location;
        selectedStop = null;
        const label = location.source === 'gps'
            ? 'Lokasi Anda saat ini (hanya di browser)'
            : (location.source === 'demo'
                ? 'LOKASI DEMO dekat Harapan Indah, Bekasi — bukan GPS'
                : 'Lokasi yang dipilih manual di peta');
        if (locationMarker) {
            nearbyMap.removeLayer(locationMarker);
        }
        locationMarker = L.circleMarker([location.latitude, location.longitude], {
            radius: 9,
            color: location.source === 'gps' ? '#1d4ed8' : '#92400e',
            fillColor: location.source === 'gps' ? '#60a5fa' : '#fbbf24',
            fillOpacity: 0.95,
            weight: 3,
        }).bindPopup(createElement('span', 'font-semibold', label)).addTo(nearbyMap);
        nearbyMap.setView([location.latitude, location.longitude], 14);
        recenterButton.disabled = false;
        visibleStopCount = 20;
        nearbyStops = findNearbyStops(sourceStops, location, radiusMeters);
        renderSelectedStop();
        renderStopList();
        demandResult.replaceChildren();
        hide(demandResult);
        hide(demandError);
        setText(demandStatus, 'Pilih halte dan rute untuk melihat informasi permintaan.');
        setText(alternative, 'Perbandingan historis akan muncul setelah rute dan jam dipilih.');
        const qualifier = location.source === 'demo'
            ? `Lokasi demo mengacu pada halte sumber “${root.dataset.demoStop}”; titik ini hanya ilustrasi, bukan lokasi GPS Anda.`
            : (location.source === 'gps'
                ? 'Koordinat presisi Anda tetap di browser dan tidak dikirim ke aplikasi.'
                : 'Titik yang dipilih secara manual hanya digunakan di browser ini.');
        setText(locationStatus, `${label}. ${qualifier}`);
    }

    function updateRadius() {
        radiusMeters = Number(radiusSelect.value);
        if (currentLocation) {
            nearbyStops = findNearbyStops(sourceStops, currentLocation, radiusMeters);
            if (selectedStop && !nearbyStops.some((stop) => stop.id === selectedStop.id)) {
                selectedStop = null;
                renderSelectedStop();
                setText(demandStatus, 'Halte yang dipilih berada di luar radius ini. Pilih halte lain di sekitar lokasi.');
                demandResult.replaceChildren();
                hide(demandResult);
            }
            renderStopList();
        }
    }

    function formatDemandLevel(level) {
        return ({ low: 'Permintaan Rendah', moderate: 'Permintaan Sedang', high: 'Permintaan Tinggi' })[level]
            ?? 'Tidak tersedia';
    }

    function formatModelName(name) {
        return name === 'Linear Regression' ? 'Regresi Linear' : name;
    }

    function renderDemand(data) {
        demandResult.replaceChildren();
        const badge = createElement(
            'p',
            'inline-flex rounded-full bg-emerald-100 px-3 py-1 text-sm font-bold text-emerald-900',
            formatDemandLevel(data.demand.classification),
        );
        demandResult.append(badge);

        if (data.demand.value !== null) {
            demandResult.append(createElement(
                'p',
                'mt-3 text-2xl font-bold text-slate-950',
                `${formatNumber(data.demand.value)} ${data.demand.unit}`,
            ));
        } else {
            demandResult.append(createElement(
                'p',
                'mt-3 text-sm text-slate-700',
                'Data permintaan untuk rute dan jam ini tidak tersedia.',
            ));
        }
        demandResult.append(createElement(
            'p',
            'mt-2 text-sm leading-6 text-slate-700',
            data.demand.basis,
        ));
        if (data.demand.model_name) {
            demandResult.append(createElement(
                'p',
                'mt-1 text-xs text-slate-600',
                `Model yang digunakan: ${formatModelName(data.demand.model_name)}, dilatih menggunakan data April 2023. Prediksi pada tingkat rute dan arah, bukan tingkat halte.`,
            ));
        }
        if (data.demand.model_status === 'route_not_supported') {
            demandResult.append(createElement(
                'p',
                'mt-2 rounded-lg bg-amber-50 p-2 text-xs leading-5 text-amber-900',
                'Rute ini tidak tercakup dalam model terlatih. Nilai yang ditampilkan hanya menggunakan data historis.',
            ));
        } else if (data.demand.model_status === 'unavailable') {
            demandResult.append(createElement(
                'p',
                'mt-2 rounded-lg bg-amber-50 p-2 text-xs leading-5 text-amber-900',
                'Daftar rute untuk model tidak tersedia. Nilai yang ditampilkan hanya menggunakan data historis.',
            ));
        }

        const historical = data.history;
        const averageText = historical.average === null
            ? 'Rata-rata historis untuk rute, arah, dan jam ini tidak tersedia.'
            : `Rata-rata historis rute/arah/jam: ${formatNumber(historical.average)} transaksi/jam dari ${Number(historical.observed_groups).toLocaleString('id-ID')} kelompok data.`;
        demandResult.append(createElement('p', 'mt-3 text-sm leading-6 text-slate-700', averageText));
        demandResult.append(createElement(
            'p',
            'mt-2 text-xs leading-5 text-slate-500',
            `Sumber data historis: ${data.data_source} (${historical.source_start_date} hingga ${historical.source_end_date}). Klasifikasi menggunakan batas sepertiga dan dua pertiga dari rata-rata per jam seluruh sistem.`,
        ));
        demandResult.append(createElement(
            'p',
            'mt-3 border-t border-slate-100 pt-3 text-xs leading-5 text-slate-600',
            data.explanation,
        ));
        show(demandResult);
        renderAlternative(data);
    }

    function renderAlternative(data) {
        alternative.replaceChildren();
        const choice = data.alternative;
        if (data.history.average === null || choice.hour === null) {
            alternative.append(createElement(
                'p',
                '',
                'Data historis rute dan arah ini belum cukup untuk membandingkan jam keberangkatan lain.',
            ));
            return;
        }
        if (choice.is_lower) {
            alternative.append(createElement(
                'p',
                '',
                `Pola historis rute ${data.route}, arah ${data.direction}, menunjukkan transaksi penumpang tercatat lebih rendah pada pukul ${String(choice.hour).padStart(2, '0')}:00 (${formatNumber(choice.average)} transaksi/jam) dibandingkan pukul ${String(data.hour).padStart(2, '0')}:00 (${formatNumber(data.history.average)} transaksi/jam).`,
            ));
        } else {
            alternative.append(createElement(
                'p',
                '',
                `Tidak ada jam lain yang tercatat memiliki rata-rata historis lebih rendah daripada pukul ${String(data.hour).padStart(2, '0')}:00 untuk rute dan arah ini. Jam lain dengan rata-rata terendah adalah ${String(choice.hour).padStart(2, '0')}:00 (${formatNumber(choice.average)} transaksi/jam).`,
            ));
        }
    }

    async function loadDemand() {
        const route = routeSelect.value;
        const direction = directionSelect.value;
        if (!route || !direction) {
            return;
        }
        const requestNumber = ++demandRequestNumber;
        const url = new URL(root.dataset.demandUrl, window.location.origin);
        url.search = new URLSearchParams({
            route,
            direction,
            date: localDate(),
            hour: hourSelect.value,
        }).toString();
        setText(demandStatus, 'Memuat informasi permintaan rute dan jam…');
        hide(demandError);
        demandResult.replaceChildren();
        hide(demandResult);
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) {
                throw new Error(`Layanan permintaan mengembalikan HTTP ${response.status}.`);
            }
            const data = await response.json();
            if (requestNumber !== demandRequestNumber) {
                return;
            }
            setText(demandStatus, `Rute ${data.route}, arah ${data.direction}, pukul ${String(data.hour).padStart(2, '0')}:00 waktu lokal.`);
            renderDemand(data);
        } catch (error) {
            if (requestNumber !== demandRequestNumber) {
                return;
            }
            setText(demandStatus, 'Informasi permintaan gagal dimuat.');
            setText(demandError, error instanceof Error ? error.message : 'Terjadi kesalahan tak terduga pada layanan permintaan.');
            show(demandError);
        }
    }

    async function loadStops() {
        setText(stopCount, 'Memuat lokasi halte dari sumber data…');
        hide(stopError);
        try {
            const response = await fetch(root.dataset.stopsUrl, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) {
                throw new Error(`Layanan data halte mengembalikan HTTP ${response.status}.`);
            }
            const data = await response.json();
            sourceStops = data.stops.map((stop) => ({
                ...stop,
                latitude: Number(stop.latitude),
                longitude: Number(stop.longitude),
            }));
            if (currentLocation) {
                nearbyStops = findNearbyStops(sourceStops, currentLocation, radiusMeters);
                renderStopList();
            } else {
                setText(stopCount, `${sourceStops.length.toLocaleString('id-ID')} halte dengan koordinat dari sumber data tersedia. Pilih lokasi untuk menghitung jarak.`);
            }
        } catch (error) {
            setText(stopCount, 'Lokasi halte gagal dimuat.');
            setText(stopError, error instanceof Error ? error.message : 'Terjadi kesalahan tak terduga pada layanan data halte.');
            show(stopError);
        }
    }

    function requestCurrentLocation() {
        if (!navigator.geolocation) {
            setText(locationStatus, 'Browser ini tidak mendukung fitur lokasi. Gunakan lokasi demo atau pilih titik pada peta.');
            return;
        }
        setText(locationStatus, 'Menunggu izin browser dan lokasi Anda…');
        navigator.geolocation.getCurrentPosition(
            (position) => renderLocation({
                latitude: position.coords.latitude,
                longitude: position.coords.longitude,
                source: 'gps',
            }),
            (error) => {
                const messages = {
                    1: 'Izin lokasi ditolak. Anda dapat mencoba lokasi demo atau memilih titik pada peta.',
                    2: 'Lokasi Anda tidak tersedia. Periksa layanan lokasi perangkat atau gunakan lokasi demo/peta.',
                    3: 'Permintaan lokasi kehabisan waktu. Coba lagi atau gunakan lokasi demo/peta.',
                };
                setText(locationStatus, messages[error.code] ?? 'Lokasi Anda tidak dapat diketahui. Gunakan lokasi demo atau pilih titik pada peta.');
            },
            { enableHighAccuracy: true, timeout: 12_000, maximumAge: 60_000 },
        );
    }

    function setManualSelection(active) {
        manualSelection = active;
        manualButton.setAttribute('aria-pressed', String(active));
        manualButton.textContent = active ? 'Batal memilih lokasi' : 'Pilih di peta';
        setText(locationStatus, active
            ? 'Klik peta untuk menentukan lokasi secara manual. Titik pilihan hanya tersimpan di browser ini.'
            : 'Pemilihan lokasi pada peta dibatalkan.');
    }

    tileLayer.on('tileerror', () => {
        mapTilesUnavailable = true;
        setText(mapStatus, 'Ubin peta gagal dimuat. Periksa koneksi internet; data halte dan perhitungan jarak tetap tersedia.');
    });

    nearbyMap.on('click', (event) => {
        if (manualSelection) {
            setManualSelection(false);
            renderLocation({
                latitude: event.latlng.lat,
                longitude: event.latlng.lng,
                source: 'manual',
            });
        }
    });

    element('smart-use-location').addEventListener('click', requestCurrentLocation);
    element('smart-demo-location').addEventListener('click', () => {
        renderLocation({
            latitude: Number(root.dataset.demoLat),
            longitude: Number(root.dataset.demoLng),
            source: 'demo',
        });
    });
    manualButton.addEventListener('click', () => setManualSelection(!manualSelection));
    radiusSelect.addEventListener('change', updateRadius);
    recenterButton.addEventListener('click', () => {
        if (currentLocation) {
            nearbyMap.setView([currentLocation.latitude, currentLocation.longitude], 14);
        }
    });
    showMoreButton.addEventListener('click', () => {
        visibleStopCount += 20;
        renderStopList();
    });
    routeSelect.addEventListener('change', () => {
        const route = selectedStop?.routes.find((candidate) => candidate.code === routeSelect.value);
        directionSelect.replaceChildren();
        directionSelect.append(new Option('Pilih arah yang tercatat di sumber data', ''));
        (route?.directions ?? []).forEach((direction) => {
            directionSelect.append(new Option(`Arah ${direction}`, direction));
        });
        directionSelect.disabled = !route?.directions.length;
        if (route?.directions.length === 1) {
            directionSelect.value = route.directions[0];
            loadDemand();
        } else {
            setText(demandStatus, route?.directions.length
                ? 'Pilih arah yang tercatat untuk memuat informasi permintaan.'
                : 'Tidak ada informasi arah dari sumber data untuk rute ini.');
            demandResult.replaceChildren();
            hide(demandResult);
        }
    });
    directionSelect.addEventListener('change', loadDemand);
    hourSelect.addEventListener('change', loadDemand);

    makeHours();
    updateClock();
    window.setInterval(updateClock, 30_000);
    loadStops();
    window.setTimeout(() => nearbyMap.invalidateSize(), 0);
}
