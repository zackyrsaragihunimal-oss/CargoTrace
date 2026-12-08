# Panduan Troubleshooting — CargoTrace Maritime

Dokumen ini merangkum diagnosa cepat dan solusi aman atas kendala operasional yang paling mungkin muncul saat mengembangkan, menguji, atau mendemonstrasikan **CargoTrace Maritime**.

---

## 1. Masalah Aset Frontend & Tampilan Tidak Berubah (`Vite Manifest` / `Blade Cache`)

- **Gejala**: Gaya visual tampak polos, CSS terbaru tidak termuat, atau muncul `Vite manifest not found at: public/build/manifest.json`.
- **Penyebab**: Bundle produksi belum dibangun atau cache Blade/Laravel lama masih aktif.
- **Solusi**:
  ```powershell
  npm.cmd run build
  php artisan view:clear
  php artisan cache:clear
  php artisan view:cache
  php artisan view:clear
  ```
  *Pastikan tidak ada berkas `public/hot` tertinggal jika menjalankan server produksi/statis tanpa `npm run dev`.*

---

## 2. Kesalahan Login Berulang (`HTTP 429 Too Many Requests`)

- **Gejala**: Form login web atau endpoint `POST /api/login` menolak percobaan login dengan kode `429`.
- **Penyebab**: Middleware rate limiter aktif (`throttle:5,1` pada web login; `throttle:api-login` pada API login) terpicu setelah terlalu banyak percobaan dari IP yang sama dalam 1 menit.
- **Solusi**: Tunggu 60 detik atau bersihkan cache limiter lokal pada lingkungan pengembangan menggunakan `php artisan cache:clear`.

---

## 3. Cuaca Pelabuhan Menampilkan `"Data cuaca eksternal sedang tidak tersedia"`

- **Gejala**: Kartu cuaca pada Detail Pelabuhan atau Detail Pengiriman berstatus offline.
- **Penyebab**:
  1. Koneksi internet/DNS mesin lokal sedang memutus akses ke `api.open-meteo.com` atau melewati batas `CARGOTRACE_EXTERNAL_API_TIMEOUT` (default `5` detik).
  2. Pelabuhan tidak memiliki nilai `latitude` / `longitude`.
- **Solusi**:
  - Periksa koordinat pelabuhan di `/ports/{id}/edit`.
  - Mulai audit Desember 2026, error gagal tidak lagi tersimpan di cache selama 15 menit; begitu jaringan pulih dan halaman dimuat ulang, `ExternalWeatherService` langsung mengambil data terbaru kembali.

---

## 4. AIS Menampilkan Label Ungu `SIMULATED / MOCK AIS — Bukan Data Kapal Nyata`

- **Gejala**: Posisi kapal pada peta dan kartu AIS berstatus simulasi atau bertipe `UNAVAILABLE`.
- **Penyebab**: `.env` lokal menggunakan `CARGOTRACE_AIS_DRIVER=mock` (mode demonstrasi tanpa mengarang data nyata) atau `openwaters` belum tersambung ke host `ais.openwaters.io`.
- **Solusi**:
  - Untuk demonstrasi akademik offline/lokal, kondisi ini disengaja agar sistem jujur terhadap sumber data.
  - Untuk menyambungkan telemetry nyata bila jaringan mengizinkan: ubah `CARGOTRACE_AIS_DRIVER=openwaters` di `.env`, opsional isi `CARGOTRACE_AIS_API_KEY`, lalu jalankan `php artisan ais:stream-worker`.

---

## 5. Berita Maritim Tidak Bertambah

- **Gejala**: Daftar berita tidak bertambah otomatis tanpa menekan tombol sinkron.
- **Penyebab**: Sinkronisasi RSS (`maritime:news-sync`) berjalan tiap 5 menit via `php artisan schedule:run`, sedangkan di XAMPP Windows scheduler belum tentu dijalankan oleh Task Scheduler secara bawaan.
- **Solusi**:
  - Jalankan sinkronisasi manual dengan akun Admin/Operator via tombol **`Sinkronkan Berita Resmi`** di antarmuka, atau melalui terminal:
    ```powershell
    php artisan maritime:news-sync --force
    ```
  - Untuk pengujian berkala lokal, jalankan `php artisan schedule:work` di terminal terpisah.

---

## 6. Operator Melihat `403 Forbidden` pada Pengiriman atau Exception

- **Gejala**: Akun Operator mendapat respons `403` saat membuka detail shipment atau memperbarui status kendala.
- **Penyebab**: Secara kebijakan keamanan IDOR, Operator hanya boleh mengakses shipment di mana `operator_id` sesuai dengan ID-nya, serta hanya dapat memperbarui exception di mana `assigned_to` ditetapkan kepada dirinya oleh Admin. *(Untuk shipment yang dibuat sendiri oleh Operator, perbaikan terbaru sudah otomatis mengisi `operator_id` ke pembuat).*
- **Solusi**: Masuk sebagai Admin, buka **Detail Pengiriman** atau **Masalah Pengiriman**, lalu tugaskan Operator yang bersangkutan.

---

## 7. Server Uji PHPUnit vs Basis Data Utama MariaDB

- **Catatan Penting**: File `phpunit.xml` mengonfigurasi PHPUnit memakai SQLite `:memory:` agar data `cargotrace_db` di MariaDB tidak terganggu saat tes berjalan.
- **Peringatan Keras**: Jangan pernah menjalankan `php artisan migrate:fresh` atau `php artisan db:wipe` tanpa memeriksa `DB_DATABASE` atau membuat `mysqldump` terlebih dahulu. Cadangan pra-ubah tersimpan aman di `database/backups/cargotrace_db_20261207_pre_final.sql`.
