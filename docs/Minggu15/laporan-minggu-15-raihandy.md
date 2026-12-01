# Laporan Praktikum Minggu 15 — Integrasi Proyek, Perapian Akhir, dan Persiapan UAS
## Nama: Raihandy Wijaya
## NIM: 10241064
## Kelompok: 06 (EduKampus)
**Peran Utama:** Fullstack & REST API Lead  
**Peran Eksekusi Minggu 15 (Urutan 3):** Pembersihan Gaya Kode (`Laravel Pint`), Uji Alur Penuh Produksi (`docs/integrasi.md`), & Penyusunan Laporan Akhir Proyek 10 Bab (`docs/LAPORAN_PROYEK.md`)  
**Repositori:** KampusLMS (Laravel 12)  
**Dokumen Terkait:** [`docs/integrasi.md`](../integrasi.md), [`docs/LAPORAN_PROYEK.md`](../LAPORAN_PROYEK.md), [`README.md`](../../README.md)

---

## 1. Tahap 1: READ — Memahami Kode Anggota Lain (Persiapan UAS)

Sesuai instruksi Modul 15 Subbab 15.3 (READ) dan kriteria kelulusan individu UAS Subbab 16.1 (*setiap anggota wajib menguasai cara kerja minimal satu fitur yang bukan tulisannya sendiri*), saya menelusuri secara mendalam dua fitur yang ditulis oleh rekan setim pada siklus akhir proyek:

### 1.1 Alur Fitur 1: Pemisahan Query Navbar via `View::composer` & Monitoring Mahasiswa Belum Mengumpulkan (Tulisan Shabrina Putri Azzahra — PR #65)
Berkas yang ditelusuri:
1. [`app/Providers/AppServiceProvider.php`](../../app/Providers/AppServiceProvider.php)
2. [`resources/views/components/layout.blade.php`](../../resources/views/components/layout.blade.php)
3. [`app/Http/Controllers/AssignmentController.php`](../../app/Http/Controllers/AssignmentController.php#L120-L155)
4. [`resources/views/errors/500.blade.php`](../../resources/views/errors/500.blade.php)

**Penjelasan Alur Kerja:**
1. **Pembersihan Query dari Lapisan Blade (`View::composer`):** Sebelumnya, komponen `layout.blade.php` sempat mengeksekusi query `unreadNotifications()->count()` dan `notifications()->latest()->take(5)->get()` secara langsung di blok `@php`. Shabrina memindahkan logika ini ke dalam `View::composer('components.layout', ...)` pada `AppServiceProvider::boot()`. Composer memeriksa `auth()->check()` terlebih dahulu (dengan fallback demo hanya jika `app()->environment('local')`), lalu menyuntikkan variabel `$headerUser`, `$unreadNotificationsCount`, dan `$recentNotifications` ke layout. Pendekatan ini menjaga prinsip MVC dan mencegah error saat merender halaman yang tidak memiliki sesi aktif.
2. **Monitoring Mahasiswa Belum Mengumpulkan (`$unsubmittedStudents`):** Pada `AssignmentController@show`, ketika pengguna berstatus `admin` atau `dosen` pengampu mata kuliah terkait, controller mengambil daftar `$allSubmissions`, mengekstrak array ID pengumpul (`$submittedStudentIds = $allSubmissions->pluck('user_id')->all()`), lalu menjalankan 1 kueri terarah `$assignment->course->students()->whereNotIn('users.id', $submittedStudentIds)->orderBy('name')->get()`. Dengan cara ini, tabel `#belum-mengumpulkan` di halaman detail tugas tampil akurat tanpa memicu N+1 query maupun `LazyLoadingViolationException`.
3. **Isolasi Halaman Error `500`:** Berkas `resources/views/errors/500.blade.php` dirancang mandiri (*standalone HTML/Tailwind*) tanpa menggunakan `<x-layout>`, sehingga apabila basis data mati atau session driver bermasalah, halaman `500` tetap berhasil dirender dengan rapi tanpa memicu *secondary exception* dan tanpa membocorkan `SQLSTATE` atau *stack trace* ke pengunjung.

### 1.2 Alur Fitur 2: Pengumuman Mata Kuliah & Privasi Peserta Kelas (Tulisan Tika Mila Wahyuni — PR #62)
Berkas yang ditelusuri:
1. [`app/Http/Controllers/AnnouncementController.php`](../../app/Http/Controllers/AnnouncementController.php)
2. [`app/Policies/AnnouncementPolicy.php`](../../app/Policies/AnnouncementPolicy.php)
3. [`app/Notifications/NewAnnouncementNotification.php`](../../app/Notifications/NewAnnouncementNotification.php)
4. [`app/Http/Controllers/CourseController.php`](../../app/Http/Controllers/CourseController.php#L68-L73)

**Penjelasan Alur Kerja:**
1. **Otorisasi & Pembuatan Pengumuman:** Saat dosen mengirim form ke `POST /mata-kuliah/{course}/pengumuman`, `StoreAnnouncementRequest` memvalidasi input, lalu `AnnouncementController@store` memanggil `Gate::authorize('create', [Announcement::class, $course])`. `AnnouncementPolicy` memastikan hanya `admin` atau dosen pengampu mata kuliah tersebut (`$course->lecturer_id === $user->id`) yang diizinkan; dosen kelas lain maupun mahasiswa langsung ditolak dengan `403 Forbidden`.
2. **Broadcast Notifikasi Asinkron:** Setelah pengumuman tersimpan, controller mengambil peserta kelas dalam 1 kueri (`$course->students()->get()`) dan memanggil `Notification::send($students, new NewAnnouncementNotification($announcement))`. Kelas notifikasi mengimplementasikan `ShouldQueue` dan di dalam `toDatabase()` memanggil `$this->announcement->loadMissing(['course', 'author'])` agar aman saat diproses oleh queue worker ketika `Model::preventLazyLoading()` aktif.
3. **Perlindungan Privasi Email Peserta (`CourseController@show`):** Saat mahasiswa membuka tab peserta kelas pada detail mata kuliah, query `$studentsQuery` membatasi proyeksi kolom menggunakan `select('users.id', 'users.name', 'users.nim_nip')`. Dengan demikian, alamat email pribadi sesama mahasiswa tidak ikut dimuat ke memori maupun terekspos di tampilan.

---

## 2. Tahap 2: Pelaksanaan Gerbang Mutu Akhir (Urutan 3 Minggu 15)

1. **Audit Kebersihan Kode & Pemformatan `Laravel Pint`:**
   * Pemeriksaan menyeluruh pada direktori `app/`, `routes/`, `resources/`, dan `database/` memastikan **0** pernyataan debug (`dd()`, `dump()`, `console.log()`), **0** komentar `// TODO` menggantung, dan **0** pemanggilan `env()` liar di luar folder `config/`.
   * Menjalankan `./vendor/bin/pint` untuk menyeragamkan gaya kode PSR-12/Laravel pada **69 berkas PHP** hasil kolaborasi keempat anggota tim, serta memverifikasi kelulusan `./vendor/bin/pint --test` (**PASS**).
   * Memverifikasi `php artisan route:list --except-vendor` (**107 rute** terdaftar bersih tanpa controller yatim).
2. **Uji Alur Penuh Produksi & Penyusunan [`docs/integrasi.md`](../integrasi.md):**
   * Memverifikasi ketersediaan dan keamanan header cookie (`secure; httponly; samesite=lax`) pada domain produksi publik [https://kampuslms-kelompok-06-production.up.railway.app](https://kampuslms-kelompok-06-production.up.railway.app) serta status kode gerbang publik/terproteksi (`200`, `302`, `401`, `404`).
   * Menguji dan mendokumentasikan 7 langkah alur akademik *end-to-end* dari nol (pembuatan MK & *enroll* oleh Admin $\rightarrow$ unggah materi, tugas, & pengumuman tersemat oleh Dosen $\rightarrow$ notifikasi Mahasiswa $\rightarrow$ 3 skenario pengumpulan tepat waktu/terlambat/belum kumpul $\rightarrow$ pantauan `#belum-mengumpulkan` & penilaian Dosen $\rightarrow$ verifikasi keamanan JSON notifikasi nilai & rekap `/grades` Mahasiswa $\rightarrow$ statistik Dashboard Admin & skenario BREAK).
3. **Penyusunan Laporan Akhir Proyek 10 Bab ([`docs/LAPORAN_PROYEK.md`](../LAPORAN_PROYEK.md)):**
   * Menyusun dokumen laporan komprehensif 10 bab sesuai struktur Modul 15.1 (Pendahuluan, Analisis Kebutuhan F1–F10 + FD-7, Perancangan ERD Mermaid + Rute Web + Kontrak API, Implementasi & Alasan Keputusan Teknis, Pengujian 124 Test, Keamanan Anti-IDOR, Deployment & Performa, **Bab 8 Refleksi Jujur**, Pembagian Kerja sesuai `git shortlog`, dan Lampiran).
4. **Pemutakhiran Indeks Dokumentasi [`README.md`](../../README.md):**
   * Menghapus teks placeholder pada `README.md` dan menautkan berkas resmi [`docs/integrasi.md`](../integrasi.md) serta [`docs/LAPORAN_PROYEK.md`](../LAPORAN_PROYEK.md).

---

## 3. Verifikasi Akhir & Checklist Checkpoint Minggu 15

```bash
./vendor/bin/pint --test
php artisan route:list --except-vendor
php artisan test
```

* [x] **`./vendor/bin/pint --test`:** **PASS** (0 pelanggaran gaya kode pada seluruh berkas PHP proyek).
* [x] **`php artisan route:list --except-vendor`:** **107 rute** aktif dan valid tanpa error pemuatan controller.
* [x] **`php artisan test`:** **124 passed (430 assertions)** — **100% HIJAU** (0 gagal, 0 dilewati).
* [x] **`docs/integrasi.md`:** Lengkap memuat hasil verifikasi nyata alur 7 langkah dan pengujian server produksi tanpa mencantumkan kata sandi produksi mentah.
* [x] **`docs/LAPORAN_PROYEK.md`:** Lengkap 10 bab beserta refleksi rekayasa tim yang jujur dan transparan.
* [x] **Persiapan UAS:** Menguasai penuh modul sendiri (REST API Sanctum v1 & Security Hardening) sekaligus memahami kode rekan tim (`View::composer`, `$unsubmittedStudents`, dan Fitur Diferensiasi #7 Pengumuman Mata Kuliah).
