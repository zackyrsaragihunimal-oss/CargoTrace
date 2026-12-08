# Panduan Peran (Admin, Operator, Customer) & Skenario Demonstrasi — CargoTrace Maritime

Dokumen ini menjabarkan matriks hak akses, alur operasional standar untuk ketiga peran (**Admin**, **Operator**, **Customer**), serta urutan demonstrasi sistem untuk presentasi akademik **Program Studi Sistem Informasi, Universitas Malikussaleh, Semester 3, Kelas A(2)**.

> **Kebijakan Keamanan Kredensial:** Dokumen ini tidak mencantumkan kata sandi ataupun token rahasia apa pun. Untuk membuat akun Administrator atau Operator baru di lingkungan demonstrasi, jalankan `php artisan cargotrace:create-user`. Untuk akun pelanggan demo hasil seeder (`customer.maritime01@cargotrace-demo.test` s.d. `customer.maritime50@cargotrace-demo.test`), gunakan nilai variabel environment `CARGOTRACE_DEMO_PASSWORD` yang Anda konfigurasikan sendiri di `.env` lokal.

---

## 1. Matriks Hak Akses Role-Based Access Control (RBAC)

| Kemampuan Sistem | Admin | Operator | Customer |
| :--- | :---: | :---: | :---: |
| Dasbor Statistik Platform Global (`/dashboard`) | Ya | Terbatas tugas sendiri | Terbatas milik sendiri |
| Manajemen Pengguna & Status Aktif (`/admin/users`) | Ya | Tidak (`403`) | Tidak (`403`) |
| CRUD Kapal (`/vessels`) & Pelabuhan (`/ports`) | Ya | Lihat + Refresh AIS saja | Lihat saja |
| Buat & Ubah Jadwal Voyage (`/voyages`) | Ya | Ya (Hapus khusus Admin) | Lihat saja |
| Daftar & Detail Pengiriman (`/shipments`) | Semua data | Hanya `operator_id` miliknya | Hanya `customer_id` miliknya |
| Buat Pengiriman (`/shipments/create`) | Ya | Ya (`operator_id` otomatis ke pembuat) | Tidak (`403`) |
| Edit / Batalkan / Hapus Pengiriman & Tugaskan Operator | Ya | Tidak (`403`) | Tidak (`403`) |
| Kelola Kontainer (`/containers`) & Manifes (`/manifests`) | Semua data | Hanya pada pengiriman miliknya | Lihat milik sendiri (`show` dilindungi policy) |
| Tambah Event Tracking (`/shipments/{id}/tracking`) | Semua data | Hanya pada pengiriman miliknya | Tidak (`403`) |
| Kelola Kendala (`/exceptions`) | Lapor, Tugaskan, Ubah Status | Lapor (miliknya), Ubah Status (`assigned_to` miliknya) | Lihat milik sendiri saja |
| Sinkronisasi Berita Maritim (`POST /maritime-news/sync`) | Ya | Ya | Lihat berita & baca sumber asli |
| Lihat Cuaca Pelabuhan & Notifikasi Pribadi | Ya | Ya | Ya |

---

## 2. Panduan Kerja Administrator

1. **Penyiapan Master Data**:
   - Buka **Manajemen Pengguna (`/admin/users`)** untuk memverifikasi akun Operator dan Customer aktif.
   - Buka **Pelabuhan Laut (`/ports`)** dan **Armada Kapal (`/vessels`)** untuk memastikan pelabuhan asal/tujuan serta kapal kontainer berstatus `ACTIVE`.
   - Buka **Pelayaran & Jadwal (`/voyages/create`)** untuk membuat jadwal pelayaran (`VOY-...`), memilih kapal, pelabuhan asal/tujuan, serta pelabuhan transit berurutan (`voyage_stops`).
2. **Pembuatan Booking & Penugasan Operator**:
   - Buka **Buat Pengiriman (`/shipments/create`)**, pilih Pelanggan, Pelayaran/Carrier, Pelabuhan Asal & Tujuan (daftar memprioritaskan pelabuhan laut aktif), tautkan Voyage (yang otomatis mewariskan `vessel_id` bila dibiarkan kosong), isi B/L, berat/volume, serta rincian barang opsional.
   - Pada halaman **Detail Pengiriman**, pilih **Operator Bertugas** di kartu *Penugasan Operator Pengiriman* agar operator dapat langsung mengakses pengiriman tersebut.
3. **Pelengkapan Kontainer & Manifes Kepabeanan**:
   - Tambahkan **Kontainer ISO** (`/containers/create`) dan **Manifes B/L** (`/manifests/create`) terkait pengiriman; jumlah kontainer pada shipment (`container_count`) otomatis diperbarui.
4. **Pengawasan & Manajemen Kendala**:
   - Pantau grafik tren 7 hari, pengiriman terlambat (*Delayed*), dan **Masalah Pengiriman (`/exceptions`)**. Tugaskan exception terbuka seperti `DEPARTURE_DELAY` kepada operator untuk diselesaikan.

---

## 3. Panduan Kerja Operator Logistik

1. **Pemantauan Tugas Harian**:
   - Dasbor Operator menampilkan ringkasan pengiriman yang ditugaskan (`operator_id`), kendala yang ditugaskan (`assigned_to`), peta koridor aktif, pemantauan cuaca pelabuhan interaktif, serta berita maritim resmi.
2. **Pembuatan atau Penanganan Pengiriman**:
   - Bila Operator membuat shipment baru dari `/shipments/create` maupun `POST /api/shipments`, sistem otomatis menetapkan `operator_id` ke akun operator pembuat sehingga operator langsung dapat melihat detailnya, mencatat tracking, dan mendaftarkan kontainer tanpa terblokir otorisasi.
3. **Pencatatan Milestone Pelacakan Kronologis**:
   - Pada **Detail Pengiriman**, gunakan panel **Riwayat Pelacakan** secara berurutan:
     1. `BOOKING_CONFIRMED` -> Status berubah ke `Terdaftar` (`BOOKED`).
     2. `LOADING` -> Status berubah ke `Sudah Dijemput` (`PICKED_UP`).
     3. `VESSEL_DEPARTED` -> Status berubah ke `Dalam Perjalanan` (`IN_TRANSIT`). *Catatan*: Jika waktu keberangkatan aktual melebihi ambang keterlambatan jadwal (`>= 60` menit), sistem otomatis menggeser ETA, menerbitkan exception `DEPARTURE_DELAY`, dan mengirim notifikasi keterlambatan ke pelanggan.
     4. `PORT_ARRIVAL` -> Jika lokasi berada di pelabuhan transit status tetap `IN_TRANSIT`; jika cocok dengan pelabuhan tujuan, status menjadi `Telah Tiba` (`ARRIVED`).
     5. `DELIVERED` -> Status akhir `Terkirim` (`DELIVERED`).
4. **Resolusi Kendala**:
   - Buka menu **Masalah Pengiriman (`/exceptions`)**, ubah status kendala yang ditugaskan menjadi `IN_REVIEW` atau `RESOLVED` disertai catatan penyelesaian.

---

## 4. Panduan Kerja Pelanggan (Customer)

1. **Memantau Pengiriman Pribadi**:
   - Masuk ke **Dasbor Pelanggan** untuk melihat status pengiriman aktif, grafik status, peta koridor laut Indonesia milik sendiri, notifikasi terbaru, dan ringkasan **JEK Live Assistant**.
2. **Memeriksa Detail Dokumen & Cuaca**:
   - Buka nomor pengiriman pada menu **Pengiriman (`/shipments`)** untuk memeriksa:
     - Rute peta dan riwayat milestone pelacakan.
     - Cuaca pelabuhan asal, tujuan, dan transit (Open-Meteo).
     - Status AIS kapal pengangkut (termasuk label simulasi `MOCK AIS` apabila mode demo aktif).
     - Rincian barang, kontainer terkait (`/containers/{id}`), manifes & status bea cukai (`/manifests/{id}`), dan riwayat kendala.
3. **Mengakses Berita & Notifikasi**:
   - Gunakan menu **Notifikasi (`/notifications`)** untuk membaca peringatan perubahan status atau keterlambatan keberangkatan (dukungan `Tandai Dibaca`) dan menu **Berita Maritim (`/maritime-news`)** untuk berita pelayaran terkini.

---

## 5. Alur Demonstrasi Presentasi Akademik (End-to-End 10 Menit)

1. **Menit 0–2 (Login & Pengenalan Platform)**: Tunjukkan `/login` dengan antarmuka split maritim, toggle bahasa `ID` / `EN`, lalu login sebagai **Administrator**. Jelaskan KPI dasbor (`62` pengiriman, `52` pelanggan, `8` kapal, `21` pelabuhan laut aktif, `6` voyage), peta koridor Indonesia, berita maritim resmi, dan asisten **JEK**.
2. **Menit 2–4 (Master Maritim & Cuaca Pelabuhan)**: Buka `/vessels/1` (spesifikasi kapal & kartu AIS dengan pengungkapan jujur `MOCK_AIS`), `/ports/4` (Tanjung Priok dengan foto terverifikasi & kartu **Cuaca Open-Meteo + Tinggi Gelombang**), serta `/voyages/1` (urutan `voyage_stops`).
3. **Menit 4–6 (Skenario Pembuatan Pengiriman & Kontainer oleh Admin)**: Tunjukkan daftar pengiriman `/shipments` (pencarian & filter terlambat), buat booking uji singkat (atau tunjukkan detail pengiriman yang terhubung voyage, kontainer, dan manifes B/L), lalu tunjukkan penugasan Operator.
4. **Menit 6–8 (Alur Operasional Operator & Deteksi Keterlambatan)**: Login sebagai **Operator**, tampilkan isolasi tugas, catat milestone pelacakan, simulasikan keterlambatan keberangkatan `>= 60` menit untuk menunjukkan pergeseran ETA otomatis serta pembuatan exception `DEPARTURE_DELAY`, dan selesaikan exception tersebut.
5. **Menit 8–10 (Perspektif Customer, Isolasi IDOR & Penutup Pengujian)**: Login sebagai **Customer**, tunjukkan notifikasi keterlambatan yang masuk dan visibilitas lengkap pengiriman miliknya tanpa tombol edit/admin, uji akses URL/ID milik pelanggan lain untuk membuktikan proteksi `403 Forbidden`, lalu tutup dengan hasil `php artisan test --no-ansi` (`99 passed / 937 assertions`).
