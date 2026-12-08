# Panduan Pengguna Umum (User Manual) — CargoTrace Maritime

Panduan ini membantu pengguna memahami navigasi antarmuka, pengelolaan profil bahasa, pelacakan kargo laut, serta pemanfaatan **JEK Live Assistant** pada aplikasi web **CargoTrace Maritime**.

---

## 1. Memulai & Mengakses Sistem

### Halaman Masuk (`/login`) dan Pendaftaran (`/register`)
1. Buka URL aplikasi di browser (misal `http://127.0.0.1:8000/login`).
2. Pilih bahasa antarmuka pada tombol **`ID` / `EN`** di pojok kanan atas jika diperlukan.
3. Masukkan **Alamat Email** dan **Kata Sandi** akun aktif Anda, lalu tekan tombol **`Masuk ke CargoTrace`**.
4. Pengguna baru berjenis **Pelanggan (Customer)** dapat mendaftar melalui tautan **`Daftar sekarang`**. Untuk keamanan, akun baru otomatis mendapat role `customer`.
5. Bila lupa kata sandi, gunakan tautan **`Lupa kata sandi?`** untuk mengirimkan tautan pemulihan.

---

## 2. Pengenalan Tata Letak Antarmuka

Antarmuka CargoTrace Maritime terbagi atas tiga area utama yang responsif di desktop maupun ponsel (`390px` ke atas):
- **Sidebar Kiri (Navy)**: Berisi menu navigasi sesuai peran pengguna (*Dasbor*, *Pengiriman*, *Masalah Pengiriman*, *Notifikasi*, serta grup *Master Maritim*: *Pelayaran & Jadwal*, *Armada Kapal*, *Pelabuhan Laut*, *Kontainer*, *Manifes & B/L*, *Berita Maritim*, dan *Manajemen Pengguna* khusus Admin), ditambah tombol **`Keluar`** di bagian bawah.
- **Topbar Atas**: Menampilkan judul halaman aktif, kotak pencarian cepat pengiriman/kapal/pelabuhan, ikon lonceng notifikasi, tombol dwibahasa **`ID | EN`**, serta informasi pengguna yang sedang login.
- **Area Konten Utama**: Menampilkan banner ringkasan halaman, kartu KPI metrik terukur, tabel data dengan filter & pagination, peta interaktif, dan kartu informasi cuaca/AIS.

---

## 3. Menggunakan Modul Informasi Maritim

### A. Peta Rute Pengiriman & Pelacakan Kronologis
- Pada halaman **Detail Pengiriman (`/shipments/{id}`)**, peta interaktif **Leaflet** menampilkan titik Pelabuhan Asal, titik singgah/tracking berkoordinat (bila sudah terekam), dan Pelabuhan Tujuan.
- Bagian **Riwayat Pelacakan** di kolom kanan menyajikan urutan kronologis status mulai dari *Konfirmasi Pemesanan*, *Barang Dijemput*, *Keberangkatan*, *Tiba di Lokasi*, hingga *Pengantaran*, lengkap dengan stempel waktu dan nama lokasi.

### B. Cuaca Pelabuhan & Gelombang Laut (`Open-Meteo`)
- Tersedia pada **Detail Pelabuhan (`/ports/{id}`)**, **Detail Pengiriman (`/shipments/{id}`)**, serta widget **Dasbor Operator**.
- Menampilkan kondisi langit, suhu (`°C`), kecepatan & arah angin (`km/h`), tinggi gelombang (`m`), kelembapan (`%`), waktu observasi, dan label jujur apakah data berasal langsung dari **`Live API`** atau **`Data Cache`**.

### C. Berita Maritim & Operasional Pelabuhan (`/maritime-news`)
- Menampilkan berita pelayaran terbaru dari **gCaptain** dan **The Maritime Executive**, dilengkapi badge status sumber (`ACTIVE` / `DELAYED` / `ERROR`), waktu pengambilan, tag pelabuhan/kategori, filter pencarian, serta tombol **`Baca Sumber Asli ->`** menuju situs resmi penerbit.

### D. Status Posisi Kapal & AIS
- Menampilkan posisi lintang/bujur, kecepatan (knot), haluan, status navigasi, serta sumber data AIS.
- Apabila sistem berjalan dalam mode demo lokal (`MOCK_AIS`), sistem secara eksplisit menampilkan lencana ungu **`SIMULATED / MOCK AIS — Bukan Data Kapal Nyata`** agar pengguna tidak keliru menganggap data simulasi sebagai posisi kapal aktual di laut.

---

## 4. Menggunakan JEK Live Assistant

Maskot **JEK** pada panel **JEK Live Assistant** di Dasbor berperan sebagai pemandu informasi dan FAQ operasional yang aman dan berbasis fakta:
- Klik tombol **`Ringkasan`** atau pilih **Topik Informasi Cepat** pada dropdown/pilihan topik yang tersedia untuk membaca ringkasan metrik sesuai akun Anda atau penjelasan istilah logistik laut (FCL/LCL, Bill of Lading, Incoterms, alur tracking, arti badge AIS).
- **Batasan Penting**: JEK tidak mengarang koordinat kapal, ETA fiktif, ataupun membocorkan data pengiriman milik pelanggan lain.
