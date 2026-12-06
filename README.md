<div align="center">

```
 🔴 🟡 🟢  ─────────────  jalankita.42web.io
```

<img src="public/images/sigli.jpg" alt="Tugu Sigli, Kabupaten Pidie" width="720">

# JalanKita

**Lapor kerusakan jalan dan jembatan di Kabupaten Pidie, lalu pantau sampai selesai.**

[![Demo](https://img.shields.io/badge/DEMO-ONLINE-C6F432?style=for-the-badge&labelColor=000000)](http://jalankita.42web.io/)
![Laravel](https://img.shields.io/badge/Laravel-12-000000?style=for-the-badge&logo=laravel&logoColor=FF6B6B)
![PHP](https://img.shields.io/badge/PHP-8.2-000000?style=for-the-badge&logo=php&logoColor=4DA6FF)
![MySQL](https://img.shields.io/badge/MySQL-000000?style=for-the-badge&logo=mysql&logoColor=FFD447)
![Tailwind](https://img.shields.io/badge/Tailwind-v4-000000?style=for-the-badge&logo=tailwindcss&logoColor=5CE1E6)
![Leaflet](https://img.shields.io/badge/Leaflet-OpenStreetMap-000000?style=for-the-badge&logo=leaflet&logoColor=C6F432)

**Sistem Informasi Pelaporan dan Pemantauan Kerusakan Jalan dan Jembatan Berbasis Web di Kabupaten Pidie**

</div>

---

## 📍 Tentang

Kerusakan jalan dan jembatan sering dilaporkan lewat pesan pribadi atau media sosial. Lokasinya tidak jelas, fotonya tercecer, dan pelapor tidak tahu apakah laporannya sudah diperiksa.

**JalanKita** memusatkan semuanya di satu tempat: warga melapor dengan titik peta dan foto, admin memverifikasi dan memperbarui status, dan pelapor bisa memantau perkembangannya kapan saja. Semua laporan bersifat **privat**.

## ⚡ Fitur

| 🧑‍🤝‍🧑 Warga | 🛠️ Admin |
| --- | --- |
| Daftar dan masuk akun | Dashboard rekap per status, kategori, dan wilayah |
| Buat laporan dengan titik peta, GPS, dan foto | Verifikasi laporan dan ubah status |
| Ubah atau hapus laporan selama masih *Menunggu Verifikasi* | Catat tindak lanjut dan unggah foto dokumentasi |
| Pantau status dan riwayat laporan | Peta semua laporan |
| Peta laporan milik sendiri | Kelola kategori dan pengguna |
| Ganti foto profil | Statistik dan ekspor data (Excel, CSV, GeoJSON, KML) |

## 🚦 Alur Status

| Status | Arti |
| --- | --- |
| 🟠 **Menunggu Verifikasi** | Laporan baru masuk |
| 🔵 **Diverifikasi** | Admin memastikan laporan valid |
| 🟣 **Dalam Proses** | Sedang ditindaklanjuti |
| 🟢 **Selesai** | Pencatatan administratif, final |
| 🔴 **Ditolak** | Final, dengan alasan yang wajib diisi |

Status hanya bergerak maju dan tidak bisa mundur.

## 🔒 Privasi dan Keamanan

- Warga hanya bisa melihat laporannya sendiri, admin melihat semua.
- Foto disimpan di penyimpanan privat dan hanya bisa dibuka lewat rute yang memeriksa hak akses.
- Laporan milik orang lain menghasilkan **404**, bukan "tidak berhak", supaya keberadaannya tidak terungkap.
- Kata sandi di-hash, percobaan masuk dibatasi, semua formulir memakai token CSRF.
- Peta dan titik laporan dibatasi pada wilayah **Kabupaten Pidie**.
- 21 pengujian otomatis (PHPUnit) memastikan aturan privasi tidak bocor.

## 🧰 Teknologi

| Lapisan | Teknologi |
| --- | --- |
| Backend | PHP 8.2, Laravel 12 (MVC, Policy, Form Request) |
| Database | MySQL |
| Frontend | Blade, Tailwind CSS v4, JavaScript, Vite |
| Peta | Leaflet dan OpenStreetMap |
| Pengujian | PHPUnit dan Black Box Testing |
| Metode | Waterfall |

## 🎨 Tampilan

Tema **retro neo-brutalism**: latar krem berbintik, garis hitam tebal, bayangan keras, dan warna lime, biru langit, kuning, serta merah muda. Font memakai **Space Grotesk** dan **Silkscreen**.

## 🚀 Menjalankan di Komputer Sendiri

Butuh PHP 8.2+, Composer, Node.js, dan MySQL (misalnya XAMPP).

```bash
# 1. Pasang dependensi
composer install
npm install

# 2. Siapkan environment
copy .env.example .env        # Windows (Linux/macOS: cp)
php artisan key:generate
```

Buat database kosong bernama `jalankita` di MySQL, lalu atur `.env`:

```env
DB_DATABASE=jalankita
DB_USERNAME=root
DB_PASSWORD=
ADMIN_NAME="Admin JalanKita"
ADMIN_EMAIL=admin@contoh.test
ADMIN_PASSWORD=isi-kata-sandi-sendiri
```

```bash
# 3. Buat tabel dan data awal (kategori dan akun admin)
php artisan migrate --seed

# 4. Jalankan (dua terminal)
php artisan serve
npm run dev
```

Buka `http://127.0.0.1:8000`. Untuk produksi gunakan `npm run build`.

### Pengujian

```bash
php artisan test --filter=ReportPrivacyTest
```

## 🗂️ Struktur Singkat

```
app/
├─ Enums/ReportStatus.php        status dan alur perpindahannya
├─ Http/Controllers/             Admin, Warga, Auth, Foto, Profil
├─ Http/Requests/                validasi laporan dan status
├─ Models/                       User, Category, Report, ReportPhoto, ...
├─ Policies/ReportPolicy.php     aturan hak akses laporan
└─ Services/ReportService.php    logika pembuatan dan perubahan laporan
resources/
├─ views/                        halaman publik, warga, dan admin
├─ css/app.css                   tema retro neo-brutalism
└─ js/app.js                     peta, formulir, dan animasi
routes/web.php                   daftar rute
tests/Feature/                   pengujian privasi
```

## 👩‍💻 Tim

**Kelompok CNcode**

| Peran | Nama |
| --- | --- |
| Frontend | Rismatur Rahmi |
| Backend | Nely Agustiani |

---

<div align="center">

Dibuat untuk Kabupaten Pidie 💚

</div>
