# Changelog

Semua perubahan penting pada sistem diklat maritim **LENTERA** dicatat dalam dokumen ini.
Format penulisan berpedoman pada [Keep a Changelog](https://keepachangelog.com/id/1.1.0/) dan menganut [Semantic Versioning](https://semver.org/lang/id/).

---

## [Unreleased]

### Ditambahkan (Added)
- Halaman pengelolaan konten statis landing page pada kelompok navigasi Admin Panel (*Pengaturan Sistem* -> *Kelola Landing Page*).
- Konfigurasi database dinamis untuk seluruh bagian halaman depan (`GET /`): Header, Hero Banner, Simulator Cards, Alur Sertifikasi STCW, Kontak Kampus, dan Footer.
- Workflow GitHub Actions untuk CI (`composer review`), changelog otomatis, dan pembuatan rilis GitHub.

### Diperbaiki (Fixed)
- **CBT Kuis & Ujian Akhir**: Pencegahan eksploitasi timer bypass dan reset bersih seluruh jawaban saat batas waktu pengerjaan kuis/ujian terlewati.
- **Kepatuhan Kalender STCW**: Penguncian otomatis Ujian Akhir jika belum dijadwalkan pada Kalender Diklat angkatan.
- **Kalkulasi Kelulusan Mapel**: Penolakan status kelulusan mata pelajaran prematur bagi siswa yang belum menempuh Ujian Akhir ketika mata pelajaran berbobot ujian akhir.
- **Laporan Logbook Formal**: Pencegahan misatribusi nama Admin/Dosen pada cetak logbook jika angkatan belum memiliki taruna terdaftar.
- **Impor Kalender Diklat**: Pencegahan penimpaan (*overwrite*) sesi Teori oleh sesi Praktik untuk subtopik yang sama.
- **Otorisasi Unduh Tugas**: Dosen pengampu jadwal sesi praktik dan dosen penilai (*grader*) resmi diizinkan mengunduh berkas tugas taruna.
