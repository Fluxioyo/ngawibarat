# Project Status

## Completed system

- Chronologically evaluated demand model and FastAPI inference service.
- Laravel application for the dashboard, model predictions, historical data,
  route analytics, SUS questionnaire, and protected SUS results.
- Docker Compose environment for Nginx, Laravel/PHP-FPM, MySQL, FastAPI, and
  Vite.
- Source-based route directory and historical demand insights.
- Separate, visibly labeled demo journey planner.

## Verified dataset facts

- Raw source: approximately 189,500 transactions; personal/payment identifiers
  are excluded from model features and route-reference exports.
- Observed hourly population: 93,212 date/corridor/direction/hour groups,
  April 1–30, 2023.
- These observed groups sum to 182,520 tap-in transactions.
- Model-ready population: 11,194 rows; it is a subset for model training, not
  the denominator for historical dashboard totals.
- 221 route IDs have a single source-provided `corridorName` in the inspected
  source. These labels are not independently verified.
- The source does not identify a transport mode or validated origin/destination
  fields. Such metadata remains unset. Stop references are grouped observed
  tap-in/tap-out points, not a complete route sequence.

## Dashboard behavior

- Route directory can be searched and filtered by route and date range.
- Transport-mode control is intentionally disabled while the source has no
  mode classification.
- Historical charts and insights use observed hourly records, expose their
  population and dates, and do not treat absent groups as zero.
- The Harapan Indah–Pulo Gadung itinerary, stops, transfer, and duration are
  demo values. Its historical hourly context is descriptive and is not sent to
  the model or stored as a prediction.
- Existing prediction and SUS workflows remain separate from the route/demo
  information.

## Step-by-Step Penggunaan Artificial Intelligence

Bagian ini menjelaskan alur penggunaan fitur Artificial Intelligence pada
aplikasi prototipe TransJakarta Demand Intelligence. Alur berikut merupakan
workflow yang sebenarnya, bukan mockup, dan didasarkan pada halaman Prediksi
serta halaman Transit Terdekat Pintar yang tersedia dalam sistem.

### 1. Membuka aplikasi dan masuk ke Dasbor

Pengguna membuka aplikasi melalui alamat prototipe, misalnya
`http://localhost:8080` pada lingkungan Docker lokal atau URL HTTPS Quick
Tunnel yang sah pada lingkungan presentasi. Halaman awal menampilkan dasbor
transaksi tap-in historis April 2023. Menu navigasi kemudian digunakan untuk
membuka fitur Prediksi atau Transit Terdekat Pintar.

**Gambar 1. Tampilan awal aplikasi dan navigasi utama.**

![Gambar 1. Tampilan awal aplikasi dan navigasi utama](reports/figures/01-buka-aplikasi-dan-dasbor.png)

Penjelasan: Gambar 1 menunjukkan halaman awal aplikasi beserta menu menuju
fungsi prediksi. Dasbor menyampaikan bahwa data yang ditampilkan merupakan
transaksi tap-in historis, bukan okupansi atau kondisi kendaraan secara
langsung.

### 2. Mengakses halaman AI Prediction

Pada menu atas, pengguna memilih **Prediksi**. Sistem membuka halaman
**Prediksi Permintaan Penumpang** dan memuat daftar rute yang tersedia dari
FastAPI. Informasi model pada bagian bawah form menyatakan model aktif serta
mengingatkan bahwa hasil menggunakan data historis April 2023.

**Gambar 2. Halaman AI Prediction atau Prediksi Permintaan Penumpang.**

![Gambar 2. Halaman AI Prediction atau Prediksi Permintaan Penumpang](reports/figures/02-halaman-ai-prediction.png)

Penjelasan: Gambar 2 memperlihatkan form prediksi dan informasi batas
interpretasi. Ketersediaan rute pada pilihan berasal dari layanan model, bukan
daftar rute buatan manual.

### 3. Memilih parameter prediksi

Pengguna memilih parameter berikut pada form:

1. **Rute**, dari daftar rute yang didukung model.
2. **Arah**, yaitu nilai `0` atau `1` sesuai data sumber.
3. **Tanggal**, dengan nilai historis yang sesuai atau tanggal yang akan
   diperlakukan sebagai input uji.
4. **Jam**, dalam rentang `0:00` sampai `23:00`.

Tanggal dan jam dihitung menjadi fitur `day_of_week` dan `is_weekend`. Fitur
lag tidak ditampilkan sebagai input utama pada antarmuka; nilai `lag_1`,
`lag_24`, dan `rolling_3` dapat diturunkan dari riwayat ketika tidak diberikan.

**Gambar 3. Parameter prediksi yang dipilih pada form.**

![Gambar 3. Parameter prediksi yang dipilih pada form](reports/figures/03-pilih-parameter-prediksi.png)

Penjelasan: Gambar 3 memperlihatkan parameter yang menjadi masukan pengguna.
Pengguna sebaiknya mencatat parameter ini agar hasil prediksi dapat ditinjau
kembali dan dibandingkan secara transparan.

### 4. Menjalankan prediksi

Pengguna menekan tombol **Prediksi**. Permintaan diproses oleh Laravel kemudian
dikirim ke layanan FastAPI melalui `POST /predict`. Sistem menolak input yang
tidak memenuhi validasi, misalnya arah di luar `0` atau `1`, jam di luar rentang
0--23, rute kosong, atau format tanggal tidak valid.

**Gambar 4. Keadaan eksekusi prediksi sebelum hasil diterima.**

![Gambar 4. Keadaan eksekusi prediksi sebelum hasil diterima](reports/figures/04-eksekusi-prediksi.png)

Penjelasan: Gambar 4 mendokumentasikan proses eksekusi dari form. Pada tahap
ini, sistem melakukan validasi dan inferensi model; hasil tidak berasal dari
angka acak atau mockup.

### 5. Menampilkan hasil prediksi

Jika permintaan berhasil, halaman menampilkan kembali form beserta kartu hasil
yang berisi rute, nilai estimasi, satuan **transaksi tap-in/jam**, serta nama
model. Kartu hasil juga menyatakan bahwa estimasi merupakan permintaan,
bukan okupansi bus atau jumlah penumpang aktual.

**Gambar 5. Hasil prediksi Linear Regression yang ditampilkan aplikasi.**

![Gambar 5. Hasil prediksi Linear Regression yang ditampilkan aplikasi](reports/figures/05-hasil-prediksi.png)

Penjelasan: Gambar 5 menunjukkan hasil aktual yang dikembalikan oleh model.
Pada pengujian visual rute JAK.40, arah 1, tanggal 2023-04-25, dan jam 07:00,
sistem menampilkan estimasi **1,93 transaksi tap-in/jam**.
Nilai tersebut harus dibaca sebagai estimasi jumlah transaksi tap-in per jam
pada tingkat rute dan arah yang dipilih. Nilai tidak boleh disebut sebagai
jumlah penumpang aktual, jumlah orang yang menunggu, atau kepadatan kendaraan.

### 6. Menafsirkan hasil secara akademis

Model yang dipilih dalam pengujian chronological holdout adalah
**Linear Regression** berdasarkan RMSE terendah dibanding baseline median dan
Random Forest. Interpretasi hasil dibatasi pada data April 2023, rute, arah,
jam, dan fitur historis yang tersedia. Fitur lag dan rolling digunakan sebagai
ringkasan urutan waktu, sedangkan missing data tidak diperlakukan sebagai nol.

**Gambar 6. Area hasil beserta batas interpretasi model.**

![Gambar 6. Area hasil beserta batas interpretasi model](reports/figures/06-batas-interpretasi-prediksi.png)

Penjelasan: Gambar 6 menegaskan batas penggunaan estimasi. Karena target model
adalah `passenger_count` yang berasal dari jumlah transaksi tap-in tercatat,
hasilnya tidak dapat disimpulkan sebagai okupansi bus atau jumlah penumpang
nyata.

### 7. Alur opsional Smart Nearby Transit

Sebagai fitur pendukung, pengguna dapat memilih **Transit Terdekat Pintar**.
Pengguna dapat memilih salah satu cara lokasi: menekan **Gunakan Lokasi Saya**,
memilih posisi secara manual pada peta, atau mencoba lokasi demo
**Harapan Indah, Bekasi**. Pengguna kemudian memilih radius pencarian,
halte, rute, arah, dan jam.

**Gambar 7. Pilihan lokasi pada Smart Nearby Transit.**

![Gambar 7. Pilihan lokasi pada Smart Nearby Transit](reports/figures/07-smart-nearby-pilihan-lokasi.png)

Penjelasan: Gambar 7 menunjukkan pilihan lokasi yang tersedia. Fungsi geolocation
tetap bersifat sukarela dan koordinat browser tidak dikirim ke Laravel atau
disimpan sebagai prediksi.

**Gambar 8. Hasil halte terdekat dan ringkasan permintaan.**

![Gambar 8. Hasil halte terdekat dan ringkasan permintaan](reports/figures/08-smart-nearby-hasil.png)

Penjelasan: Gambar 8 memperlihatkan halte terdekat beserta estimasi atau rata-rata
historis yang tersedia. Untuk rute yang didukung model, hasil berasal dari
FastAPI. Untuk rute lain, sistem menampilkan rata-rata historis rute-arah-jam.
Pada capture demo JAK.40 arah 1 pada pukul 07:00, aplikasi menampilkan estimasi
**1,95 transaksi tap-in tercatat/jam**, bersama rata-rata historis
**1,91 transaksi/jam** dari 22 kelompok data.
Hasilnya tidak mewakili kepadatan halte, kendaraan, jumlah penumpang nyata,
atau posisi kendaraan secara langsung.

### Batasan penggunaan hasil Artificial Intelligence

Model Linear Regression memperkirakan **transaksi tap-in tercatat per jam pada
tingkat rute dan arah**, bukan okupansi kendaraan atau jumlah penumpang aktual.
Dataset hanya mencakup April 2023, sehingga hasil tidak dapat dianggap sebagai
prediksi operasional masa depan yang tervalidasi. Pengguna harus membaca
hasil bersama konteks periode data, ketidakpastian model, dan ketersediaan
observasi historis.

## Smart Nearby Transit

- Added `/smart-nearby-transit` with a Leaflet/OpenStreetMap map, voluntary
  browser geolocation, manual map placement, and a clearly marked Harapan
  Indah demo position anchored at the source stop `Kota Harapan Indah 1`.
- GPS coordinates remain in browser memory; nearby-stop and demand requests do
  not include the user's coordinates. OpenStreetMap receives tile requests for
  the displayed map area, which is disclosed in the UI.
- Imported source-reported coordinates for 5,839 unique route-associated stop
  IDs after checking ID/name/coordinate consistency across the tap-in and
  tap-out source fields. Coordinates are labelled unverified and are not
  represented as GTFS data. Transport mode remains hidden unless verified.
- Distances are sorted and filtered in the browser using Haversine; the user
  can choose 500 m, 1 km, 2 km, or 5 km.
- Demand uses the existing FastAPI model only for supported route/date/hour/
  direction predictions of recorded tap-in transactions per hour. Otherwise
  it shows historical route/direction/hour observations. Classification uses
  the established historical tercile thresholds, and alternative times
  compare actual historical averages.
- No live occupancy, stop-level model prediction, passenger count, or live
  vehicle position is claimed. Historical data is from April 2023.

## Model and system limitations

- The data covers one month in April 2023. Early days have sparse extraction
  coverage; the reason is not established.
- Recorded tap-ins do not measure passengers on board.
- Route coverage is uneven. The model's estimates should not be generalized
  without further validation.
- The demo planner is not connected to a validated route network, current
  service data, travel-time feed, or fares.

## Operations and tests

Docker startup applies pending non-destructive migrations, then imports
source-labelled route references with an idempotent seeder. It does not wipe
tables or run destructive migrations. See [DOCKER_SETUP.md](DOCKER_SETUP.md)
for startup, migrations, isolated PHPUnit execution, and safe reset guidance.
Measured validation results are recorded in [TESTING_REPORT.md](TESTING_REPORT.md).
Temporary classroom HTTPS access is prepared through an optional Cloudflare
Quick Tunnel Compose profile. FastAPI and MySQL remain private; the tunnel
targets Nginx only. The URL is temporary and the host laptop must remain
powered on and connected. See [PRESENTATION_SETUP.md](PRESENTATION_SETUP.md).

## Checklist tangkapan layar laporan

Sebelum laporan final diterbitkan, ambil tangkapan layar nyata dari aplikasi
yang sedang berjalan dengan resolusi desktop yang konsisten. Sembunyikan alamat
administrasi, kredensial, parameter rahasia, dan informasi pribadi pada seluruh
gambar.

- [x] `01-buka-aplikasi-dan-dasbor.png`: halaman awal dan navigasi utama.
- [x] `02-halaman-ai-prediction.png`: halaman `/predict` beserta form lengkap.
- [x] `03-pilih-parameter-prediksi.png`: rute, arah, tanggal, dan jam dipilih
  tetapi hasil belum dijalankan.
- [x] `04-eksekusi-prediksi.png`: keadaan sebelum eksekusi pada aplikasi yang
  benar-benar berjalan.
- [x] `05-hasil-prediksi.png`: kartu hasil aktual beserta nama model dan satuan
  `transaksi tap-in/jam`.
- [x] `06-batas-interpretasi-prediksi.png`: crop kartu hasil yang menyertakan
  peringatan bahwa estimasi bukan okupansi atau jumlah penumpang aktual.
- [x] `07-smart-nearby-pilihan-lokasi.png`: mode demo yang diberi label atau
  pilihan lokasi manual yang jelas, tanpa lokasi pribadi.
- [x] `08-smart-nearby-hasil.png`: halte terdekat, rute, arah, jam, dan ringkasan
  permintaan yang benar-benar ditampilkan.
- [ ] Pastikan waktu pengambilan gambar berjalan setelah Docker, MySQL,
  Laravel, Nginx, FastAPI, dan Vite sehat.
- [ ] Pastikan halaman tidak menampilkan data pribadi atau kredensial
  administrator.
- [ ] Pastikan tidak ada hasil buatan dalam Gambar 5 dan Gambar 8.
- [ ] Verifikasi nama model pada screenshot sama dengan nama yang dikembalikan
  aplikasi.
- [ ] Verifikasi satuan dan pembatasan interpretasi terlihat jelas pada gambar
  hasil.

## Final QA audit (2026-12-21)

- **PASS:** 10 PHPUnit tests (58 assertions), 2 Haversine tests, Vite build,
  Compose configuration, Docker service status, and page-load regression checks.
- **PASS:** the browser makes no location request until the user presses the
  location button. Success, denied, unavailable, and timeout UI states were
  exercised with simulated browser callbacks; physical GPS was not tested.
- **PASS:** reference files contain 221 route codes, 17,494 aggregated
  route-stop records, and 5,839 unique stop IDs with valid in-range source
  coordinates. Harapan Indah demo mode found 16 stops within 1 km.
- **PASS:** a real JAK.40 FastAPI estimate returned 1.95 recorded tap-in
  transactions/hour at 07:00. Historical data for that route/direction showed
  1.91 at 07:00 and 1.00 at 10:00. The historical comparison and model output
  are not live crowd counts or occupancy.
- **PASS:** a repeat seeder run left route/stop counts unchanged; its route
  insert and stop upsert operations do not delete data. No model or training
  files were edited during the audit.
- **PASS:** dashboard, prediction, route analytics, historical data, journey
  planner, SUS, and Smart Nearby Transit rendered at desktop, tablet, and
  mobile widths without document-level horizontal overflow. The route table
  uses an internal horizontal-scroll container on narrow screens.

The application is suitable for a **controlled academic prototype
demonstration**, with the April 2023 data period, source-reported/unverified
stop coordinates, simulated GPS test scope, and route-level transaction-demand
limitations disclosed. It is not validated for production operations, live
crowding, passenger occupancy, or travel-time decisions. See the detailed
[final QA results](TESTING_REPORT.md#final-qa-audit-2026-12-21).
