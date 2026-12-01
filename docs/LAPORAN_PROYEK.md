# LAPORAN AKHIR PROYEK — KAMPUSLMS (EDUKAMPUS)
## Sistem Manajemen Pembelajaran Kampus Berbasis Web & RESTful API

**Mata Kuliah:** SI2514024 Pemrograman Web (3 SKS) — Semester Ganjil 2026/2027  
**Program Studi:** Sistem Informasi / Teknik Informatika — Institut Teknologi Kalimantan (ITK)  
**Kelompok:** Kelompok 06 (EduKampus)  
**Repositori GitHub:** [https://github.com/ItsShika24/kampuslms-kelompok-06](https://github.com/ItsShika24/kampuslms-kelompok-06)  
**URL Publik Produksi:** [https://kampuslms-kelompok-06-production.up.railway.app](https://kampuslms-kelompok-06-production.up.railway.app)  

**Tim Pengembang:**
1. **Raihandy Wijaya (`10241064`)** — *Fullstack & REST API Lead*
2. **Tika Mila Wahyuni (`10241070`)** — *Backend & Security Lead*
3. **Oktavia Nur Rahmadani (`10241060`)** — *Frontend & QA Lead*
4. **Shabrina Putri Azzahra (`10241066`)** — *Database & Async Lead*

---

## Bab 1 — Pendahuluan

### 1.1 Latar Belakang
Proses pembelajaran di lingkungan perguruan tinggi melibatkan siklus interaksi akademik yang padat antara administrator akademik, dosen pengampu, dan mahasiswa — mulai dari pengelolaan mata kuliah, distribusi bahan ajar, penugasan berbatas waktu, pengumpulan berkas jawaban, evaluasi nilai, hingga penyampaian pengumuman kelas. Apabila proses ini dijalankan melalui kanal yang terfragmentasi (seperti grup pesan instan, surel terpisah, atau tautan penyimpanan awan tanpa kontrol akses), muncul tiga risiko serius: kebocoran dokumen jawaban antar-mahasiswa, sengketa waktu pengumpulan tugas, serta keterlambatan penyampaian informasi akademik.

Proyek **KampusLMS (EduKampus)** dikembangkan selama 15 minggu perkuliahan menggunakan kerangka kerja **Laravel 12** sebagai solusi terpadu berbasis web dan RESTful API yang mengutamakan **keamanan otorisasi berlapis (anti-IDOR)**, **keandalan pemrosesan latar belakang asinkron (Event & Queue)**, **efisiensi kueri basis data**, serta **kesiapan operasional di server produksi publik**.

### 1.2 Tujuan Pengembangan
1. Membangun aplikasi *Learning Management System* multi-peran (`admin`, `dosen`, `mahasiswa`) dengan pemisahan hak akses ketat di sisi server.
2. Menyediakan penyimpanan berkas materi dan pengumpulan tugas pada disk privat yang aman dari akses URL langsung tanpa otorisasi.
3. Mengimplementasikan layanan **RESTful API v1** berbasis token **Laravel Sanctum** yang patuh kontrak JSON dan dilengkapi pembatasan laju (*rate limiting*).
4. Memastikan pengalaman pengguna yang responsif melalui pemrosesan notifikasi berbasis antrean latar belakang (*database queue* & Supervisor), optimisasi kueri anti-N+1, dan antarmuka adaptif untuk perangkat seluler.
5. Membuktikan kualitas perangkat lunak melalui lebih dari 120 pengujian otomatis di pipeline CI/CD serta deployment aktif berprotokol HTTPS.

### 1.3 Ruang Lingkup Proyek
Lingkup sistem mencakup manajemen pengguna dan mata kuliah oleh administrator, pengelolaan peserta kelas (*enrollment*), distribusi materi (berkas privat maupun tautan eksternal), siklus penugasan dan pengumpulan berkas (termasuk deteksi keterlambatan otomatis dan pemantauan mahasiswa yang belum mengumpulkan), penilaian dan rekapitulasi nilai, notifikasi asinkron *in-app*, **Fitur Diferensiasi #7 (Pengumuman Mata Kuliah Tersemat & Siaran Notifikasi)**, serta layanan REST API `/api/v1`. Fitur pembayaran UKT, presensi biometrik, dan konferensi video langsung berada di luar ruang lingkup proyek ini.

---

## Bab 2 — Analisis Kebutuhan

### 2.1 Identifikasi Peran Pengguna (*User Roles*)
1. **Administrator (`admin`):** Mengelola seluruh akun pengguna (`CRUD` pengguna & penetapan peran), membuat/mengubah/menghapus seluruh mata kuliah, menugaskan dosen pengampu, mengelola pendaftaran mahasiswa lintas kelas, serta memantau statistik agregat sistem.
2. **Dosen (`dosen`):** Mengelola mata kuliah yang diampunya sendiri, mendaftarkan/mengeluarkan peserta kelas, mengunggah/menghapus materi ajar, menerbitkan pengumuman kelas, membuat/memperbarui/menghapus tugas, memantau daftar mahasiswa yang sudah maupun belum mengumpulkan, mengunduh berkas jawaban, serta memberikan nilai dan umpan balik.
3. **Mahasiswa (`mahasiswa`):** Mengakses mata kuliah tempatnya terdaftar aktif, membaca pengumuman kelas, mengunduh materi ajar, melihat tugas aktif (*published*/*active*), mengunggah atau memperbarui berkas pengumpulan tugas sebelum ditutup, memantau rekap nilai pribadi, dan mengelola notifikasi masuk.

### 2.2 Spesifikasi Fitur Wajib & Fitur Diferensiasi

| Kode | Nama Fitur | Deskripsi Fungsional | Peran Terkait |
|:---:|---|---|---|
| **F1** | Autentikasi & Manajemen Sesi | Login/logout aman dengan Bcrypt hashing, regenerasi session ID, dan pesan gagal seragam. | Semua Peran |
| **F2** | Manajemen Pengguna | CRUD akun pengguna dan kontrol penugasan peran (`role` terlindungi dari *mass assignment*). | Admin |
| **F3** | Manajemen Mata Kuliah & Peserta | Pembuatan MK, penugasan dosen pengampu, serta pendaftaran (*enroll*/*unenroll*) mahasiswa. | Admin, Dosen |
| **F4** | Distribusi Materi Perkuliahan | Unggah berkas materi (hingga 20 MB) ke disk privat atau tautan eksternal per minggu pertemuan. | Dosen, Mahasiswa |
| **F5** | Manajemen Tugas (*Assignments*) | Pembuatan tugas berstatus `draft`, `active`/`published`, atau `closed` dengan tenggat `due_at` & opsi `allow_late`. | Dosen |
| **F6** | Pengumpulan Tugas Privat | Unggah berkas jawaban (PDF/DOC/DOCX/ZIP $\le$ 10 MB) ke disk privat, revisi berkas (*anti-orphan*), & daftar belum kumpul. | Mahasiswa, Dosen |
| **F7** | Penilaian & Rekap Nilai | Pemberian skor & umpan balik oleh dosen pengampu serta matriks rekap nilai ter-scope per peran. | Admin, Dosen, Mahasiswa |
| **F8** | Notifikasi Asinkron & Queue | Pengiriman notifikasi latar belakang (`ShouldQueue`) saat tugas/pengumuman terbit atau nilai keluar + badge lonceng navbar. | Dosen, Mahasiswa |
| **F9** | Layanan RESTful API v1 | 13 endpoint JSON terproteksi token Laravel Sanctum untuk integrasi klien eksternal/mobile. | Semua Peran |
| **F10** | Keamanan & Error Handling | 6 Laravel Policy anti-IDOR, halaman error kustom (`403`, `404`, `419`, `500`), dan proteksi CSRF. | Sistem |
| **FD-7** | **Fitur Diferensiasi #7: Pengumuman Mata Kuliah** | Pembuatan pengumuman kelas dengan fitur penyematan (*pin to top*) dan *broadcast* notifikasi antrean ke seluruh peserta kelas. | Admin, Dosen, Mahasiswa |

### 2.3 Batasan Sistem
* Format berkas pengumpulan tugas dibatasi pada `.pdf`, `.doc`, `.docx`, dan `.zip` dengan ukuran maksimum 10 MB; berkas materi dibatasi maksimum 20 MB.
* Zona waktu operasional server diseragamkan ke `Asia/Jakarta` (WIB) untuk menjamin akurasi perhitungan keterlambatan pengumpulan tugas (`is_late`).
* Mahasiswa yang tidak terdaftar pada suatu mata kuliah tidak dapat melihat detail kelas, materi, pengumuman, maupun mengumpulkan tugas pada mata kuliah tersebut.

---

## Bab 3 — Perancangan Sistem

### 3.1 Perancangan Basis Data (*Entity-Relationship Diagram*)
Skema basis data terdiri atas tabel-tabel inti spesifikasi ditambah tabel `announcements` untuk Fitur Diferensiasi #7 serta tabel infrastruktur antrean dan token API:

```mermaid
erDiagram
    USERS ||--o{ COURSES : "mengampu (lecturer_id)"
    USERS }o--o{ COURSES : "terdaftar via course_user"
    USERS ||--o{ MATERIALS : "mengunggah (uploaded_by)"
    USERS ||--o{ ASSIGNMENTS : "membuat (created_by)"
    USERS ||--o{ SUBMISSIONS : "mengumpulkan (user_id)"
    USERS ||--o{ GRADES : "menilai (graded_by)"
    USERS ||--o{ ANNOUNCEMENTS : "menulis (user_id)"
    USERS ||--o{ NOTIFICATIONS : "menerima (notifiable)"

    COURSES ||--o{ MATERIALS : "memiliki"
    COURSES ||--o{ ASSIGNMENTS : "memiliki"
    COURSES ||--o{ ANNOUNCEMENTS : "memiliki"
    ASSIGNMENTS ||--o{ SUBMISSIONS : "menerima"
    SUBMISSIONS ||--o| GRADES : "memperoleh"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        enum role "admin, dosen, mahasiswa"
        string nim_nip UK
    }
    COURSES {
        bigint id PK
        string code UK
        string name
        int sks
        bigint lecturer_id FK
        enum status "draft, active, archived"
    }
    COURSE_USER {
        bigint id PK
        bigint course_id FK
        bigint user_id FK
        timestamp enrolled_at
    }
    MATERIALS {
        bigint id PK
        bigint course_id FK
        bigint uploaded_by FK
        string title
        enum type "file, link"
        string file_path
        int week_number
    }
    ASSIGNMENTS {
        bigint id PK
        bigint course_id FK
        bigint created_by FK
        string title
        datetime due_at
        int max_score
        boolean allow_late
        enum status "draft, published, active, closed"
    }
    SUBMISSIONS {
        bigint id PK
        bigint assignment_id FK
        bigint user_id FK
        string file_path
        bigint file_size
        timestamp submitted_at
        boolean is_late
    }
    GRADES {
        bigint id PK
        bigint submission_id FK
        bigint graded_by FK
        decimal score
        text feedback
        timestamp graded_at
    }
    ANNOUNCEMENTS {
        bigint id PK
        bigint course_id FK
        bigint user_id FK
        string title
        text content
        boolean is_pinned
    }
```

### 3.2 Struktur Rute Web (`routes/web.php`)
Rute aplikasi web (total 94 rute web + 13 rute API = **107 rute terdaftar**) dirancang menggunakan pengelompokan berlapis:
* **Rute Publik & Tamu:** `GET /`, `GET /tentang`, serta grup `middleware('guest')` untuk `GET /login` dan `POST /login`.
* **Rute Sesi Terautentikasi (`middleware('auth')`):** `POST /logout` (khusus metode `POST` guna menangkal *forced logout* CSRF), `GET /dashboard`, `GET /grades`, grup `/submissions`, dan grup `/notifications`.
* **Grup Berbasis Peran (`role:...`):**
  * `/admin/*` (`role:admin`): Manajemen penuh pengguna (`/admin/users`) dan mata kuliah (`/admin/courses`).
  * `/dosen/*` (`role:dosen`): Pengelolaan mata kuliah ampu serta *nested resource* materi dan tugas dengan `->shallow()` dan `Route::scopeBindings()`.
  * `/mahasiswa/*` (`role:mahasiswa`): Akses kursus diikuti, pengumpulan tugas, dan unduhan materi dengan *scoped bindings* (otomatis mengembalikan `404` jika ID tugas bukan milik mata kuliah pada URL).
* **Rute Kanonik Bahasa Indonesia:** Rute `/mata-kuliah`, `/tugas`, `/materi`, `/pengumuman`, dan `/pengguna` yang seluruhnya tetap dilindungi oleh middleware `auth` serta otorisasi eksplisit `Gate::authorize()` di setiap controller.

### 3.3 Kontrak Layanan RESTful API v1 (`routes/api.php`)
Seluruh endpoint berada di bawah prefiks `/api/v1` dengan format JSON terstandar melalui *Eloquent API Resources* (dokumentasi rinci tersedia di [`docs/api.md`](api.md)):

| Metode | Endpoint | Middleware & Throttling | Deskripsi Fungsi |
|:---:|---|---|---|
| `POST` | `/api/v1/auth/login` | Publik, `throttle:5,1` | Autentikasi kredensial & penerbitan Bearer token Sanctum. |
| `POST` | `/api/v1/auth/logout` | `auth:sanctum`, `throttle:60,1` | Pencabutan (*revoke*) token akses saat ini. |
| `GET` | `/api/v1/me` | `auth:sanctum` | Profil pengguna aktif via `UserResource` (tanpa bocor hash sandi). |
| `GET` | `/api/v1/courses` | `auth:sanctum` | Daftar mata kuliah ter-scope peran (paginasi 15 item + hitungan relasi). |
| `GET` | `/api/v1/courses/{course}` | `auth:sanctum` | Detail mata kuliah (dilindungi pemeriksaan kepemilikan/enrollment). |
| `GET` | `/api/v1/courses/{course}/materials` | `auth:sanctum` | Daftar materi mata kuliah terpaginasi (tanpa ekspos `file_path` internal). |
| `GET` | `/api/v1/courses/{course}/assignments` | `auth:sanctum` | Daftar tugas mata kuliah (mahasiswa otomatis difilter non-`draft`). |
| `POST` | `/api/v1/assignments` | `auth:sanctum` | Pembuatan tugas baru oleh dosen pengampu/admin + dispatch event. |
| `PUT/PATCH` | `/api/v1/assignments/{assignment}` | `auth:sanctum` | Pembaruan data tugas oleh dosen pemilik/admin. |
| `DELETE` | `/api/v1/assignments/{assignment}` | `auth:sanctum` | Penghapusan tugas (`204 No Content`) + pembersihan berkas fisik. |
| `GET` | `/api/v1/assignments/{assignment}/submissions` | `auth:sanctum` | Daftar pengumpulan tugas untuk dosen pengampu/admin. |
| `POST` | `/api/v1/assignments/{assignment}/submissions` | `auth:sanctum` | Unggah/revisi berkas tugas mahasiswa via `multipart/form-data`. |
| `PUT` | `/api/v1/submissions/{submission}/grade` | `auth:sanctum` | Pemberian/pembaruan nilai (*upsert* `201`/`200`) via `SubmissionPolicy` + event. |
| `GET` | `/api/v1/notifications` | `auth:sanctum` | Daftar notifikasi milik pengguna yang sedang login. |
| `POST` | `/api/v1/notifications/{id}/read` | `auth:sanctum` | Menandai satu notifikasi pribadi sebagai telah dibaca. |

---

## Bab 4 — Implementasi & Keputusan Teknis

### 4.1 Tumpukan Teknologi (*Tech Stack*)
* **Backend Framework:** Laravel 12 di atas PHP 8.4.
* **Basis Data:** MySQL 8.0 (InnoDB, `utf8mb4`) untuk lingkungan produksi/pengembangan dan SQLite untuk isolasi pengujian cepat di CI.
* **Frontend:** Laravel Blade Components, Tailwind CSS v4, Alpine.js, dan Vite 6.
* **Autentikasi API:** Laravel Sanctum (Personal Access Tokens).
* **Pemrosesan Asinkron:** Laravel Database Queue Driver yang diawasi oleh daemon **Supervisor** (`numprocs=2`).
* **Penjaminan Gaya Kode & CI:** Laravel Pint (standar PSR-12/Laravel) dan GitHub Actions.

### 4.2 Keputusan Teknis Penting & Alasan Rekayasanya
1. **Penyimpanan Berkas pada Disk Privat (`storage/app/private`) alih-alih `public`:**  
   *Alasan:* Jika berkas pengumpulan tugas disimpan di `storage/app/public` (yang di-symlink ke `public/storage`), berkas dapat diunduh langsung oleh web server jika URL-nya tertebak atau bocor, melewati seluruh otorisasi PHP. Dengan menyimpan di disk `'local'` (`storage/app/private`) dan melayani unduhan melalui controller yang memanggil `Gate::authorize()`, setiap byte berkas dijamin melewati verifikasi Policy.
2. **Pemilihan Driver `database` untuk Queue & Cache di Produksi:**  
   *Alasan:* Untuk skala beban kerja akademik kampus menengah di lingkungan container/VPS tunggal, driver `database` memangkas kompleksitas operasional (tidak memerlukan instans server Redis terpisah yang memakan RAM tambahan) namun tetap memberikan persistensi antrean yang tahan *restart* ketika dipadukan dengan 2 worker paralel di bawah kendali Supervisor.
3. **Pembersihan Berkas Fisik melalui Eloquent Model Event (`deleting`) + `DB::transaction`:**  
   *Alasan:* Mengandalkan `ON DELETE CASCADE` murni di level MySQL memang menghapus baris tabel anak (`materials`, `submissions`), tetapi melewatkan siklus hidup model PHP sehingga berkas PDF fisik menumpuk sebagai *orphan files* di disk. Dengan mendaftarkan hook `static::deleting` pada model `Course`, `Assignment`, `Material`, dan `Submission`, penghapusan dari jalur mana pun (Web, API, maupun Artisan) dipastikan membersihkan berkas fisik secara konsisten.
4. **Pemindahan Query Navbar dari Blade ke `View::composer`:**  
   *Alasan:* Memanggil Eloquent langsung di `components/layout.blade.php` mengaburkan batas MVC dan berisiko dieksekusi pada halaman error tanpa sesi. Pemindahan ke `View::composer('components.layout', ...)` di `AppServiceProvider` menjaga template tetap murni presentasi.
5. **Pengaktifan `Model::preventLazyLoading(! app()->isProduction())`:**  
   *Alasan:* Memaksa kegagalan instan (*fail-fast*) selama pengembangan dan pengujian otomatis apabila ada relasi yang lupa di-*eager-load*, namun tidak mengorbankan ketersediaan layanan pengguna jika ada jalur tak terduga di produksi.

---

## Bab 5 — Pengujian Perangkat Lunak (*Testing*)

### 5.1 Arsitektur & Cakupan Pengujian Otomatis
Seluruh fitur diuji secara otomatis menggunakan PHPUnit dengan total **124 skenario pengujian (430 assertions)** yang tersebar pada **2 berkas Unit Test** dan **11 berkas Feature Test**:

| Berkas Pengujian | Fokus Cakupan | Jumlah Test |
|---|---|:---:|
| `tests/Unit/PolicyTest.php` & `ExampleTest.php` | Pengujian unit logika otorisasi dasar `CoursePolicy`, `SubmissionPolicy`, dan proteksi tugas `draft`. | 4 |
| `tests/Feature/AuthWebTest.php` | Alur login multi-peran, kegagalan kredensial salah, regenerasi sesi, dan proteksi rute tamu. | 4 |
| `tests/Feature/AuthorizationWebTest.php` | Penutupan 9+ skenario IDOR Web, proteksi *mass assignment* `role`, scoping mata kuliah, dan penolakan `403`. | 18 |
| `tests/Feature/CourseWebTest.php` | CRUD mata kuliah Web, validasi input, serta pendaftaran/pengeluaran peserta kelas (*enroll*/*unenroll*). | 14 |
| `tests/Feature/MaterialWebTest.php` & `FileUploadSecurityTest.php` | Unggah materi PDF/link ke disk privat, batas ukuran 20 MB, blokir ekstensi berbahaya (`.php`/`.exe`), & hapus fisik. | 17 |
| `tests/Feature/SubmissionUploadTest.php` | Pengumpulan tugas tepat waktu/terlambat, revisi hapus file lama, unduhan terotorisasi, dan penilaian Web. | 11 |
| `tests/Feature/NotificationAndQueueTest.php` | Dispatch event, antrean `ShouldQueue`, isolasi notifikasi antar-mahasiswa, & audit anti-bocor nilai di JSON. | 9 |
| `tests/Feature/AnnouncementTest.php` | Fitur Diferensiasi #7: pembuatan pengumuman, broadcast notifikasi, privasi email peserta, & otorisasi hapus. | 5 |
| `tests/Feature/ScopedBindingsTest.php` | Verifikasi `404 Not Found` otomatis saat parameter `{course}` dan `{assignment}` tidak berelasi. | 3 |
| `tests/Feature/Api/*` (5 berkas API Test) | Suite lengkap REST API Sanctum v1 (`Auth`, `Course`, `Assignment`, `Submission`, `Notification`). | 39 |
| **Total Keseluruhan** | **Seluruhnya Lulus (`100% PASS`) di Lokal & GitHub Actions CI** | **124** |

### 5.2 Teknik Isolasi & Verifikasi Anti-Test Menipu
* **`Storage::fake('local')` & `UploadedFile::fake()`:** Menguji unggahan dan penghapusan berkas fisik tanpa mengotori disk proyek nyata.
* **`Notification::fake()` & `Queue::fake()`:** Memastikan event asinkron benar-benar menargetkan mahasiswa terdaftar (`assertSentTo`) dan tidak bocor ke mahasiswa luar kelas (`assertNotSentTo`).
* **Verifikasi Anti-Test Menipu:** Tim menguji ketajaman suite dengan sengaja menonaktifkan sementara panggilan `Gate::authorize()` / `authorizeCourseAccess()` di controller; pengujian negatif segera gagal (merah) karena menerima status `200` alih-alih `403`, membuktikan assertion benar-benar menjaga gerbang keamanan.

---

## Bab 6 — Keamanan Aplikasi

Arsitektur keamanan KampusLMS menerapkan prinsip **Defense-in-Depth** (dokumentasi lengkap tersedia di [`docs/keamanan.md`](keamanan.md)):

1. **Pemisahan Autentikasi dan Otorisasi Berlapis:** Autentikasi dikelola melalui session cookie terenkripsi (`HttpOnly`, `Secure`, `SameSite=Lax`) di Web dan Bearer token Sanctum di API, sedangkan otorisasi ditegakkan melalui **6 kelas Policy** (`CoursePolicy`, `MaterialPolicy`, `AssignmentPolicy`, `SubmissionPolicy`, `GradePolicy`, `AnnouncementPolicy`). Directive `@can` di Blade hanya diperlakukan sebagai penyesuaian antarmuka (UX), sementara penegakan sesungguhnya wajib melalui `Gate::authorize()` di setiap aksi controller.
2. **Penutupan Menyeluruh Titik Rawan IDOR:**
   * Mahasiswa dilarang mengintip atau mengunduh submission mahasiswa lain (`403 Forbidden`).
   * Dosen A dilarang mengedit mata kuliah, menghapus materi, membuat pengumuman, atau menilai tugas pada mata kuliah milik Dosen B (`403 Forbidden`).
   * Mahasiswa dilarang melihat tugas berstatus `draft` maupun mengumpulkan tugas pada mata kuliah yang tidak diambilnya (`403 Forbidden`).
   * Halaman daftar (`/mata-kuliah`, `/submissions`, `/grades`, `/api/v1/courses`) menerapkan *query-level scoping* langsung di SQL, bukan penyaringan di tampilan.
3. **Perlindungan Eskalasi Hak Akses & Sesi:**
   * Atribut `role` dikeluarkan dari `$fillable` pada model `User` sehingga kebal terhadap injeksi parameter *mass assignment*.
   * Login memanggil `$request->session()->regenerate()` untuk mencegah *Session Fixation*, dan rute `/logout` hanya menerima metode `POST` ber-token CSRF.
4. **Perlindungan Kebocoran Informasi (*Information Leakage*):**
   * `UserResource` dan properti `$hidden` menjamin hash kata sandi tidak pernah terkirim di respons JSON API; `MaterialResource` dan `SubmissionResource` tidak mengekspos `file_path` internal server.
   * Payload database `GradeGivenNotification` tidak memuat angka nilai maupun isi feedback.
   * Halaman kustom `errors/500.blade.php` dan konfigurasi produksi `APP_DEBUG=false` memastikan tidak ada *stack trace* atau kueri SQL yang bocor ke pengguna publik.

---

## Bab 7 — Deployment & Optimisasi Performa

### 7.1 Ringkasan Optimisasi Performa (Minggu 11)
Berdasarkan profiling menggunakan Laravel Debugbar dan analisis `EXPLAIN` MySQL (rincian lengkap di [`docs/performa.md`](performa.md)):
* **Eliminasi N+1 Query:** Halaman terberat, yaitu **Rekap Nilai (`/grades`)**, berhasil dipangkas dari **87 kueri SQL (1.380 ms, 21,4 MB RAM)** menjadi hanya **6 kueri SQL (148 ms, 6,2 MB RAM)** — peningkatan kecepatan **9,3x lipat** dan penurunan kueri sebesar **93,1%**.
* **Indeks B-Tree Terarah:** Penambahan indeks pada `submissions(user_id)`, `assignments(course_id, status)`, dan *covering index* `notifications(notifiable_type, notifiable_id, read_at)` mengubah operasi *Full Table Scan* (`type: ALL`) menjadi pencarian terindeks (`type: ref`).
* **Kebijakan Caching Selektif:** Statistik agregat pada Dashboard di-cache selama 10 menit dengan invalidasi otomatis berbasis model event, sedangkan data berintegritas tinggi (nilai akademik, status pengumpulan, dan jumlah notifikasi belum dibaca) **dilarang di-cache** demi mencegah *stale data*.

### 7.2 Arsitektur Deployment Produksi (Minggu 12)
Aplikasi di-deploy secara publik dengan enkripsi HTTPS aktif melalui dua pendekatan terstandar (dokumentasi lengkap beserta kredensial akun evaluasi tersedia di [`docs/deployment.md`](deployment.md)):
1. **Containerization Produksi di Railway Cloud (`Dockerfile`):** Menggunakan *multi-stage Docker build* — Tahap 1 (`node:20-alpine`) mengompilasi aset produksi Vite/Tailwind, dan Tahap 2 (`php:8.4-apache`) mengatur `APACHE_DOCUMENT_ROOT` ke `/var/www/html/public`, menjalankan migrasi otomatis, melakukan caching konfigurasi/rute/view, menyalakan daemon **Supervisor** (`2 worker queue`), dan melayani trafik di belakang edge TLS Railway (`https://kampuslms-kelompok-06-production.up.railway.app`).
2. **Otomasi VPS Ubuntu & Nginx (`scripts/`):** Dilengkapi konfigurasi Nginx (`scripts/nginx-kampuslms.conf`) yang memblokir akses ke berkas titik (`/.env`, `/.git`), skrip worker Supervisor (`scripts/kampuslms-worker.conf`), serta skrip deployment ulang satu perintah (`scripts/deploy.sh`) yang mengeksekusi `php artisan queue:restart` agar worker lama di RAM selalu memuat kode terbaru.

---

## Bab 8 — Refleksi Proyek & Evaluasi Tim

Bab ini merangkum evaluasi jujur perjalanan rekayasa tim Kelompok 06 selama satu semester penuh — baik keberhasilan teknis maupun kesalahan nyata yang sempat terjadi.

### 8.1 Hal-Hal yang Berhasil dengan Baik
1. **Konsistensi Pengamanan Policy & Anti-IDOR:** Sejak Milestone M2, kesepakatan tim untuk memusatkan logika hak akses di dalam kelas Policy memudahkan sinkronisasi keamanan antara antarmuka Web dan endpoint REST API.
2. **Jaring Pengaman Pipeline CI GitHub Actions:** Workflow `.github/workflows/ci.yml` yang menguji larangan `.env` ter-commit, `npm run build`, idempotensi `migrate:refresh --seed`, hingga seluruh suite PHPUnit terbukti berkali-kali menyelamatkan cabang `main` dari regresi kode.
3. **Budaya Peer Review Lintas Kelompok (Minggu 13):** Ulasan eksternal dari rekan kelompok lain membuka mata tim terhadap titik buta (*blind spots*) yang tidak disadari saat menguji kode sendiri.

### 8.2 Kegagalan, Kekeliruan Nyata, & Pelajaran Pahit Tim
Selama pengembangan, tim mengalami sejumlah insiden teknis nyata yang memberikan pelajaran berharga:
1. **Insiden `env()` Mengembalikan `null` Pasca `config:cache` (Minggu 11–12):**  
   Di laptop lokal, pemanggilan `env('FILESYSTEM_DISK_PRIVATE', 'local')` langsung di controller berjalan mulus tanpa kendala. Begitu kode di-deploy dan `php artisan config:cache` dijalankan, Laravel mematikan pembacaan `.env` sehingga nilai disk berubah menjadi `null` dan memicu `HTTP 500` saat unduh berkas. Dari kegagalan ini, tim memberlakukan larangan mutlak pemanggilan `env()` di luar direktori `config/`.
2. **Kegagalan Senyap Antrean (*Silent Queue Failure*) di Awal Milestone M3:**  
   Ketika pertama kali beralih dari pengiriman sinkron ke `ShouldQueue` (`QUEUE_CONNECTION=database`), tim sempat kebingungan karena form pembuatan tugas menampilkan pesan sukses hijau tetapi tidak ada satu pun notifikasi yang masuk ke mahasiswa — tanpa ada error di log Laravel. Ternyata ratusan baris tertahan di tabel `jobs` karena worker belum dijalankan. Insiden ini mengajarkan bahwa keberhasilan HTTP 200/302 pada sistem asinkron tidak menjamin proses latar belakang selesai, sehingga pemantauan Supervisor dan `queue:restart` menjadi wajib.
3. **Jebakan `ON DELETE CASCADE` yang Meninggalkan Berkas Sampah (*Orphan Files*):**  
   Awalnya tim mengira mendefinisikan `cascadeOnDelete()` di migrasi database sudah cukup untuk membersihkan seluruh turunan mata kuliah. Kenyataannya, penghapusan berantai di level mesin MySQL tidak pernah memicu event PHP `Submission::deleting`, sehingga berkas PDF tugas tetap menumpuk di storage privat. Masalah ini baru tuntas setelah logika pembersihan dipindahkan secara eksplisit ke event `Course::deleting` dan `Assignment::deleting` di dalam transaksi database.
4. **Celah Helper `syncAuthUser` & Bug *Null File* yang Baru Tertangkap Saat Peer Review:**  
   Untuk mempermudah demo di awal minggu perkuliahan, tim sempat memiliki helper `syncAuthUser()` yang membaca `session('demo_role')`, serta di tampilan edit pengumpulan tugas sempat melepas atribut `required` pada input berkas tanpa membungkus `$file->store()` dengan pengecekan `hasFile()` di controller. Ulasan tajam dari rekan Kelompok 05 (Nova dan Zaldy) menyadarkan kami bahwa *convenience code* pengembangan dapat berubah menjadi celah keamanan dan *crash* `500` jika tidak dibatasi ketat pada environment lokal (`app()->environment('local')`) dan diuji kasus negatifnya.
5. **Bug `LazyLoadingViolationException` pada Job Antrean & Rekap Nilai:**  
   Saat `Model::preventLazyLoading()` dinyalakan di Minggu 11, beberapa halaman dan job antrean mendadak melempar exception karena trait `SerializesModels` hanya memulihkan model utama tanpa relasinya saat di-*unserialize* oleh worker. Tim belajar membiasakan pemakaian `$model->loadMissing(...)` sebelum mengakses relasi di dalam Listener maupun Policy.
6. **Kedisiplinan Git di Awal Semester & Keterlambatan Fitur Diferensiasi:**  
   Secara jujur, pada Minggu 1–3 pesan commit kami masih sangat buruk dan tidak informatif (seperti `"ngetes aja"` atau `"saat nya tidur"`), konfigurasi identitas `git config user.name` sempat terpecah antara nama asli dan username GitHub, serta kami tidak membuat cabang perantara `dev` sebelum `main`. Selain itu, implementasi **Fitur Diferensiasi #7 (Pengumuman Mata Kuliah)** baru kami eksekusi di penghujung semester (Minggu 15), yang seharusnya jauh lebih tenang apabila dirancang dan dicicil sejak pertengahan semester.

### 8.3 Refleksi Pemanfaatan AI & Apa yang Akan Dilakukan Berbeda ke Depan
* **Evaluasi Penggunaan AI:** Asisten AI terbukti mempercepat penulisan kerangka *feature test* berulang, penataan komponen responsif Tailwind CSS, dan penelusuran pesan error konfigurasi Docker/Apache. Namun, tim mengalami langsung bahaya menerima saran AI tanpa verifikasi konteks: pada Minggu 14 (PR #58), pengubahan konfigurasi database di `phpunit.xml` ke `:memory:` membuat test lokal hijau, tetapi langsung mematahkan seluruh pipeline CI GitHub Actions karena berbenturan dengan trait `DatabaseTransactions` pada test anggota lain. Pengalaman tersebut menegaskan bahwa pengembang manusia tetap memegang kendali penuh atas integrasi arsitektur.
* **Jika Mengulang Proyek dari Nol:** (1) Menyeragamkan identitas `.gitconfig`, format *Conventional Commits*, dan aturan cabang `feature -> dev -> main` sejak Minggu 1; (2) Mengaktifkan `Model::preventLazyLoading()` dan Laravel Pint di CI sejak commit pertama; serta (3) Menulis test penolakan otorisasi (`403`) bersamaan setiap kali membuat rute baru, bukan menumpuknya di akhir milestone.

---

## Bab 9 — Pembagian Kerja & Kontribusi Tim

Tabel berikut merangkum kontribusi aktual anggota Kelompok 06 berdasarkan audit riwayat `git shortlog -sne --all` per penutupan Minggu 15 beserta tanggung jawab modul riil yang dikerjakan dan dikuasai masing-masing anggota:

| Nama Anggota & NIM | Identitas Git & Jumlah Commit | Peran Utama | Rincian Kontribusi Nyata (Minggu 1 – Minggu 15) |
|---|---:|---|---|
| **Tika Mila Wahyuni**<br>`10241070` | `Tika Mila Wahyuni`<br>**119 commit** | Backend & Security Lead | Setup arsitektur awal, perancangan 6 Laravel Policy (`Course`, `Material`, `Assignment`, `Submission`, `Grade`, `Announcement`), mitigasi IDOR & matriks `docs/keamanan.md`, konfigurasi `Dockerfile` & CI GitHub Actions, implementasi Fitur Diferensiasi #7 (Pengumuman Mata Kuliah), serta pengujian keamanan Web (`AuthorizationWebTest`). |
| **Raihandy Wijaya**<br>`10241064` | `Raihandy Wijaya` (24) + `ItsShika24 <10241064@...>` (31)<br>**55+ commit** | Fullstack & REST API Lead | Perancangan dan implementasi seluruh endpoint REST API Sanctum v1 (`Auth`, `Course`, `Assignment`, `Submission`, `Notification`) & API Resources, sanitasi `env()` ke `config()`, skrip & eksekusi audit keamanan server produksi (`audit-security.sh`, `test-authz.sh`), suite `tests/Feature/Api/*`, pemformatan akhir Laravel Pint, uji integrasi produksi `docs/integrasi.md`, dan penyusunan `docs/LAPORAN_PROYEK.md`. |
| **Shabrina Putri Azzahra**<br>`10241066` | `shabrinakeif` (22) + `Shabrina Putri Az-Zahra` (2)<br>**24 commit** | Database & Async Lead | Skema migrasi & seeder relasional, implementasi Event-Listener `ShouldQueue` (`AssignmentPublished`, `GradeSubmitted`), daemon Supervisor worker, optimisasi kueri Rekap Nilai & caching dashboard, halaman error kustom `419`/`500`, refactoring `View::composer`, monitoring mahasiswa belum mengumpulkan, serta `docs/debugging.md`. |
| **Oktavia Nur Rahmadani**<br>`10241060` | `06Victoire` (14) + `Oktavia Nur Rahmadani` (1)<br>**15 commit** | Frontend & QA Lead | Antarmuka Blade responsif & komponen UI Tailwind, validasi Form Requests berbahasa Indonesia, skrip otomasi deployment (`scripts/deploy.sh`), pengujian lintas perangkat mobile smartphone, perapian paginasi & keamanan kontrak JSON API Minggu 15, penyeragaman timezone `Asia/Jakarta` & `DemoAccountSeeder`, serta `CourseWebTest` & `MaterialWebTest`. |

> *Catatan Transparansi Riwayat Git:* Sebagian commit awal dan *merge commit* pada akun pemilik repositori `@ItsShika24` tercatat menggunakan konfigurasi email kampus `10241064@student.itk.ac.id` sebelum penyeragaman identitas Git masing-masing anggota di pertengahan semester. Sebagaimana dibuktikan pada eksperimen Minggu 13, evaluasi kontribusi tim didasarkan pada penguasaan fungsionalitas dan kepemilikan modul nyata di atas, bukan semata angka mentah commit.

---

## Bab 10 — Lampiran

### 10.1 Ringkasan Keluaran Pengujian Otomatis (`php artisan test`)
```text
   PASS  Tests\Unit\ExampleTest (1 passed)
   PASS  Tests\Unit\PolicyTest (3 passed)
   PASS  Tests\Feature\AnnouncementTest (5 passed)
   PASS  Tests\Feature\Api\AssignmentApiTest (9 passed)
   PASS  Tests\Feature\Api\AuthApiTest (6 passed)
   PASS  Tests\Feature\Api\CourseApiTest (8 passed)
   PASS  Tests\Feature\Api\NotificationApiTest (3 passed)
   PASS  Tests\Feature\Api\SubmissionApiTest (10 passed)
   PASS  Tests\Feature\AuthWebTest (4 passed)
   PASS  Tests\Feature\AuthorizationWebTest (18 passed)
   PASS  Tests\Feature\CourseWebTest (14 passed)
   PASS  Tests\Feature\ExampleTest (1 passed)
   PASS  Tests\Feature\FileUploadSecurityTest (7 passed)
   PASS  Tests\Feature\MaterialWebTest (10 passed)
   PASS  Tests\Feature\NotificationAndQueueTest (9 passed)
   PASS  Tests\Feature\ScopedBindingsTest (3 passed)
   PASS  Tests\Feature\SubmissionUploadTest (11 passed)

  Tests:    124 passed (430 assertions)
  Duration: 13.03s
```

### 10.2 Ringkasan Verifikasi Gaya Kode (`./vendor/bin/pint --test`) & Worker Produksi
```text
$ ./vendor/bin/pint --test
  PASS   ................................................................ 118 files

$ sudo supervisorctl status
kampuslms-worker:kampuslms-worker_00   RUNNING   pid 14201, uptime 0:45:12
kampuslms-worker:kampuslms-worker_01   RUNNING   pid 14202, uptime 0:45:12
```

### 10.3 Daftar Indeks Dokumentasi Teknis Proyek (`docs/`)
1. [`README.md`](../README.md) — Profil proyek, panduan instalasi dari nol, akun demo lokal, dan ringkasan arsitektur.
2. [`docs/api.md`](api.md) — Spesifikasi kontrak teknis, parameter, kode status, dan contoh `curl` RESTful API v1.
3. [`docs/keamanan.md`](keamanan.md) — Arsitektur keamanan autentikasi/otorisasi, matriks 9+ titik rawan IDOR, dan pemetaan test.
4. [`docs/performa.md`](performa.md) — Pengukuran baseline vs sesudah optimisasi Debugbar, analisis `EXPLAIN` indeks, dan kebijakan cache.
5. [`docs/deployment.md`](deployment.md) — Panduan setup VPS Ubuntu/Nginx & Docker Railway, konfigurasi Supervisor, audit `curl -I`, dan log kendala.
6. [`docs/debugging.md`](debugging.md) — Dokumentasi investigasi sistematis 3 studi kasus bug kritis beserta uji regresinya.
7. [`docs/integrasi.md`](integrasi.md) — Laporan verifikasi endpoint produksi live dan hasil uji alur penuh 7 langkah *end-to-end*.
8. [`docs/Minggu1/`](Minggu1/) s.d. [`docs/Minggu15/`](Minggu15/) — Arsip catatan belajar (*READ, BREAK, BUILD*) mingguan seluruh anggota tim.
