# Dokumentasi Keamanan & Audit — CargoTrace Maritime

Dokumen ini merangkum arsitektur kontrol keamanan aplikasi web, REST API, basis data, integrasi XML/RSS eksternal, serta hasil pemeriksaan kerentanan dependensi (`composer audit`).

---

## 1. Kontrol Autentikasi & Manajemen Sesi

- **Hashing Kata Sandi**: Menggunakan Laravel password casting (`bcrypt` / `Hash::make`). Aturan pembuatan user Admin/Operator via CLI (`cargotrace:create-user`) mewajibkan panjang minimum 12 karakter dengan kombinasi huruf dan angka.
- **Perlindungan Pendaftaran Publik (`RegisteredUserController` & `AuthController`)**:
  - `role` tidak diterima dari input klien; setiap registrasi publik dipaksa memiliki `role = 'customer'` dan `is_active = true` melalui `forceFill`.
  - Diuji otomatis melalui `AuthSecurityTest::registration_cannot_assign_admin_role`.
- **Validasi Status Akun Aktif (`EnsureUserIsActive`)**:
  - Akun dengan `is_active = false` ditolak saat login web/API dan langsung dikeluarkan (*session invalidate + token delete*) apabila dinonaktifkan oleh Admin saat masih memiliki sesi aktif.
- **Rate Limiting**:
  - Web Login & Forgot/Reset Password dibatasi `throttle:5,1`; Web Register dibatasi `throttle:3,1`.
  - API Login dibatasi `throttle:api-login` dan mengembalikan kode `429` saat melebihi ambang percobaan.
- **Reset Kata Sandi & Pencabutan Token**:
  - Saat kata sandi direset (`NewPasswordController`), seluruh token akses Sanctum sebelumnya dicabut (`PasswordReset` security guard, terverifikasi oleh `RbacSecurityTest`).

---

## 2. Kontrol Akses Berbasis Peran (RBAC) & Pencegahan IDOR

Setiap resource bisnis dilindungi pada dua lapis (Middleware route + Eloquent Policy):
1. **Route Role Guard (`EnsureUserHasRole`)**: Mengembalikan `403` baik pada request Blade maupun JSON API apabila peran user tidak masuk dalam daftar izin route.
2. **Kepemilikan Baris Data (`Policy` & `scopeVisibleTo`)**:
   - `ShipmentPolicy`: Customer hanya melihat pengiriman miliknya (`customer_id === user->id`); Operator hanya melihat/mengubah tracking pada pengiriman dengan `operator_id === user->id`.
   - `ContainerPolicy` & `ManifestPolicy`: Mewarisi pemeriksaan kepemilikan relasi `shipment`.
   - `ShipmentExceptionPolicy`: Customer hanya melihat kendala pada pengiriman miliknya; Operator hanya memperbarui kendala dengan `assigned_to === user->id` dan tidak dapat memindahkan penugasan.
   - `UserPolicy`: Hanya `admin` aktif yang dapat mengelola pengguna; mencegah penonaktifan/penurunan/penghapusan diri sendiri (`cannot_self_deactivate`) dan mencegah menonaktifkan/menghapus admin aktif terakhir (`cannot_modify_last_admin`).
3. **Pertahanan Berlapis Controller API (Hasil Perbaikan Audit)**:
   - `ShipmentApiController::destroy()` memeriksa `can('delete', $shipment)` secara eksplisit dan menolak penghapusan pengiriman yang sudah memiliki riwayat tracking atau exception (`422`).
   - `ResourceApiController::storeCarrier()` dan `storeLocation()` menegakkan `isAdmin()` di dalam method serta mencatat `AuditLog`.
4. **Otorisasi WebSocket Channel (`routes/channels.php`)**:
   - Seluruh channel broadcast (`App.Models.User.{id}`, `shipment.{shipmentId}`, `admin.dashboard`, `maritime.news`) bersifat **private** dan memvalidasi status `is_active` beserta kepemilikan/peran pengguna.

---

## 3. Header Keamanan HTTP & Proteksi Serangan Web

- **CSRF Protection**: Seluruh form web Laravel memakai token `@csrf` serta cookie sesi aman; API stateful menggunakan mekanisme `sanctum/csrf-cookie` dan Bearer token.
- **Security Headers (`SecurityHeadersMiddleware`)**: Diterapkan global untuk mencegah *clickjacking* (`X-Frame-Options: SAMEORIGIN`), MIME sniffing (`X-Content-Type-Options: nosniff`), kebocoran referrer (`Referrer-Policy`), dan membatasi izin browser (`Permissions-Policy`).
- **Pencegahan XML External Entity (XXE) (`MaritimeNewsService`)**: Parsing RSS/Atom pihak ketiga mengaktifkan flag `LIBXML_NONET` untuk mencegah pengambilan entitas jaringan/berkas lokal saat memproses XML.
- **Sanitasi Audit Log**: Pencatatan perubahan pengguna (`Admin\UserManagementController`, `UserApiController`) mengecualikan `password` dan token rahasia agar tidak pernah tersimpan di tabel `audit_logs`.

---

## 4. Audit Dependensi, Kebocoran Rahasia & Praktik `.gitignore`

- **Composer Security Audit (`composer audit`)**: Dijalankan pada Desember 2026 terhadap `composer.lock` menghasilkan **`No security vulnerability advisories found`**.
- **Perlindungan Berkas Rahasia**:
  - `.env` dan `.env.production` sudah diabaikan oleh `.gitignore` dan tidak terlacak di indeks Git (`git ls-files`).
  - Selama audit akhir, `.gitignore` diperkuat dengan menambahkan aturan `*.bak` dan `/database/backups/` agar cadangan sementara `.env.before-login-fix.bak` dan file `.sql` tidak pernah ikut tersimpan ke GitHub secara tidak sengaja.
  - Halaman UI dan respons API AIS dijamin tidak pernah mengekspose `CARGOTRACE_AIS_API_KEY` (diverifikasi oleh `OpenWatersAisTest::test_ais_rbac_restricts_customer_refresh_unauthorized_vessels_and_never_leaks_api_key`).
- **Rekomendasi Tambahan Pasca-Audit**:
  - Apabila berkas arsip cadangan `.env.before-login-fix.bak` atau `CargoTrace_Manual_Security_Patch.zip` sudah tidak diperlukan di masa depan, pindahkan ke brankas terenkripsi di luar folder htdocs publik dan tetap jaga `.env` terpisah antara lokal vs produksi (rotasi `APP_KEY`, `DB_PASSWORD`, dan `REVERB_APP_SECRET` saat berpindah lingkungan).
