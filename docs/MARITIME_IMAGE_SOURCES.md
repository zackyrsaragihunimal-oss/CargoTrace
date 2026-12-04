# Sumber & Verifikasi Foto Maritim Autentik — CargoTrace Maritime

Seluruh foto pelabuhan dalam aplikasi ini disimpan secara lokal di `public/images/maritime/ports/` dan dipetakan secara ketat berdasarkan kode `UN/LOCODE` melalui `config/maritime_media.php`. Aplikasi tidak pernah mengarang foto, tidak memakai gambar buatan AI sebagai dokumentasi lokasi asli, dan tidak menyubstitusi foto satu pelabuhan ke pelabuhan lain.

Lokasi dan kapal yang belum memiliki foto terverifikasi menampilkan placeholder profesional bertuliskan **Foto belum tersedia** (`Photo not available yet`) atau ilustrasi kategori kapal berlabel eksplisit.

---

## 1. Daftar Foto Pelabuhan Terverifikasi (20 Pelabuhan Laut)

### A. Pelabuhan Laut Indonesia (12 Terverifikasi)

| Lokasi/Kapal | Nama File | URL Sumber | Pemilik/Penerbit | Lisensi | Verifikasi | Tanggal Akses |
|---|---|---|---|---|---|---|
| Pelabuhan Tanjung Priok Jakarta (`IDTPP`) | `public/images/maritime/ports/id-tanjung-priok-jakarta.jpg` | https://commons.wikimedia.org/wiki/File:Tanjung_Priok_container_terminal_2006.jpg | Niels Johannes | CC BY-SA 4.0 (https://creativecommons.org/licenses/by-sa/4.0) | Terverifikasi melalui metadata Commons API (kategori *Port of Tanjung Priok*, GPS `-6.097402, 106.901961`) dan inspeksi visual dermaga serta crane kontainer. | 2026-12-04 |
| Pelabuhan Tanjung Perak Surabaya (`IDSUB`) | `public/images/maritime/ports/id-tanjung-perak-surabaya.jpg` | https://commons.wikimedia.org/wiki/File:CONTAINER_YARD_TPS_TANJUNG_PERAK_2012.jpg | Hernawan Widhi | CC BY 2.0 (https://creativecommons.org/licenses/by/2.0) | Terverifikasi melalui Commons API (kategori *Tanjung Perak / Port cranes in Surabaya*) dan inspeksi visual lapangan penumpukan TPS Surabaya. | 2026-12-04 |
| Pelabuhan Belawan Medan (`IDBLW`) | `public/images/maritime/ports/id-belawan-medan.jpg` | https://commons.wikimedia.org/wiki/File:Terminal_Peti_Kemas_Belawan_(preview).jpg | Pelindo 1 | CC BY-SA 4.0 (https://creativecommons.org/licenses/by-sa/4.0) | Terverifikasi melalui Commons API (penerbit resmi operator pelabuhan *Pelindo 1*, kategori *Belawan*) dan inspeksi visual foto udara dermaga petikemas & gantry crane. | 2026-12-04 |
| Makassar New Port / Pelabuhan Soekarno-Hatta (`IDMAK`) | `public/images/maritime/ports/id-makassar-soekarno-hatta.jpg` | https://commons.wikimedia.org/wiki/File:Soekarno%E2%80%94Hatta_Port,_Makassar.jpg | RianHS | CC BY-SA 4.0 (https://creativecommons.org/licenses/by-sa/4.0) | Terverifikasi melalui Commons API (kategori *Makassar harbour*) dan inspeksi visual menara kontrol dan dermaga Pelabuhan Soekarno–Hatta Makassar. | 2026-12-04 |
| Pelabuhan Tanjung Emas Semarang (`IDSRG`) | `public/images/maritime/ports/id-tanjung-emas-semarang.jpg` | https://commons.wikimedia.org/wiki/File:Tanjung_Emas_Aerial.jpg | Kantor Kesyahbandaran dan Otoritas Pelabuhan (KSOP) Kelas I Tanjung Emas | Public domain (`PD Indonesian Government`) | Terverifikasi foto udara resmi pemerintah Indonesia dan inspeksi visual kawasan Pelabuhan Tanjung Emas serta mercusuar Semarang. | 2026-12-04 |
| Pelabuhan Trisakti Banjarmasin (`IDBDJ`) | `public/images/maritime/ports/id-trisakti-banjarmasin.jpg` | https://commons.wikimedia.org/wiki/File:Pelabuhan_Petikemas_Trisakti_di_Sungai_Barito,_Banjarmasin_-_panoramio.jpg | Nur Cholis | CC BY-SA 3.0 (https://creativecommons.org/licenses/by-sa/3.0) | Terverifikasi melalui Commons API dan inspeksi visual gantry crane merah serta kapal pengangkut kontainer di Terminal Petikemas Trisakti, Sungai Barito. | 2026-12-04 |
| Terminal Peti Kemas Kariangau Balikpapan (`IDBPN`) | `public/images/maritime/ports/id-kariangau-balikpapan.jpg` | https://commons.wikimedia.org/wiki/File:Kariangau_Port_Terminal.jpg | Pemerintah Provinsi Kalimantan Timur | Public domain (`PD Indonesian Government`) | Terverifikasi foto resmi pemerintah Kalimantan Timur (*Aerial view of Kariangau Port*) dan inspeksi visual dermaga petikemas Kariangau. | 2026-12-04 |
| Pelabuhan Boom Baru Palembang (`IDPLM`) | `public/images/maritime/ports/id-boom-baru-palembang.jpg` | https://commons.wikimedia.org/wiki/File:Boom_Baru_Port_East_Junction_-_East_Ilir_II,_Palembang,_SS.jpg | Firzafp | CC BY-SA 4.0 (https://creativecommons.org/licenses/by-sa/4.0) | Terverifikasi melalui Commons API dan inspeksi visual area gerbang Pelindo Boom Baru Palembang dengan crane gantry petikemas. | 2026-12-04 |
| Pelabuhan Benoa Denpasar (`IDBOA`) | `public/images/maritime/ports/id-benoa-denpasar.jpg` | https://commons.wikimedia.org/wiki/File:Benoa_Bali_Indonesia-Tugboat-Garuda-I-02.jpg | CEphoto, Uwe Aranas | CC BY-SA 3.0 (https://creativecommons.org/licenses/by-sa/3.0) | Terverifikasi melalui Commons API dan inspeksi visual dermaga Pelabuhan Benoa Bali bersama kapal tunda Garuda I. | 2026-12-04 |
| Pelabuhan Logistik Depapre & Jayapura (`IDDJJ`) | `public/images/maritime/ports/id-jayapura-bay.jpg` | https://commons.wikimedia.org/wiki/File:Jayapura_dari_Bukit_Jayapura.jpg | Dimas H (WMID) | CC BY-SA 4.0 (https://creativecommons.org/licenses/by-sa/4.0) | Terverifikasi melalui Commons API dan inspeksi visual Teluk Jayapura yang memperlihatkan area terminal pelabuhan aktif di sisi kanan bawah. | 2026-12-04 |
| Pelabuhan Hub Internasional Bitung (`IDBIT`) | `public/images/maritime/ports/id-bitung-sulawesi.jpg` | https://commons.wikimedia.org/wiki/File:Port_of_Bitung.JPG | Sakurai Midori | CC BY 2.5 (https://creativecommons.org/licenses/by/2.5) | Terverifikasi melalui Commons API (*Port of Bitung, North Sulawesi*) dan inspeksi visual crane pelabuhan, truk logistik, dan peti kemas di dermaga Bitung. | 2026-12-04 |
| Pelabuhan Kontainer Sorong (`IDSOQ`) | `public/images/maritime/ports/id-sorong-papua.jpg` | https://commons.wikimedia.org/wiki/File:Port_of_Sorong.jpg | Hardscarf | CC BY-SA 3.0 (https://creativecommons.org/licenses/by-sa/3.0) | Terverifikasi melalui Commons API (*Ports and harbors in Western New Guinea*) dan inspeksi visual gedung berplang langsung **PORT OF SORONG**. | 2026-12-04 |

### B. Pelabuhan Internasional (8 Terverifikasi)

| Lokasi/Kapal | Nama File | URL Sumber | Pemilik/Penerbit | Lisensi | Verifikasi | Tanggal Akses |
|---|---|---|---|---|---|---|
| PSA Port of Singapore (`SGSIN`) | `public/images/maritime/ports/sg-pasir-panjang-singapore.jpg` | https://commons.wikimedia.org/wiki/File:Pasir_Panjang_Container_Terminal,_Singapore_-_20110227-02.jpg | Jacklee | CC BY-SA 3.0 (https://creativecommons.org/licenses/by-sa/3.0) | Terverifikasi melalui Commons API (*Pasir Panjang Container Terminal*) dan inspeksi visual kapal peti kemas serta deretan crane terminal Singapura. | 2026-12-04 |
| Port Klang Westport Terminal (`MYPKG`) | `public/images/maritime/ports/my-port-klang-malaysia.jpg` | https://commons.wikimedia.org/wiki/File:090301.020.PortKlang.jpg | jgmorard | CC BY 2.0 (https://creativecommons.org/licenses/by/2.0) | Terverifikasi melalui Commons API (*Ports and harbours in Port Klang*) dan inspeksi visual operasi bongkar muat peti kemas di Port Klang. | 2026-12-04 |
| Port of Rotterdam Maasvlakte (`NLRTM`) | `public/images/maritime/ports/nl-port-of-rotterdam.jpg` | https://commons.wikimedia.org/wiki/File:Shipping_container_stacks_-_Port_of_Rotterdam_-_2014_-_2.jpg | AgainErick | CC BY-SA 4.0 (https://creativecommons.org/licenses/by-sa/4.0) | Terverifikasi melalui Commons API (*Shipping containers in Port of Rotterdam*) dan inspeksi visual tumpukan peti kemas berpendingin di dermaga Rotterdam. | 2026-12-04 |
| Port of Los Angeles (`USLAX`) | `public/images/maritime/ports/us-port-of-los-angeles.jpg` | https://commons.wikimedia.org/wiki/File:View_of_Port_of_Los_Angeles_with_container_ships.jpg | Downtowngal | CC BY-SA 4.0 (https://creativecommons.org/licenses/by-sa/4.0) | Terverifikasi melalui Commons API (*Port of Los Angeles*) dan inspeksi visual kapal peti kemas, crane hijau terminal, dan Jembatan Vincent Thomas. | 2026-12-04 |
| Port of Shanghai Yangshan (`CNSHA`) | `public/images/maritime/ports/cn-yangshan-shanghai.jpg` | https://commons.wikimedia.org/wiki/File:Shanghai-Yangshan-Port-Containers2013-03.JPG | Bruno Corpet (Quoique) | CC BY-SA 3.0 (https://creativecommons.org/licenses/by-sa/3.0) | Terverifikasi melalui Commons API (*Yangshan Deepwater Port*) dan inspeksi visual crane SIPG merah di Pelabuhan Yangshan Shanghai. | 2026-12-04 |
| Port of Tokyo Container Terminal (`JPTYO`) | `public/images/maritime/ports/jp-aomi-tokyo.jpg` | https://commons.wikimedia.org/wiki/File:Aomi_container_terminal.jpg | Christophe95 | CC BY-SA 4.0 (https://creativecommons.org/licenses/by-sa/4.0) | Terverifikasi melalui Commons API (*Port of Tokyo / Container terminals in Japan*) dan inspeksi visual crane merah-putih di Aomi Container Terminal, Tokyo. | 2026-12-04 |
| Port Botany Sydney (`AUSYD`) | `public/images/maritime/ports/au-port-botany-sydney.jpg` | https://commons.wikimedia.org/wiki/File:Port_Botany_Container_Yard_-_panoramio.jpg | Tony Hugo | CC BY-SA 3.0 (https://creativecommons.org/licenses/by-sa/3.0) | Terverifikasi melalui Commons API (*Port Botany, New South Wales*) dan inspeksi visual lapangan terminal petikemas Port Botany saat malam hari. | 2026-12-04 |
| Jebel Ali Port Dubai (`AEDXB`) | `public/images/maritime/ports/ae-jebel-ali-dubai.jpg` | https://commons.wikimedia.org/wiki/File:Jebel_Ali_Free_Zone_11.jpg | Bjoertvedt | CC BY-SA 3.0 (https://creativecommons.org/licenses/by-sa/3.0) | Terverifikasi melalui Commons API (*Jebel Ali / Container terminals*) dan inspeksi visual crane petikemas DP World di Jebel Ali, Dubai. | 2026-12-04 |

---

## 2. Daftar Aset yang Belum Memiliki Foto Autentik

Sesuai kebijakan anti-fabrikasi dan verifikasi ketat lokasi:

### A. Lokasi Pelabuhan & Hub pada Database (Menampilkan Placeholder `Foto belum tersedia`)
1. **Pelabuhan Batu Ampar Batam (`IDBTH` / `BTM-PORT`)** — Foto bertanda Batu Ampar yang ditemukan di Wikimedia Commons hanya berupa foto kapal perang militer (*KRI Pulau Rengat & KRI Pulau Rupat*), bukan dokumentasi fasilitas terminal petikemas komersial. Oleh karena itu ditandai `Foto belum tersedia`.
2. **Hub Logistik Soekarno-Hatta Tangerang (`IDCGK` / `CGK`)** — Hub darat bandara (`is_sea_port = 0`), belum memiliki foto dokumentasi gudang kargo tersendiri; menampilkan `Foto belum tersedia`.
3. **Hub Logistik Kualanamu Deli Serdang (`IDKNO` / `KNO`)** — Hub darat (`is_sea_port = 0`); menampilkan `Foto belum tersedia`.
4. **Hub Logistik Aceh Besar (`IDBTJ` / `BTJ`)** — Hub darat (`is_sea_port = 0`); menampilkan `Foto belum tersedia`.
5. **Gudang Distribusi Gedebage Bandung (`IDBDO` / `BDG-HUB`)** — Gudang distribusi darat (`is_sea_port = 0`); menampilkan `Foto belum tersedia`.

### B. Armada Kapal Demo pada Database (Menampilkan Ilustrasi Kategori Kapal Berlabel Jelas)
Kedelapan kapal berikut merupakan entitas simulasi akademik yang dibuat oleh seeder (`VesselSeeder`) dan tidak merepresentasikan lambung kapal fisik nyata di dunia nyata. Untuk menghindari klaim foto kapal palsu, seluruh kapal berikut dirender oleh `<x-maritime.vessel-visual>` sebagai **Ilustrasi Kategori Kapal** vektor (sesuai `vessel_type`) dengan keterangan transparan **"Foto belum tersedia"** untuk unit spesifiknya:
1. **MV Nusantara Jaya** (`IMO9841201`, `CONTAINER_SHIP`)
2. **MV Tanjung Priok Star** (`IMO9841202`, `CONTAINER_SHIP`)
3. **KM Selat Sunda Feeder** (`IMO9841203`, `FEEDER`)
4. **MV Makassar Timur** (`IMO9841204`, `CONTAINER_SHIP`)
5. **MV Belawan Express** (`IMO9841205`, `CONTAINER_SHIP`)
6. **KM Maluku Pioneer** (`IMO9841206`, `RORO`)
7. **MV Malacca Strait Horizon** (`IMO9841207`, `CONTAINER_SHIP`)
8. **MV Pacific Archipelago** (`IMO9841208`, `BULK_CARRIER`)
