# Visitor Advanced Plugin untuk SLiMS

![SLiMS Version](https://img.shields.io/badge/SLiMS-%3E%3D%209.3.0-blue)
![PHP Version](https://img.shields.io/badge/PHP-%3E%3D%207.4-777BB4)
![License](https://img.shields.io/badge/License-GPLv3-green)

**Visitor Advanced** adalah plugin untuk [SLiMS (Senayan Library Management System)](https://slims.web.id) yang menyediakan sistem pencatatan kunjungan perpustakaan yang modern dan komprehensif. Plugin ini mendukung pencatatan untuk **anggota**, **non-anggota**, dan **rombongan** dalam satu antarmuka yang ramah pengguna.

![Visitor Advanced Screenshot](https://via.placeholder.com/800x400?text=Visitor+Advanced+Screenshot)

## Fitur Utama

- **Tiga Mode Pencatatan**:
  - **Anggota**: Pencatatan untuk anggota terdaftar (data otomatis dari database member).
  - **Non-Anggota**: Pencatatan untuk pengunjung umum dengan form data diri.
  -  **Rombongan**: Pencatatan untuk kunjungan kelompok/instansi.

- **Informasi Lengkap Pengunjung**:
  - Data pribadi (nama, jenis kelamin, alamat, dll.)
  - Pekerjaan dan pendidikan (dari data master)
  - Tujuan kunjungan (dari data master)
  - Asal instansi (khusus non-anggota & rombongan)
  - Jumlah rombongan (khusus mode grup)

- **Antarmuka Modern**:
  - Desain dua kolom yang responsif (ilustrasi + form)
  - Animasi dan efek visual yang menarik
  - Tampilan jam real-time
  - Statistik kunjungan (hari ini, bulan ini, tahun ini)

- **Pengalaman Pengguna yang Baik**:
  - Modal konfirmasi untuk data anggota
  - Notifikasi *toast* untuk feedback
  - *Text-to-speech* dengan suara "Terima kasih [nama]. Selamat berliterasi!"
  - Quote motivasi dari API eksternal

- **Manajemen Data Master**:
  - CRUD untuk **Tujuan Kunjungan** (`visitor_answers`)
  - CRUD untuk **Pendidikan** (`visitor_education`)
  - CRUD untuk **Pekerjaan** (`visitor_works`)

- **Laporan Lengkap** (tersedia di menu *Reporting*):
  - Laporan harian pengunjung
  - Statistik kunjungan (grafik dan chart)
  - Detail riwayat pengunjung

## Persyaratan Sistem

- SLiMS versi **9.6.0 (Bulian)** atau lebih baru
- PHP **8.1** atau lebih baru
- MySQL **5.7** atau MariaDB **10.2** atau lebih baru
- Ekstensi PHP: `PDO`, `curl`, `json`, `session`
- Web browser modern dengan dukungan JavaScript ES6 dan Web Speech API (untuk fitur suara)

## Instalasi

### 1. Unduh Plugin

Unduh file plugin dari repository ini:
```bash
git clone https://github.com/erwansetyobudi/visitor-advanced.git
```
Atau unduh langsung sebagai file ZIP dari GitHub.

### 2. Upload ke Direktori SLiMS

Ekstrak folder `visitor-advanced` ke dalam direktori `plugins/` SLiMS Anda. Struktur akhirnya akan seperti ini:
```
[SLiMS Root]
└── plugins/
    └── visitor-advanced/
        ├── visitor_advanced.plugin.php
        ├── run_migration.php
        ├── visitor_advanced_page.php
        ├── admin_answers.php
        ├── admin_education.php
        ├── admin_works.php
        ├── report_daily.php
        ├── report_statistics.php
        ├── report_details.php
        └── assets/
            ├── css/
            ├── js/
            └── webfonts/
```

### 3. Instalasi Database (Migration)

Plugin akan secara otomatis menjalankan *migration* saat pertama kali diakses setelah aktivasi. Namun, Anda juga bisa menjalankannya secara manual dengan mengakses:
```
http://[alamat-slims-anda]/plugins/visitor_advanced/run_migration.php
```

Migration akan membuat:
- 3 tabel baru: `visitor_answers`, `visitor_education`, `visitor_works`
- Menambahkan kolom-kolom baru ke tabel `visitor_count` yang sudah ada
- Mengisi data default untuk master data

### 4. Aktifkan Plugin

1. Login ke SLiMS sebagai **Administrator**.
2. Buka menu **System** → **Plugins**.
3. Cari plugin **"Visitor Advanced"** dalam daftar.
4. Klik tombol **"Activate"** (Aktifkan).

### 5. Verifikasi Instalasi

Setelah aktivasi, Anda akan melihat:
- Menu baru di **OPAC**: `?p=visitor-advanced` (halaman pencatatan kunjungan)
- Menu baru di **Master File**: Visitor Answers, Visitor Education, Visitor Works
- Menu baru di **Reporting**: Visitor Daily Report, Visitor Statistics, Visitor Details

## Struktur Database

Plugin ini menggunakan/menambahkan kolom pada tabel-tabel berikut:

### Tabel baru yang dibuat:
| Nama Tabel | Fungsi |
|------------|--------|
| `visitor_answers` | Menyimpan master data tujuan kunjungan |
| `visitor_education` | Menyimpan master data pendidikan |
| `visitor_works` | Menyimpan master data pekerjaan |

### Kolom yang ditambahkan ke `visitor_count`:
| Nama Kolom | Tipe Data | Keterangan |
|------------|-----------|-------------|
| `visitor_type` | ENUM('member','non_member','group') | Jenis pengunjung |
| `gender` | TINYINT(1) | Jenis kelamin (1=Laki-laki, 0=Perempuan) |
| `work_id` | INT | ID pekerjaan (relasi ke `visitor_works`) |
| `education_id` | INT | ID pendidikan (relasi ke `visitor_education`) |
| `address` | TEXT | Alamat pengunjung |
| `answer_id` | INT | ID tujuan kunjungan (relasi ke `visitor_answers`) |
| `leader_name` | VARCHAR(255) | Nama ketua (untuk rombongan) |
| `leader_phone` | VARCHAR(50) | Telepon ketua |
| `total_person` | INT | Total personil (rombongan) |
| `total_male` | INT | Jumlah laki-laki |
| `total_female` | INT | Jumlah perempuan |
| ...dan kolom pendukung lainnya | | |

## Penggunaan

### Halaman Pencatatan Kunjungan (OPAC)

Akses halaman utama plugin di:
```
http://[alamat-slims-anda]/index.php?p=visitor-advanced
```

**Panduan singkat:**

#### Mode Anggota:
1. Masukkan **Nomor Anggota**.
2. Klik **"Cek Anggota"**.
3. Konfirmasi data anggota di modal popup.
4. Pilih **Tujuan Kunjungan**.
5. Klik **"Simpan Kunjungan"**.

#### Mode Non-Anggota:
1. Isi semua data yang diperlukan (Nama, Instansi, Pekerjaan, Pendidikan, dll.).
2. Centang persetujuan syarat & ketentuan.
3. Klik **"Simpan"**.

#### Mode Rombongan:
1. Isi data ketua rombongan dan instansi.
2. Masukkan jumlah personil beserta rincian jenis kelamin.
3. Pilih tujuan kunjungan.
4. Klik **"Simpan"**.

### Manajemen Data Master (Admin)

Melalui menu **Master File** → **Visitor Answers/Education/Works**, Anda dapat:
- Menambah, mengedit, atau menghapus data master
- Mengatur status aktif/non-aktif
- Mengatur urutan tampilan (`sort_order`)

### Laporan (Reporting)

Melalui menu **Reporting**, tersedia tiga jenis laporan:
- **Visitor Daily Report**: Laporan kunjungan per hari
- **Visitor Statistics**: Statistik kunjungan (berdasarkan jenis, tujuan, dll.)
- **Visitor Details**: Riwayat detail setiap kunjungan

## 🛠️ Konfigurasi

### Pengaturan Suara (Text-to-Speech)

Suara ucapan "Terima kasih [nama]. Selamat berliterasi!" dapat disesuaikan. Buka file `visitor_advanced_page.php` dan cari bagian `voiceConfig` (sekitar baris 440):

```javascript
var voiceConfig = {
    lang: 'id-ID',           // Bahasa (id-ID, en-US, ms-MY, dll.)
    rate: 0.9,              // Kecepatan bicara (0.5 - 2)
    pitch: 1,               // Nada suara (0 - 2)
    volume: 1,              // Volume (0 - 1)
    preferredVoice: 'Google Bahasa Indonesia'  // Nama suara spesifik
};
```

### Tampilan Logo dan Icon

Plugin secara otomatis mengambil logo dan icon dari **pengaturan template SLiMS** yang aktif. Jika ingin menggunakan logo/icon kustom, letakkan file di:
- `images/default/` (untuk logo dari pengaturan sistem)
- `template/[nama-tema]/assets/images/` (untuk logo tema)

## Lisensi

Plugin ini dilisensikan di bawah **GNU General Public License v3.0 (GPL-3.0)**. Lihat file [LICENSE](LICENSE) untuk informasi lebih lanjut.

## Pembuat

**Erwan Setyo Budi**
- Email: erwans818@gmail.com
- GitHub: [@erwansetyobudi](https://github.com/erwansetyobudi)
