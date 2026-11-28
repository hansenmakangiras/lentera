# Changelog

Semua perubahan penting pada sistem diklat maritim **LENTERA** dicatat dalam dokumen ini.
Format penulisan berpedoman pada [Keep a Changelog](https://keepachangelog.com/id/1.1.0/) dan menganut [Semantic Versioning](https://semver.org/lang/id/).

---

## [Unreleased]

### Ditambahkan (Added)
- Halaman pengelolaan konten statis landing page pada kelompok navigasi Admin Panel (*Pengaturan Sistem* -> *Kelola Landing Page*).
- Konfigurasi database dinamis untuk seluruh bagian halaman depan (`GET /`): Header, Hero Banner, Simulator Cards, Alur Sertifikasi STCW, Kontak Kampus, dan Footer.
- Workflow GitHub Actions untuk CI (`composer review`), changelog otomatis, dan pembuatan rilis GitHub.
- **Widget Dashboard Admin Panel**: Penambahan widget KPI ringkasan statistik diklat (*AdminStatsOverviewWidget*), sesi Kalender Diklat hari ini (*AdminTodaySchedulesWidget*), dan daftar angkatan aktif dengan tautan rekap nilai (*AdminActiveCohortsWidget*).
- **Widget Dashboard Dosen Panel**: Penambahan widget ringkasan antrean penilaian & mengajar (*DosenStatsOverviewWidget*), jadwal sesi mengajar & simulator mendatang (*DosenUpcomingScheduleWidget*), serta antrean penilaian tugas praktik taruna (*DosenPendingGradingsWidget*).
- **Badge Navigasi Real-Time**: Penambahan badge kuantitatif interaktif pada menu navigasi `Angkatan Diklat` (Admin), `Penilaian Praktik Mandiri` (Dosen), `Penilaian Kuis & Esai` (Dosen), dan `Penilaian Ujian Akhir` (Dosen).
- **Widget Dashboard Taruna Panel**: Penambahan widget ringkasan capaian diklat taruna (*TarunaStatsOverviewWidget*), jadwal sesi pembelajaran & simulator terdekat (*TarunaNextScheduleWidget*), serta daftar silabus mata diklat aktif dengan aksi langsung menuju ruang belajar (*TarunaActiveCoursesWidget*).
- **Badge Navigasi Panel Taruna**: Indikator real-time jumlah modul mata diklat aktif, sesi jadwal mendatang, dan total nilai evaluasi pada menu navigasi horizontal Taruna.
- **Navigasi Langsung Ruang Belajar**: Dukungan atribut `#[Url]` pada `CourseLearningPage` dan integrasi tombol pintas "Buka Modul" langsung dari tabel kalender diklat, kartu transkrip nilai, dan dasbor taruna.
- **Tema Desain Maritime Modernism**: Penyelarasan tema visual laut khas Poltekpel Barombong pada berkas CSS Admin, Dosen, dan Taruna panel (`admin/theme.css`, `dosen/theme.css`, `taruna/theme.css`) dengan kontras tinggi gradien navy `#134074`, aksen emas STCW `#ffc665`, dan keseragaman warna header tabel.

### Diperbaiki (Fixed)
- **Kepatuhan Praktik STCW**: Penegakan validasi kelulusan praktik wajib (*mandatory practical competencies*) pada `GradingService::recalculateCourseGrade`, mencegah taruna lulus mata pelajaran tanpa menyelesaikan seluruh praktik simulator/lapangan wajib.
- **Metadata Praktik Taruna**: Pengisian otomatis relasi `training_schedule_id` saat taruna mengunggah bukti praktik di portal pembelajaran sehingga metadata jadwal dan fasilitas simulator tercetak utuh pada lembar penilaian formal.
- **Otorisasi Dosen Kalender**: Perluasan filter query pada Panel Dosen (`PracticeGradingResource`, `QuizGradingResource`, `FinalExamGradingResource`) agar dosen/instruktur yang ditugaskan per jadwal kalender diklat dapat mengakses submission taruna angkatannya.
- **Penyelesaian Modul Sekuensial**: Penundaan penandaan `SubTopicProgress::completed_at` pada penilaian praktik sampai kuis terkait juga telah dinyatakan lulus oleh taruna.
- **Keandalan Ekspor Nilai**: Penambahan penanganan nilai kosong (*null-safety*) dan pemformatan waktu WITA pada `GradeExportService::exportCourseGrades`.
- **Validasi Waktu Kalender**: Penolakan otomatis pada `ScheduleConflictService::checkConflict` jika waktu selesai lebih awal atau sama dengan waktu mulai jadwal.
