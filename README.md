# KampusLMS — Kelompok 06 (EduKampus)

> **SI2514024 Pemrograman Web (3 SKS) — Semester Ganjil 2026/2027**  
> Proyek Berbasis Masalah: Sistem Manajemen Pembelajaran Kampus (*Learning Management System*)  
> **Teknologi:** Laravel 12 | PHP 8.4 | MySQL | Vite & TailwindCSS | Laravel Sanctum API  

---

## 🌐 Live Production Application (Milestone M4)

Aplikasi KampusLMS telah aktif di lingkungan produksi dan dapat diakses publik melalui tautan resmi:  
👉 **[https://kampuslms-kelompok-06-production.up.railway.app](https://kampuslms-kelompok-06-production.up.railway.app)**

* **Status Server:** Active / Online (HTTPS & SSL Valid)
* **Infrastruktur Produksi:** Railway Cloud Platform & MySQL Container
* **Buku Panduan Deployment:** [`docs/deployment.md`](docs/deployment.md)

---

## 👥 Tim Pengembang (Kelompok 06)

| No | Nama | NIM | Peran Utama | Fokus Kontribusi |
|:---:|---|:---:|---|---|
| 1 | **Raihandy Wijaya** | 10241064 | Fullstack & REST API Lead | Desain & Implementasi REST API Sanctum v1, Audit Keamanan & Hardening Produksi (M4), Sanitasi Lingkungan & Integrasi API |
| 2 | **Tika Mila Wahyuni** | 10241070 | Backend & Security Lead | Arsitektur Server VPS & Dockerfile, Kebijakan Otorisasi (5 Policies), Mitigasi IDOR, CI/CD Pipeline & PR Template |
| 3 | **Oktavia Nur Rahmadani** | 10241060 | Frontend & QA Lead | Desain Antarmuka Blade Responsif, Validasi Form Requests, Skrip Otomasi Deployment (`deploy.sh`), Mobile QA Testing |
| 4 | **Shabrina Putri Azzahra** | 10241066 | Database & Async Lead | Skema Migrasi & Relasi Eloquent, Daemon Supervisor Worker & Queue Notifikasi, Comprehensive Automated Test Suite |

---

## 🚀 Prasyarat Sistem

Pastikan lingkungan lokal Anda memenuhi spesifikasi berikut:
- **PHP** >= 8.2 (Disarankan PHP 8.4)
- **Composer** >= 2.x
- **Node.js** >= 18.x & **NPM**
- **MySQL** / **MariaDB** >= 8.0 / 10.4

---

## 🛠️ Panduan Instalasi & Menjalankan Proyek

Ikuti langkah-langkah berikut untuk menjalankan aplikasi secara lokal:

```bash
# 1. Clone repositori
git clone https://github.com/ItsShika24/kampuslms-kelompok-06.git
cd kampuslms-kelompok-06

# 2. Pasang dependensi PHP (Composer)
composer install

# 3. Buat berkas konfigurasi lingkungan
cp .env.example .env

# 4. Generate Application Key
php artisan key:generate

# 5. Konfigurasi database di berkas .env
# Sesuaikan DB_DATABASE, DB_USERNAME, dan DB_PASSWORD sesuai konfigurasi lokal Anda
# Contoh:
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=kampus_db
# DB_USERNAME=root
# DB_PASSWORD=

# 6. Jalankan migrasi dan seeding data awal (Spesifikasi §4.4)
php artisan migrate:fresh --seed

# 7. Pasang dependensi JavaScript & bangun aset frontend
npm install
npm run build

# 8. Jalankan antrean di latar belakang (Worker Queue untuk Notifikasi)
php artisan queue:work

# 9. Jalankan server pengembangan lokal (terminal terpisah)
php artisan serve
```

Aplikasi dapat diakses melalui peramban di: **`http://127.0.0.1:8000`**

---

## 🔐 Kredensial Akun Demo (Spesifikasi §4.4)

Seluruh akun demo telah dibuat secara otomatis saat menjalankan `php artisan migrate:fresh --seed`:

| Peran | Alamat Email | Kata Sandi | Deskripsi Akses |
|---|---|---|---|
| **Administrator** | `admin@kampuslms.test` | `password` | Akses penuh: manajemen pengguna, manajemen seluruh mata kuliah, pengaturan sistem. |
| **Dosen** | `dosen@kampuslms.test` | `password` | Mengelola mata kuliah yang diampu, membuat/mengedit materi dan tugas, menilai submission. |
| **Mahasiswa** | `mahasiswa@kampuslms.test` | `password` | Melihat mata kuliah terdaftar, mengunduh materi, mengumpulkan tugas, melihat nilai & notifikasi. |

---

## 📌 Fitur Utama yang Telah Diimplementasikan (Minggu 1 – 15)

1. **Autentikasi & Manajemen Sesi:**
   - Multi-role login (Admin, Dosen, Mahasiswa) dengan dashboard yang disesuaikan untuk tiap peran.
   - Proteksi *Session Fixation* menggunakan `$request->session()->regenerate()`.
   - Kata sandi di-hash secara aman menggunakan Bcrypt (`password` => `hashed` casting).

2. **Otorisasi & Keamanan Berlapis (Anti-IDOR):**
   - 5 Laravel Policy lengkap: [`CoursePolicy`](app/Policies/CoursePolicy.php), [`MaterialPolicy`](app/Policies/MaterialPolicy.php), [`AssignmentPolicy`](app/Policies/AssignmentPolicy.php), [`SubmissionPolicy`](app/Policies/SubmissionPolicy.php), [`GradePolicy`](app/Policies/GradePolicy.php).
   - Otorisasi diterapkan di level Controller (`Gate::authorize()`) dan UI Blade (`@can`).
   - Query-level scoping (mencegah kebocoran data pada endpoint daftar/index).
   - Seluruh mitigasi IDOR dipetakan secara rinci di [`docs/keamanan.md`](docs/keamanan.md).

3. **Routing & Model Binding:**
   - Route grouping terstruktur berdasarkan peran (`/admin`, `/dosen`, `/mahasiswa`) dengan middleware alias `role`.
   - Nested resources dengan `->shallow()` dan `Route::scopeBindings()` untuk relasi mata kuliah, tugas, dan materi.
   - Halaman error kustom [`403 Forbidden`](resources/views/errors/403.blade.php) dan [`404 Not Found`](resources/views/errors/404.blade.php).

4. **Validasi Server-Side & Pengelolaan State:**
   - Validasi ketat menggunakan dedicated Form Request (`StoreCourseRequest`, `UpdateCourseRequest`, `StoreUserRequest`, `UpdateUserRequest`).
   - Mencegah *Mass Assignment* dengan menjaga kolom `role` di luar `$fillable`.
   - Penerapan pola PRG (*Post-Redirect-Get*) dan Flash Message untuk interaksi pengguna.
   - Pagination 15 item/halaman dengan pencarian dan filter status yang mempertahankan query string.

5. **RESTful API v1 (Laravel Sanctum):**
   - Endpoint API terproteksi token Sanctum di `/api/v1/`.
   - Transformasi response menggunakan API Resources (tidak membocorkan model mentah).
   - Rate limiting: 60 permintaan/menit umum, 5 percobaan/menit untuk login.
   - Dokumentasi lengkap endpoint dan contoh curl di [`docs/api.md`](docs/api.md).

6. **Realtime, Event, Queue & Notifikasi Asinkron (Milestone M3 / Minggu 10):**
   - Arsitektur terpisah antara pemicu (*Event*) dan pemroses latar belakang (*Listener ShouldQueue*).
   - Event `AssignmentPublished` mengirim notifikasi `NewAssignmentNotification` ke seluruh mahasiswa mata kuliah tanpa membebani request web dosen.
   - Event `GradeSubmitted` mengirim notifikasi `GradeGivenNotification` langsung ke mahasiswa pemilik submission.
   - **Keamanan Payload:** Kolom `data` di tabel `notifications` bebas dari data nilai atau umpan balik dosen (anti-kebocoran data sensitif).
   - **Mitigasi IDOR Notifikasi:** Penandaan notifikasi dibaca dibatasi ketat pada kepemilikan record pengguna login (`$request->user()->notifications()->findOrFail($id)`).
   - Lonceng notifikasi di navbar dengan indikator badge counter belum dibaca dan auto-polling berkala setiap 30 detik.
   - Ketahanan antrean: konfigurasi `$tries = 3`, `$backoff = 10`, serta pencatatan log error otomatis jika job gagal via method `failed()`.

7. **Unggahan Berkas Privat & Pembersihan Fisik (Minggu 9):**
   - Penyimpanan berkas materi ajar dan pengumpulan tugas pada disk privat (`storage/app/private`), bukan disk `public`.
   - Validasi ekstensi, tipe MIME riil, dan batas ukuran berkas, serta unduhan terproteksi `Gate::authorize()`.
   - Penghapusan otomatis berkas fisik saat record dihapus maupun saat penghapusan berantai (*cascade*) melalui model events.

8. **Optimisasi Performa, Cache, & Indeks Database (Minggu 11):**
   - Pencegahan N+1 query global (`Model::preventLazyLoading()`), nested eager loading, dan lookup map $O(1)$ pada matriks rekap nilai.
   - Penambahan indeks performa database serta caching statistik dashboard (TTL 10 menit) beserta cache invalidation otomatis.
   - Dokumentasi pengukuran sebelum/sesudah dan analisis `EXPLAIN` pada [`docs/performa.md`](docs/performa.md).

9. **Deployment Produksi & Containerization (Minggu 12):**
   - Konfigurasi produksi `Dockerfile`, Apache/Nginx, Supervisor queue worker daemon, serta skrip otomasi deployment [`deploy.sh`](deploy.sh).
   - Pemisahan kredensial produksi dengan [`DemoAccountSeeder`](database/seeders/DemoAccountSeeder.php) dan dokumentasi deployment di [`docs/deployment.md`](docs/deployment.md).

10. **Fitur Diferensiasi #7 — Pengumuman Mata Kuliah & Broadcast Notifikasi:**
    - Tabel terpisah `announcements` (di luar skema inti Spesifikasi §4) lengkap dengan [`AnnouncementPolicy`](app/Policies/AnnouncementPolicy.php).
    - Dosen pengampu dapat membuat dan menyematkan (*pin*) pengumuman kelas yang otomatis menyiarkan `NewAnnouncementNotification` via queue ke seluruh mahasiswa terdaftar.

11. **Rangkaian Pengujian Otomatis & Investigasi Bug (Minggu 14–15):**
    - 120+ pengujian unit dan feature test (cakupan jalur sukses, penolakan 403/401, validasi, `Storage::fake()`, dan `Notification::fake()`).
    - Dokumentasi studi kasus investigasi bug sistematis pada [`docs/debugging.md`](docs/debugging.md).

---

## ⚙️ Perintah Pengelolaan Antrean (Queue Worker)

```bash
# Menjalankan worker antrean lokal
php artisan queue:work

# Melihat daftar pekerjaan (job) yang gagal diproses
php artisan queue:failed

# Menjalankan ulang semua pekerjaan yang gagal
php artisan queue:retry all

# Menghapus seluruh riwayat pekerjaan yang gagal
php artisan queue:flush
```

---

## 🧪 Pengujian Otomatis

Aplikasi dilengkapi dengan pengujian unit/fitur PHPUnit serta skrip pengujian berbasis terminal:

```bash
# Menjalankan seluruh test suite PHPUnit
php artisan test

# Menjalankan pengujian otorisasi dan mitigasi IDOR saja
php artisan test --filter=AuthorizationWebTest

# Menjalankan skrip uji otorisasi via curl (Linux / Git Bash)
bash scripts/test-authz.sh

# Menjalankan skrip uji REST API via curl
bash scripts/test-api.sh
```

---

## 📂 Struktur Berkas & Dokumentasi

- [`docs/api.md`](docs/api.md) : Kontrak dan dokumentasi teknis RESTful API v1.
- [`docs/keamanan.md`](docs/keamanan.md) : Dokumentasi arsitektur keamanan, matriks titik rawan IDOR, dan pemetaan pengujian otomatis.
- [`docs/performa.md`](docs/performa.md) : Pengukuran jumlah kueri sebelum/sesudah optimisasi, caching, dan analisis `EXPLAIN`.
- [`docs/deployment.md`](docs/deployment.md) : Panduan setup server produksi, konfigurasi Supervisor/Nginx, serta catatan kendala.
- [`docs/debugging.md`](docs/debugging.md) : Dokumentasi investigasi sistematis 3 studi kasus bug nyata proyek.
- [`docs/integrasi.md`](docs/integrasi.md) : Dokumentasi verifikasi endpoint produksi live dan hasil uji alur penuh 7 langkah *end-to-end*.
- [`docs/LAPORAN_PROYEK.md`](docs/LAPORAN_PROYEK.md) : Laporan akhir proyek komprehensif 10 bab (Perancangan, Keamanan, Pengujian, Deployment, & Refleksi Tim).
- [`scripts/`](scripts/) : Skrip pengujian otomatis cURL (`test-api.sh` & `test-authz.sh`) dan konfigurasi server.
- [`docs/Minggu1/`](docs/Minggu1/) s/d [`docs/Minggu15/`](docs/Minggu15/) : Laporan berkala pelaksanaan praktikum tiap anggota.
