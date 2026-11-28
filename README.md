# LENTERA — Layanan Edukasi & Terapan Pelaut Barombong

[![CI (Composer Review)](https://github.com/hansenmakangiras/lentera/actions/workflows/ci.yml/badge.svg)](https://github.com/hansenmakangiras/lentera/actions/workflows/ci.yml)
[![Changelog & Release](https://github.com/hansenmakangiras/lentera/actions/workflows/release.yml/badge.svg)](https://github.com/hansenmakangiras/lentera/actions/workflows/release.yml)
[![PHP Version](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Laravel Version](https://img.shields.io/badge/Laravel-13.x-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![Filament Version](https://img.shields.io/badge/FilamentPHP-5.x-FFA500?logo=php&logoColor=white)](https://filamentphp.com/)
[![License](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)

**LENTERA** (*Layanan Edukasi & Terapan Pelaut Barombong*) adalah platform **Maritime Learning Management System (LMS)** berbasis kompetensi maritim internasional yang dikembangkan khusus untuk pilot project **Politeknik Pelayaran (Poltekpel) Barombong — Kementerian Perhubungan Republik Indonesia**.

Sistem ini dirancang untuk mendigitalisasi seluruh siklus pelatihan **Diklat Keterampilan Pelaut (DKP) Non-Revalidasi** dengan mengacu pada standar **STCW 1978 beserta amandemennya (termasuk Resolusi MSC.560(108))**, **MLC 2006**, dan **IMO Model Courses**.

---

## 🌟 Fitur Utama

### 1. Arsitektur 3-Panel Terisolasi (Filament 5)
- **Panel Admin (`/admin`)**:
  - Dikhususkan untuk **Superadmin** dan **Admin Akademik**.
  - Manajemen Pengguna, Hak Akses Berbasis Peran (*Filament Shield*), Audit Trail (*Activity Log*).
  - Master Data DKP Non-Revalidasi, Fasilitas Simulator/Laboratorium/Kelas, Hari Libur Nasional & Akademik.
  - Pengelolaan Kurikulum: Mata Pelajaran, Bab/Topik, Sub-Topik Pembelajaran, Angkatan (*Cohort*), dan Enrollment Peserta.
  - Pengaturan Konten Statis Halaman Depan (*Kelola Landing Page*) dan Kalender Diklat (manual maupun Impor Excel).
- **Panel Dosen (`/dosen`)**:
  - Penyusunan Silabus Materi Ajar & Unggah Gambar Ilustrasi Teknis.
  - Pembuatan Soal Kuis CBT (Pilihan Ganda & Esai) dan Ujian Akhir Komprehensif.
  - Koreksi Esai Reflektif dan Pemeriksaan Berkas Bukti Praktik Mandiri Taruna.
  - Penilaian Hasil Praktik Simulator dan Pemantauan Jadwal Mengajar Sesi WITA.
- **Panel Taruna / Ruang Belajar Digital (`/taruna`)**:
  - Navigasi materi hierarkis berbasis pohon silabus (*Syllabus Tree*).
  - Pengerjaan Kuis CBT dan Ujian Akhir Komprehensif dengan batas waktu pengerjaan dan deteksi kecurangan.
  - Unggah e-Jurnal / Bukti Laporan Praktik Mandiri (PDF, DOCX, JPG, PNG hingga 20 MB).
  - Dasbor Nilai Transkrip & Pratinjau Kelulusan Berita Acara Pelatihan.

### 2. Aturan Pembukaan Modul Ganda (*Dual-Condition Unlock Gate*)
Modul materi, kuis, dan praktik dibuka secara otomatis dengan validasi ganda yang ketat:
1. **Waktu Kalender Diklat (Zona Waktu WITA / Asia/Makassar)**: Terkunci hingga jadwal sesi pembelajaran tiba.
2. **Prasyarat Kelulusan Modul Sebelumnya**: Taruna wajib menyelesaikan materi atau lulus evaluasi modul prasyarat sebelum modul selanjutnya terbuka.
3. **Override Akses Darurat**: Fasilitas bagi Admin/Dosen untuk membuka modul secara manual jika terjadi kondisi khusus di lapangan.

### 3. Integritas CBT & Anti-Kecurangan (*Anti-Bypass Timer*)
- Validasi durasi kuis dan ujian akhir ketat di backend server.
- Reset bersih jawaban isian jika pengerjaan melampaui batas durasi untuk mencegah celah *double-submit* atau manipulasi waktu klien.
- Pembatasan Ujian Akhir: Hanya dapat diakses bila dijadwalkan secara resmi di Kalender Diklat dan seluruh sub-topik telah lulus.
- Pembobotan dinamis transparan (*Bobot Kuis Teori*, *Praktik Simulator*, *Ujian Akhir*) dengan pencegahan kelulusan prematur tanpa ujian akhir.

### 4. Manajemen Jadwal & Impor Kalender Bebas Konflik
- Mendukung pemindaian berkas spreadsheet Excel (`.xlsx`) jadwal angkatan diklat secara massal.
- Deteksi otomatis dan pengecualian diklat revalidasi.
- Pengecekan konflik jadwal secara *real-time*: bentrok fasilitas, bentrok dosen pengampu, bentrok angkatan, larangan kegiatan di hari Minggu, serta benturan dengan hari libur nasional.
- Penyimpanan multi-sesi (Sesi Teori dan Sesi Praktik untuk sub-topik yang sama tersimpan berdampingan tanpa saling menimpa).

### 5. Cetak Dokumen & Berita Acara Formal Standar A4
- **Lembar Penilaian Komprehensif A4**: Format cetak berita acara resmi dengan rincian nilai Kuis, Praktik, Ujian Akhir, Bobot Silabus, KKM, Nilai Kumulatif, dan tanda tangan Penguji/Dosen.
- **Logbook Pelatihan Formal A4**: Rekapitulasi pencapaian kompetensi seluruh mata pelajaran dan status kelulusan modul per taruna.

### 6. Landing Page Dinamis & Modern
- Halaman depan (`GET /`) interaktif dengan dukungan *Dark/Light Mode*.
- Menampilkan jadwal diklat berjalan November–Desember 2026 yang dimuat dinamis dari database.
- Dilengkapi katalog program DKP, kartu simulator visual, alur sertifikasi STCW, pengumuman pita atas, dan formulir kontak kampus.

---

## 🛠️ Tumpukan Teknologi (Tech Stack)

| Komponen | Teknologi |
|---|---|
| **Bahasa Pemrograman** | PHP 8.5+ |
| **Framework Web** | Laravel 13.x |
| **Admin Panel & Resource Engine** | FilamentPHP 5.x |
| **Frontend Reaktif** | Livewire 4, Alpine.js 3 |
| **CSS & Desain Antarmuka** | Tailwind CSS 4, Heroicons |
| **Pustaka spreadsheet** | OpenSpout (Fast & Memory-efficient Excel Reader/Writer) |
| **Otorisasi & Audit Trail** | Spatie Activitylog, Filament Shield (Spatie Permission) |
| **Basis Data** | MySQL / SQLite (In-Memory Testing) |
| **Format & Analisis Statis** | Laravel Pint, Rector 2, PHPStan / Larastan (Level 5) |
| **Test Runner** | Pest PHP 5 (Dukungan Paralel) |

---

## 🚀 Panduan Instalasi Lokal

### Prasyarat Sistem
- PHP 8.5 atau lebih baru dengan ekstensi: `pdo`, `sqlite`, `mbstring`, `intl`, `gd`, `zip`, `bcmath`, `curl`.
- Composer 2.x
- Node.js 20+ atau 22+ & npm
- Git

### Langkah Instalasi

1. **Clone Repositori**:
   ```bash
   git clone https://github.com/hansenmakangiras/lentera.git
   cd lentera
   ```

2. **Salin Berkas Konfigurasi Lingkungan**:
   ```bash
   cp .env.example .env
   ```

3. **Install Dependensi PHP & JavaScript**:
   ```bash
   composer install
   npm install
   ```

4. **Generate Application Key**:
   ```bash
   php artisan key:generate
   ```

5. **Migrasi Basis Data & Seed Data Awal**:
   ```bash
   php artisan migrate --seed
   ```
   *Seeder akan membuat role, permission, master diklat DKP, fasilitas simulator, akun pengguna demo, materi silabus BST, serta jadwal kalender awal.*

6. **Build Aset Frontend (Tailwind CSS & Vite)**:
   ```bash
   npm run build
   ```

7. **Jalankan Server Lokal**:
   ```bash
   composer run dev
   # Atau: php artisan serve
   ```
   Buka peramban di `http://localhost:8000`.

---

## 👥 Akun Demo Bawaan

Semua akun demo memiliki kata sandi default: **`password`**

| Peran | Email | Akses Panel | Keterangan |
|---|---|---|---|
| **Superadmin** | `admin@lentera.com` | `/admin` | Kontrol penuh sistem, role, audit log, kelola landing page |
| **Admin Akademik** | `akademik@lentera.com` | `/admin` | Kelola kurikulum, angkatan, jadwal, dan enrollment |
| **Dosen Nautika** | `dosen.pst@lentera.com` | `/dosen` | Pengampu mata pelajaran PST / Keselamatan Dasar |
| **Dosen Pemadaman** | `dosen.fpff@lentera.com` | `/dosen` | Instruktur FPFF / AFF |
| **Dosen Medis** | `dosen.medis@lentera.com` | `/dosen` | Pengampu materi Medis Pelayaran (EFA / MFA / MC) |
| **Taruna (Peserta)** | `taruna@lentera.com` | `/taruna` | Taruna Peserta Diklat BST Gelombang XI |
| **Taruni (Peserta)** | `taruni.siti@lentera.com` | `/taruna` | Taruni Peserta Diklat BST Gelombang XI |

---

## 🧪 Pengujian & Penjaminan Mutu Kode

Repositori ini menggunakan skrip terintegrasi **`composer review`** untuk memverifikasi standar kode dan regresi fungsional:

```bash
composer review
```

Perintah di atas mengeksekusi 4 tahap pengujian secara berurutan:
1. **`@pint`**: Format kode otomatis sesuai standar PSR-12 / Laravel Pint.
2. **`@rector`**: Peningkatan kualitas dan kompatibilitas sintaks PHP 8.5+.
3. **`@phpstan`**: Analisis statis Larastan (Level 5) tanpa peringatan (*0 errors*).
4. **`@pest`**: Pengujian fungsional fitur maritim (90 tests, 573 assertions dalam mode paralel).

Untuk menjalankan pengujian unit/feature saja:
```bash
./vendor/bin/pest
# Atau dengan filter:
./vendor/bin/pest --filter=CourseLearningTest
```

---

## ⚙️ CI/CD & Rilis Otomatis

Proyek ini telah dilengkapi dengan GitHub Workflows otomatis:

- **Continuous Integration (`.github/workflows/ci.yml`)**:
  - Dijalankan otomatis pada setiap `push` dan `pull_request` ke cabang `main`.
  - Menguji lingkungan PHP 8.5 dan Node.js 22, melakukan build aset, mengeksekusi `composer review`, serta memvalidasi kebersihan git working tree (`git diff --exit-code`).
- **Changelog & Release Otomatis (`.github/workflows/release.yml`)**:
  - Dijalankan otomatis saat tag versi di-push (misal: `git tag v1.0.0 && git push origin v1.0.0`) atau melalui pemicu manual (*workflow_dispatch*).
  - Menghasilkan catatan rilis terstruktur mengacu pada [`.github/release.yml`](.github/release.yml), memperbarui dokumen [`CHANGELOG.md`](CHANGELOG.md), dan mempublikasikan GitHub Release resmi.

---

## 📄 Lisensi & Hak Cipta

Aplikasi ini dilisensikan di bawah lisensi terbuka [MIT License](LICENSE).  
Hak Cipta &copy; 2026 **Politeknik Pelayaran Barombong — Badan Pengembangan Sumber Daya Manusia Perhubungan (BPSDMP), Kementerian Perhubungan Republik Indonesia**.
