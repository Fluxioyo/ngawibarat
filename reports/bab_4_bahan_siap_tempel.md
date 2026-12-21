# Bahan Siap-Tempel Bab IV: Hasil dan Pembahasan

Dokumen ini berisi draf bagian **4.2, 4.3, 4.4, dan 4.7** berdasarkan hasil
olah data, evaluasi model, dan implementasi yang tersedia di repositori.
Sebelum dimasukkan ke naskah akhir, sesuaikan istilah, penomoran tabel/gambar,
dan format sitasi dengan pedoman kampus. Angka dan interpretasi di bawah
dibatasi pada hasil yang tercatat dalam artefak proyek.

## 4.2 Data Preprocessing dan Exploratory Data Analysis

### 4.2.1 Preprocessing Data

Data transaksi dimuat dari berkas sumber `data/raw/transjakarta.csv` dengan
Pandas. Sebelum transformasi, dilakukan pemeriksaan struktur kolom, tipe data,
nilai kosong, duplikasi baris, serta duplikasi `transID` apabila kolom tersebut
tersedia. Berkas sumber dipertahankan sebagai data asli dan tidak ditimpa oleh
hasil pemrosesan.

Tahap pembersihan menggunakan tiga kolom yang diperlukan untuk membentuk target,
yaitu `corridorID`, `direction`, dan `tapInTime`. Nilai `tapInTime` dikonversi
ke tipe datetime; baris dengan `corridorID` kosong atau hanya berisi spasi,
serta baris dengan waktu tap-in yang tidak dapat diparsing, tidak digunakan
dalam agregasi. Dari sekitar 189.500 baris sumber, sebanyak 6.980 baris
dikeluarkan sehingga tersisa 182.520 baris transaksi bersih untuk agregasi.
Kolom identitas penumpang, kartu, dan pembayaran tidak digunakan sebagai fitur
model.

Baris bersih dikelompokkan menurut tanggal, koridor, arah, dan jam tap-in.
Jumlah transaksi pada setiap kelompok disimpan sebagai `passenger_count`.
Dengan demikian, variabel target merepresentasikan jumlah transaksi tap-in
yang tercatat pada satu kelompok tanggal-koridor-arah-jam, bukan jumlah orang
yang berada di dalam kendaraan.

Berikutnya, dibuat panel waktu per kombinasi koridor dan arah. Panel berisi
urutan jam kronologis di antara waktu awal dan akhir pengamatan kelompok
tersebut. Jam yang tidak memiliki catatan transaksi tetap bernilai kosong
(`NaN`), bukan diisi nol, karena data yang tersedia tidak membuktikan bahwa
setiap jam tanpa catatan berarti tidak ada transaksi.

Fitur waktu yang diturunkan meliputi `hour`, `day_of_week`, dan `is_weekend`.
Fitur historis meliputi `lag_1`, `lag_24`, dan `rolling_3`, yang dihitung
berdasarkan urutan waktu dalam kelompok koridor-arah dan menggunakan nilai
sebelumnya, bukan nilai target pada waktu yang sedang diprediksi. Implementasi
fitur menggunakan pergeseran baris pada panel kronologis. Audit terhadap
seluruh 11.194 baris siap-model menemukan kecocokan dengan offset kalender
tepat untuk lag satu jam, lag 24 jam, dan tiga jam sebelumnya pada data yang
tersedia. Walaupun demikian, implementasi berbasis cap waktu secara eksplisit
akan lebih tahan terhadap pola data masa depan yang memiliki celah waktu.

Ringkasan keluaran preprocessing adalah sebagai berikut.

| Keluaran | Jumlah | Keterangan |
|---|---:|---|
| Transaksi sumber | sekitar 189.500 baris | Data mentah April 2023 |
| Transaksi setelah pembersihan | 182.520 baris | Baris yang dapat digunakan untuk agregasi |
| Grup jam teramati | 93.212 baris | Kombinasi tanggal-koridor-arah-jam dengan transaksi tercatat |
| Panel jam | 300.024 baris | Jam tanpa observasi dipertahankan sebagai `NaN` |
| Baris siap-model | 11.194 baris | Target dan seluruh fitur historis tersedia |
| Koridor dan arah | 221 koridor; 2 arah | Cakupan agregasi/fitur yang teramati |

### 4.2.2 Exploratory Data Analysis

Analisis eksploratif dilakukan untuk memahami distribusi transaksi, variasi
antarjam, koridor, arah, hari kerja dan akhir pekan, serta kelengkapan data
sebelum pemodelan. Analisis menggunakan 93.212 grup jam teramati yang berjumlah
182.520 transaksi tap-in. Denominator tersebut berbeda dari 11.194 baris
siap-model, yang hanya digunakan untuk pelatihan dan evaluasi model.

Jumlah transaksi terbanyak per koridor ditemukan pada koridor `12H` dengan
1.253 transaksi, diikuti koridor `11` dengan 1.241 dan koridor `13` dengan
1.214 transaksi. Jam 06.00 memiliki jumlah transaksi agregat tertinggi, yaitu
28.023 transaksi pada seluruh koridor dan arah. Nilai ini merupakan total
transaksi untuk grup yang teramati, bukan rata-rata penumpang per kendaraan.

Perbandingan hari kerja dan akhir pekan menunjukkan 164.700 transaksi pada
78.065 grup jam teramati di hari kerja, dengan rerata 2,11 transaksi per grup.
Pada akhir pekan tercatat 17.820 transaksi pada 15.147 grup, dengan rerata
1,18 transaksi per grup. Perbandingan rerata per grup lebih sesuai untuk
membandingkan skala karena jumlah grup teramati berbeda. Kedua arah memiliki
jumlah hampir seimbang: arah 0 mencatat 91.285 transaksi dan arah 1 mencatat
91.235 transaksi; masing-masing memiliki rerata sekitar 1,96 transaksi per
grup teramati.

Distribusi harian menunjukkan jumlah terendah pada 1 April 2023, yaitu 48
transaksi, dan tertinggi pada 13 April 2023, yaitu 9.712 transaksi. Pemeriksaan
lanjutan menemukan bahwa 1 dan 2 April hanya memiliki 48 dan 57 baris bersih,
jauh lebih sedikit daripada hari-hari dengan cakupan koridor yang luas.
Sebaliknya, 13 dan 14 April memiliki sekitar 9.700 transaksi dan mencakup 221
koridor. Data tidak menyertakan log ekstraksi, kalender operasional, ataupun
bukti peristiwa yang dapat menjelaskan perbedaan tersebut; oleh karena itu,
perbedaan ini diperlakukan sebagai anomali cakupan yang perlu kehati-hatian,
bukan sebagai bukti perubahan permintaan yang memiliki penyebab tertentu.

Sebaran jumlah data siap-model juga tidak merata antar koridor. Sebanyak 20
koridor memiliki kurang dari 20 baris siap-model dan 115 koridor memiliki
kurang dari 50 baris. Koridor dengan observasi sedikit berpotensi menghasilkan
estimasi yang kurang stabil dan tidak memadai untuk evaluasi khusus per koridor.

Gambar berikut merupakan visualisasi yang dihasilkan dari data proyek. Nomor
gambar perlu disesuaikan dengan urutan gambar dalam naskah utama.

**Gambar 4.1. Distribusi transaksi tap-in menurut jam pengamatan.**

![Distribusi transaksi tap-in menurut jam pengamatan](figures/hourly_demand_distribution.png)

**Gambar 4.2. Tren transaksi tap-in harian selama April 2023.**

![Tren transaksi tap-in harian selama April 2023](figures/daily_transaction_trend.png)

**Gambar 4.3. Sepuluh koridor dengan jumlah transaksi tercatat tertinggi.**

![Sepuluh koridor dengan jumlah transaksi tercatat tertinggi](figures/top_10_corridors.png)

**Gambar 4.4. Perbandingan transaksi pada hari kerja dan akhir pekan.**

![Perbandingan transaksi pada hari kerja dan akhir pekan](figures/weekday_vs_weekend.png)

**Gambar 4.5. Perbandingan transaksi menurut arah.**

![Perbandingan transaksi menurut arah](figures/direction_comparison.png)

**Gambar 4.6. Distribusi jumlah observasi siap-model per koridor.**

![Distribusi jumlah observasi siap-model per koridor](figures/model_ready_coverage_distribution.png)

## 4.3 Pengembangan Model Artificial Intelligence

### 4.3.1 Formulasi Permasalahan dan Fitur

Permasalahan dirumuskan sebagai regresi terawasi untuk memperkirakan
`passenger_count`, yaitu jumlah transaksi tap-in tercatat pada tingkat
koridor, arah, tanggal, dan jam. Fitur yang digunakan meliputi identitas
koridor (`corridorID`), arah (`direction`), jam (`hour`), hari dalam minggu
(`day_of_week`), indikator akhir pekan (`is_weekend`), serta fitur historis
`lag_1`, `lag_24`, dan `rolling_3`. Informasi kartu, pembayaran, identitas
penumpang, target saat ini, serta kolom tanggal dan timestamp mentah tidak
dimasukkan sebagai prediktor langsung.

### 4.3.2 Pipeline dan Kandidat Model

Data siap-model diurutkan secara kronologis dan dibagi menjadi 80% data
pelatihan serta 20% data pengujian. Pipeline preprocessing memperlakukan
`corridorID` dan `direction` sebagai fitur kategorikal: nilai kosong diisi
menggunakan modus dan kategori diubah dengan one-hot encoding. Fitur lainnya
diproses sebagai numerik dengan imputasi median.

Tiga kandidat dibandingkan: `DummyRegressor` dengan strategi median sebagai
baseline, Linear Regression, dan Random Forest Regressor dengan 150 estimator,
`min_samples_leaf=2`, dan `random_state=42`. Kinerja pada data uji dihitung
dengan Mean Absolute Error (MAE), Root Mean Squared Error (RMSE), dan koefisien
determinasi (R²). Pemilihan model dilakukan berdasarkan RMSE terkecil.

### 4.3.3 Hasil Evaluasi

| Model | MAE | RMSE | R² |
|---|---:|---:|---:|
| Baseline median | 0,7481 | 0,9756 | -0,0386 |
| Linear Regression | **0,7144** | **0,8843** | **0,1466** |
| Random Forest Regressor | 0,7292 | 0,9073 | 0,1017 |

Berdasarkan hasil pada holdout, Linear Regression menghasilkan RMSE terendah,
yaitu 0,8843, sehingga model tersebut dipilih untuk layanan prediksi aplikasi.
Nilai MAE sebesar 0,7144 menunjukkan rerata selisih absolut prediksi terhadap
target pada satuan transaksi per grup jam-rute-arah. Nilai R² sebesar 0,1466
menunjukkan bahwa kemampuan model dalam menjelaskan variasi target masih
terbatas. Oleh sebab itu, hasil diperlakukan sebagai baseline eksperimental,
bukan sebagai bukti bahwa model siap digunakan untuk keputusan operasional.

Pembagian data yang tercatat terdiri atas 8.955 baris pelatihan dan 2.239 baris
pengujian. Periode pelatihan tercatat sampai 24 April 2023 pukul 20.00,
sedangkan periode uji dimulai pada waktu yang sama dan berakhir 30 April 2023
pukul 09.00. Karena pembagian dibuat berdasarkan batas jumlah baris setelah
pengurutan, bukan pemisahan eksplisit seluruh timestamp yang sama, evaluasi
lanjutan sebaiknya memisahkan data berdasarkan timestamp agar batas pengujian
sepenuhnya berada setelah batas pelatihan.

## 4.4 Implementasi Sistem

### 4.4.1 Arsitektur Aplikasi

Sistem diimplementasikan sebagai aplikasi web dengan Laravel, layanan inferensi
FastAPI, dan basis data MySQL. Pada konfigurasi Docker Compose, permintaan
browser diterima Nginx pada port aplikasi, kemudian diteruskan ke Laravel.
Laravel bertanggung jawab merender antarmuka, memvalidasi parameter prediksi,
mengakses data tersimpan, dan meneruskan permintaan inferensi ke FastAPI pada
jaringan internal Docker. FastAPI memuat pipeline Linear Regression terlatih
dan mengembalikan hasil prediksi dalam format JSON. Vite digunakan untuk aset
front-end selama pengembangan; Quick Tunnel dapat digunakan secara opsional
untuk demonstrasi HTTPS.

### 4.4.2 Alur Prediksi pada Antarmuka

Pengguna membuka menu **Prediksi**, kemudian memilih rute, arah, tanggal, dan
jam pada halaman Prediksi Permintaan Penumpang. Laravel memvalidasi bahwa rute
dan tanggal terisi, arah bernilai 0 atau 1, dan jam berada pada rentang 0--23.
Permintaan yang valid diteruskan ke endpoint `POST /predict` milik FastAPI.
Apabila inferensi berhasil, halaman menampilkan estimasi transaksi tap-in per
jam dan nama model. Riwayat prediksi juga disimpan sebagai bagian dari fitur
aplikasi.

Halaman hasil menyatakan bahwa prediksi merupakan estimasi permintaan dan
bukan okupansi bus atau jumlah penumpang aktual. Jika rute tidak didukung atau
layanan model tidak dapat memberikan prediksi, informasi tersebut tidak boleh
ditafsirkan sebagai data permintaan nol.

### 4.4.3 Implementasi Smart Nearby Transit

Fitur opsional Smart Nearby Transit menampilkan halte yang memiliki koordinat
sumber dan memungkinkan pengguna mencari halte dalam radius tertentu melalui
lokasi demo, pemilihan manual pada peta, atau geolokasi browser setelah
pengguna menekan tombol persetujuan. Aplikasi menampilkan pilihan rute, arah,
dan jam untuk memberikan konteks permintaan. Untuk rute yang didukung, sistem
menggunakan estimasi model FastAPI; jika tidak, sistem dapat menampilkan rerata
historis rute-arah-jam.

Koordinat lokasi pengguna tetap berada di browser dan tidak dikirim ke Laravel
atau disimpan dalam basis data. Koordinat halte berasal dari sumber data dan
belum diverifikasi secara independen terhadap GTFS. Informasi permintaan
ditampilkan pada tingkat rute dan arah, bukan pada tingkat halte; peta juga
tidak menyajikan posisi kendaraan secara langsung.

Tangkapan layar langkah penggunaan AI dan fitur opsional tersebut tersedia pada
folder `reports/figures/` dengan nama `01-buka-aplikasi-dan-dasbor.png` sampai
`08-smart-nearby-hasil.png`. Sisipkan gambar yang relevan pada subbab
implementasi atau subbab penggunaan, lalu sesuaikan nomor caption dengan
urutan pada naskah akhir.

## 4.7 Pembahasan dan Keterbatasan

Hasil menunjukkan bahwa data transaksi tap-in dapat digunakan untuk membangun
baseline regresi pada tingkat koridor, arah, dan jam. Dalam pengujian yang
tersedia, Linear Regression mengungguli baseline median dan Random Forest
berdasarkan MAE dan RMSE. Namun, R² yang relatif rendah menunjukkan bahwa
sebagian besar variasi target belum dijelaskan oleh fitur yang digunakan.
Dengan demikian, model lebih tepat diposisikan sebagai demonstrasi alur
prediksi dan eksperimen awal daripada alat prediksi operasional.

Interpretasi harus memperhatikan beberapa keterbatasan berikut.

1. **Definisi target.** `passenger_count` menghitung transaksi tap-in yang
   tercatat. Variabel ini tidak mengukur penumpang di dalam kendaraan,
   keterisian bus, antrean halte, atau jumlah orang yang bepergian.
2. **Cakupan waktu.** Data hanya mencakup April 2023. Periode satu bulan belum
   cukup untuk menyimpulkan pola musiman tahunan atau memastikan kinerja pada
   periode operasional lain.
3. **Kelengkapan observasi.** Jam tanpa transaksi tercatat dipertahankan sebagai
   tidak diketahui, bukan nol. Cakupan 1--2 April sangat rendah, sementara
   jumlah pada 13--14 April jauh lebih tinggi; penyebab perbedaan tersebut
   tidak dapat dipastikan dari dataset yang tersedia.
4. **Ketimpangan antar koridor.** Sebanyak 20 koridor memiliki kurang dari 20
   observasi siap-model dan 115 koridor memiliki kurang dari 50 observasi.
   Ketersediaan data yang terbatas mengurangi dasar untuk evaluasi yang andal
   per koridor.
5. **Evaluasi temporal.** Holdout kronologis yang tersedia dibuat dengan batas
   jumlah baris. Timestamp batas yang sama tercatat pada rentang pelatihan dan
   pengujian, sehingga evaluasi lanjutan sebaiknya memisahkan seluruh grup
   timestamp dan diuji pada periode yang benar-benar lebih baru.
6. **Generalisasi.** Nilai metrik hanya berlaku untuk populasi dan periode uji
   yang dievaluasi. Nilai tersebut tidak membuktikan bahwa prediksi akurat pada
   masa depan, rute yang jarang tercatat, atau kondisi layanan yang berbeda.
7. **Fitur lag.** Fitur historis yang tersedia cocok dengan offset kalender
   yang diharapkan pada semua baris siap-model saat ini. Namun, konstruksinya
   berbasis pergeseran baris pada panel; pengujian tambahan diperlukan apabila
   pola missing-hour pada data baru berbeda.
8. **Informasi halte dan lokasi.** Koordinat halte merupakan koordinat yang
   dilaporkan sumber dan belum diverifikasi secara independen. Smart Nearby
   Transit bukan layanan informasi kendaraan langsung; tile peta eksternal
   dapat menerima informasi area peta yang sedang ditampilkan.

Berdasarkan keterbatasan tersebut, hasil penelitian ini perlu disajikan dengan
batas interpretasi yang jelas. Peningkatan berikutnya dapat mencakup periode
data yang lebih panjang, pemeriksaan kelengkapan sumber, evaluasi berbasis
timestamp yang sepenuhnya terpisah, analisis per koridor dengan cakupan memadai,
serta pengujian pada data terbaru. Sampai validasi tersebut dilakukan, nilai
model sebaiknya dipahami sebagai estimasi transaksi tap-in historis, bukan
okupansi aktual maupun ramalan operasional.

## Sumber Internal untuk Verifikasi

- `reports/eda_findings.md`
- `reports/m3_1_validation.md`
- `reports/m2_temporal_audit.md`
- `MODEL_DOCUMENTATION.md`
- `SYSTEM_ARCHITECTURE.md`
- `TESTING_REPORT.md`
- `src/preprocessing.py`
- `src/train.py`
