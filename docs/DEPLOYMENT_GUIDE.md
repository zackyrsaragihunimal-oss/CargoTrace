# Panduan Deployment, Produksi & Analisis Hosting Gratis (Anggaran Rp0) — CargoTrace Maritime

Dokumen ini berisi daftar periksa penyebaran aplikasi secara aman serta **evaluasi jujur kesiapan hosting gratis (anggaran Rp0)** berdasarkan arsitektur teknis aktual CargoTrace Maritime (PHP 8.2+, Laravel 12, MariaDB, Node/Vite, Scheduler, dan Reverb WebSocket).

> **Catatan Kepatuhan:** Tidak ada deployment ke cloud, aktivasi uji coba berbayar, perubahan database MariaDB ke mesin lain, maupun pembelian domain yang dilakukan tanpa persetujuan eksplisit pemilik proyek.

---

## 1. Daftar Periksa Pra-Deployment

1. **Lingkungan PHP**: Pastikan server memiliki PHP `>= 8.2` beserta ekstensi `pdo_mysql`, `mbstring`, `openssl`, `xml`, `simplexml`, `curl`, `tokenizer`, `ctype`, `fileinfo`, dan `bcmath`.
2. **Build Produksi Lokal / CI**:
   ```powershell
   composer install --no-dev --optimize-autoloader
   npm ci --omit=dev
   npm.cmd run build
   ```
3. **Konfigurasi Environment Aman (`.env` di Server)**:
   Salin dari `.env.production.example`, jangan pernah salin `.env` lokal atau mengunggah `.env` ke Git:
   - `APP_ENV=production`, `APP_DEBUG=false`
   - `APP_KEY=` dibuat unik via `php artisan key:generate`
   - `SESSION_SECURE_COOKIE=true` (jika menggunakan HTTPS)
   - `SANCTUM_STATEFUL_DOMAINS=domain-anda.example`
   - `CARGOTRACE_AIS_DRIVER=disabled` atau `openwaters` (gunakan `mock` hanya untuk demo akademik)
   - Bila server hosting gratis tidak mendukung daemon WebSocket jangka panjang: atur `BROADCAST_CONNECTION=log` dan kosongkan `VITE_REVERB_APP_KEY=` sebelum menjalankan `npm run build` agar antarmuka berjalan mulus tanpa error WebSocket.
4. **Migrasi & Seeding Aman (Jangan Pernah `migrate:fresh`)**:
   ```powershell
   mysqldump -u user_db -p nama_db > backup_sebelum_migrasi.sql
   php artisan migrate --force
   php artisan db:seed --class=DatabaseSeeder --force
   php artisan cargotrace:create-user
   ```
   *(Jalankan `php artisan db:seed --class=MaritimeDemoSeeder --force` hanya jika dibutuhkan data demo untuk presentasi).*

---

## 2. Evaluasi Realistis Platform Hosting Gratis (Anggaran Rp0, Berbekal GitHub)

Karena anggaran Rp0 dan sumber kode saat ini ada di **GitHub**, berikut perbandingan objektif kompatibilitas fitur CargoTrace terhadap platform hosting gratis yang umum tersedia:

| Platform (Tier Gratis) | Kompatibilitas PHP 8.2 / Docker | Database Gratis (`MySQL/MariaDB`) | Reverb WebSocket & Worker | Batas Gratis & Risiko Utama | Kesesuaian untuk CargoTrace |
| :--- | :---: | :--- | :--- | :--- | :--- |
| **Railway** (`Trial` / Free tier) | Baik (via Dockerfile PHP 8.2 + Nginx) | Mendukung service **MySQL** dalam proyek yang sama | Bisa jalan sebagai container terpisah, namun menghabiskan kuota RAM/kredit cepat | Kredit gratis terbatas (umumnya \$5 atau 30 hari tergantung tier akun; layanan *sleep* saat idle 5–10 menit; batas RAM ~512 MB). | **Paling kompatibel tanpa mengubah MariaDB/MySQL**, cocok untuk demo jangka pendek jika kuota masih tersedia. |
| **Render** (`Free Web Service`) | Baik (via Docker) | **Tidak ada MySQL/MariaDB gratis** (hanya PostgreSQL gratis yang **kadaluarsa / terhapus setelah 30 hari** + 14 hari masa tenggang) | Web service tidur setelah 15 menit idle; tidak ideal untuk worker/Reverb kontinu | Aplikasi *cold-start* lambat (~30–50 dtk); tidak menyediakan MariaDB/MySQL gratis dan disk bersifat ephemeral. | **Kurang sesuai tanpa mengubah database atau memakai DB eksternal terpisah**, plus risiko DB terhapus setelah 30 hari. |
| **Koyeb** (`Free / Starter`) | Baik (via GitHub + Docker) | Tidak menyediakan MySQL/MariaDB permanen gratis | 1 layanan Eco Web (`512 MB RAM`), tidur otomatis | Membutuhkan otorisasi kartu kredit (\$29 pre-auth verifikasi) pada akun baru tertentu; tidak murni tanpa kartu. | Tidak direkomendasikan bila tanpa kartu verifikasi. |
| **Fly.io** | Baik (via Docker) | Memerlukan konfigurasi volume/MySQL terkelola sendiri | Mendukung proses background | Menuntut registrasi kartu pembayaran meski berada pada batas pemakaian gratis. | Tidak cocok jika syarat mutlak tanpa kartu/biaya apapun. |
| **Shared Hosting Gratis (mis. InfinityFree)** | PHP tersedia (`8.2`), tanpa Composer/CLI SSH & Docker | MySQL gratis 5 GB | **Tidak mendukung** `artisan queue:work`, `schedule:run` 5 menit, maupun Reverb WebSocket | Document root terkunci di `htdocs` (perlu penyesuaian/pemindahan dari `public/`); batas 50.000 hits/hari; tidak ada eksekusi CLI `npm run build` di server. | Hanya bisa untuk tampilan statis/CRUD dasar bila aset di-build lokal dulu, **tanpa** fitur background sync/Reverb otomatis. |

---

## 3. Kesimpulan & Rekomendasi Strategis Hosting Rp0

1. **Pertahankan MariaDB untuk Local Demo / Tugas Akhir**: Karena presentasi kuliah dijalankan di lingkungan lokal XAMPP (PHP 8.2 + MariaDB + Reverb + Scheduler penuh) dengan performa instan tanpa risiko *sleep* atau kuota habis di tengah presentasi, **demonstrasi lokal XAMPP adalah konfigurasi paling andal**.
2. **Opsi Terbaik jika Ingin Live URL Gratis untuk Pengujian**: Gunakan **Docker + GitHub** ke penyedia dengan MySQL terpasang (mis. tier gratis awal Railway apabila akun GitHub Anda mendapatkan kuota gratis tanpa kartu, ATAU pasangkan container Web PHP/Laravel stateless di Render/Koyeb dengan MySQL eksternal gratis, sambil mengatur `BROADCAST_CONNECTION=log` dan `SYNC` berita lewat GitHub Actions *scheduled curl* atau tombol manual Admin).
3. **Jangan Mengubah Mesin Database Secara Sepihak**: Beberapa migrasi dan query scope (`COALESCE`, `DECIMAL`, skema indeks) saat ini diuji dan divalidasi di **MariaDB 10.4.32** dan **SQLite** (test suite). Pemindahan paksa ke PostgreSQL berisiko memunculkan isu SQL dialect sebelum diuji ulang penuh dan belum disetujui pemilik proyek.

---

## 4. Konfigurasi VPS / Shared Hosting Standar (Referensi Produksi Penuh)

Apabila di masa mendatang dipindahkan ke VPS Ubuntu/Debian dengan Nginx + PHP-FPM + MariaDB:
- Arahkan Nginx `root` ke `/var/www/cargotrace/public` dengan blok blokir berkas tersembunyi (`location ~ /\.(?!well-known).* { deny all; }`).
- Jalankan `php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan storage:link`.
- Aktifkan Cron Scheduler setiap menit (`* * * * * php /var/www/cargotrace/artisan schedule:run >> /dev/null 2>&1`) agar berita RSS maritim tetap tersinkronisasi setiap 5 menit.
- Gunakan Supervisor untuk `php artisan queue:work` dan `php artisan reverb:start` bila fitur WebSocket aktif penuh.
