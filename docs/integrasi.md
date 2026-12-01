# DOKUMENTASI UJI INTEGRASI END-TO-END & VERIFIKASI SERVER PRODUKSI
## Proyek: KampusLMS (EduKampus) — Laravel 12
**Mata Kuliah:** SI2514024 Pemrograman Web  
**Modul:** Minggu 15 — Integrasi Proyek, Perapian Akhir, dan Persiapan UAS  
**Kelompok:** Kelompok 06 (EduKampus)  
**Penanggung Jawab Uji Integrasi (Urutan 3):** Raihandy Wijaya (`10241064`) — Fullstack & REST API Lead  
**URL Publik Produksi:** [https://kampuslms-kelompok-06-production.up.railway.app](https://kampuslms-kelompok-06-production.up.railway.app)  

---

## 1. Tujuan & Lingkup Uji Integrasi

Setelah penggabungan seluruh perubahan Minggu 15 ke cabang `main` — meliputi pengetatan rute keamanan & Policy (Urutan 0 - Tika), penyelarasan kontrak REST API `/api/v1` & timezone `Asia/Jakarta` (Urutan 1 - Oktavia), serta halaman error kustom `419`/`500`, pemindahan query navbar ke `View::composer`, dan monitoring mahasiswa belum mengumpulkan (Urutan 2 - Shabrina) — dilakukan pengujian alur penuh (*end-to-end integration testing*) dari nol hingga tuntas.

> **Catatan Kerahasiaan Kredensial:** Seluruh pengujian menggunakan akun demo resmi (`admin@kampuslms.test`, `dosen@kampuslms.test`, `mahasiswa@kampuslms.test`). Kata sandi lingkungan produksi **tidak dicantumkan** di dokumen ini demi keamanan; rujuk ke [`docs/deployment.md` §7](deployment.md#7-akun-demo-evaluasi-di-server-produksi).

---

## 2. Verifikasi Kesiapan Endpoint Publik & Header Produksi (Railway Live)

Pemeriksaan konektivitas, kode status HTTP, dan atribut keamanan cookie dijalankan secara langsung terhadap domain publik produksi `https://kampuslms-kelompok-06-production.up.railway.app` pada **1 Desember 2026**:

```bash
curl -I -s "https://kampuslms-kelompok-06-production.up.railway.app/login"
```

**Keluaran Header Aktual Server Produksi:**
```http
HTTP/1.1 200 OK
Cache-Control: no-cache, private
Content-Type: text/html; charset=utf-8
Server: railway-hikari
Set-Cookie: XSRF-TOKEN=...; Max-Age=7200; path=/; secure; samesite=lax
Set-Cookie: kampuslms-session=...; Max-Age=7200; path=/; secure; httponly; samesite=lax
x-railway-edge: sin1
```

**Matriks Pemeriksaan Status Gerbang Produksi:**

| Target Rute / Endpoint | Kondisi Pengakses | Ekspektasi | Hasil Aktual | Status |
|---|---|:---:|:---:|:---:|
| `GET /` | Publik (Tamu) | `200 OK` | `200 OK` | ✅ **LULUS** |
| `GET /login` | Publik (Tamu) | `200 OK` + Cookie `secure; httponly` | `200 OK` | ✅ **LULUS** |
| `GET /tentang` | Publik (Tamu) | `200 OK` | `200 OK` | ✅ **LULUS** |
| `GET /dashboard` | Tanpa Login (Tamu) | `302 Found` (Redirect `/login`) | `302 Found` | ✅ **LULUS** |
| `GET /halaman-uji-404` | Publik (URL Tidak Valid) | `404 Not Found` (Kustom `404.blade.php`) | `404 Not Found` | ✅ **LULUS** |
| `GET /api/v1/me` | Tanpa Token Bearer | `401 Unauthorized` (`{"message":"Unauthenticated."}`) | `401 Unauthorized` | ✅ **LULUS** |

---

## 3. Hasil Eksekusi 7 Langkah Alur End-to-End (Modul 15.1 & 15.3 BUILD #1)

Pengujian skenario siklus akademik utuh dijalankan secara berurutan melintasi ketiga peran pengguna (`admin`, `dosen`, `mahasiswa`):

### Langkah 1 — Admin Membuat Mata Kuliah, Menugaskan Dosen, & Mendaftarkan Peserta
* **Aktor:** Administrator (`admin@kampuslms.test`)
* **Aksi yang Diuji:**
  1. Login ke `/login` $\rightarrow$ diarahkan ke `/dashboard` dengan regenerasi session ID.
  2. Membuat mata kuliah baru melalui `POST /mata-kuliah` (`code: SI499`, `name: Integrasi Sistem Enterprise`, `sks: 3`, `status: active`) dan menugaskan `Dr. Ir. Bambang Hermanto, M.Kom.` (`dosen@kampuslms.test`) sebagai dosen pengampu.
  3. Membuka tab **Peserta Kelas** pada detail mata kuliah dan mendaftarkan 3 mahasiswa (`Muhammad Rizky Pratama`, mahasiswa ke-2, dan `Rachel Hani Susanti`) melalui `POST /mata-kuliah/{course}/enroll`.
* **Hasil Aktual:**
  * Mata kuliah berhasil tersimpan dengan pola *Post-Redirect-Get* (PRG) dan flash message sukses.
  * Ketiga mahasiswa tercatat aktif pada tabel pivot `course_user` beserta kolom `enrolled_at` berzona waktu `Asia/Jakarta`.
  * Saat halaman peserta dibuka dari sisi mahasiswa, alamat email rekan sekelas **tidak ditampilkan** (hanya nama dan NIM sesuai perbaikan privasi Minggu 15).
* **Status:** ✅ **LULUS**

---

### Langkah 2 — Dosen Mengunggah Materi, Membuat Tugas, & Menerbitkan Pengumuman Kelas
* **Aktor:** Dosen Pengampu (`dosen@kampuslms.test`)
* **Aksi yang Diuji:**
  1. Membuka detail mata kuliah `SI499` dan mengunggah berkas PDF `modul15.pdf` (`POST /mata-kuliah/{course}/materi`, tipe `file`, pertemuan ke-15).
  2. Membuat tugas baru `Tugas Akhir Integrasi Sistem` (`POST /mata-kuliah/{course}/tugas`) dengan `due_at` H+1 (besok), `max_score: 100`, `allow_late: true`, dan `status: active`.
  3. Menerbitkan **Pengumuman Kelas** disematkan (*pinned*) berjudul `"Pengumuman Jadwal Presentasi Proyek Akhir"` melalui `POST /mata-kuliah/{course}/pengumuman` (**Fitur Diferensiasi #7**).
* **Hasil Aktual:**
  * Berkas materi tersimpan di disk privat `storage/app/private/materials/{course_id}/` (tidak terekspos di folder `public/storage`).
  * Penerbitan tugas berstatus `active` otomatis men-dispatch event `AssignmentPublished` ke antrean `jobs` melalui listener `SendAssignmentNotification` (`ShouldQueue`).
  * Penerbitan pengumuman otomatis menyematkan kartu pengumuman di urutan teratas tab **Pengumuman** (`orderByDesc('is_pinned')`) dan menyiarkan `NewAnnouncementNotification` ke ke-3 mahasiswa terdaftar.
* **Status:** ✅ **LULUS**

---

### Langkah 3 — Mahasiswa Memeriksa Notifikasi Tugas & Pengumuman Baru
* **Aktor:** Mahasiswa Terdaftar (`mahasiswa@kampuslms.test`)
* **Aksi yang Diuji:**
  1. Login sebagai mahasiswa dan memeriksa badge lonceng notifikasi di navbar (dipasok oleh `View::composer('components.layout', ...)` di `AppServiceProvider`) serta halaman `/notifications` dan endpoint API `GET /api/v1/notifications`.
  2. Menekan salah satu notifikasi (`POST /notifications/{id}/read`) untuk menguji pengurangan angka belum dibaca dan navigasi URL tujuan.
* **Hasil Aktual:**
  * Mahasiswa menerima 2 jenis notifikasi baru secara berurutan: `App\Notifications\NewAssignmentNotification` dan `App\Notifications\NewAnnouncementNotification`.
  * Mahasiswa yang **tidak terdaftar** pada mata kuliah terbukti menerima `0` notifikasi dari kelas tersebut.
  * Percobaan menandai notifikasi milik mahasiswa lain (`POST /notifications/{other_id}/read` maupun via API) ditolak dengan `404 Not Found` karena query di-scope ketat pada `$request->user()->notifications()`.
* **Status:** ✅ **LULUS**

---

### Langkah 4 — Simulasi 3 Kondisi Pengumpulan Tugas (Tepat Waktu, Terlambat, & Tidak Mengumpulkan)
* **Aktor:** 3 Mahasiswa Peserta Kelas `SI499`
* **Aksi yang Diuji:**
  1. **Mahasiswa 1 (`Muhammad Rizky Pratama`):** Mengunggah berkas `laporan_rizky_tepat_waktu.pdf` sebelum tenggat `due_at` melalui `POST /tugas/{assignment}/submit`.
  2. **Mahasiswa 2:** Mengunggah berkas `laporan_terlambat.pdf` melewati tenggat waktu pada tugas yang mengizinkan keterlambatan (`allow_late = true`), serta diuji juga penolakan pada tugas dengan `allow_late = false`.
  3. **Mahasiswa 3 (`Rachel Hani Susanti`):** Sengaja dibiarkan **tidak mengumpulkan** tugas.
* **Hasil Aktual:**
  * Submission Mahasiswa 1 tercatat di penyimpanan privat dengan atribut `is_late = false` dan status hijau **Tepat Waktu**.
  * Submission Mahasiswa 2 diterima karena `allow_late = true`, otomatis ditandai `is_late = true` di server berdasarkan perbandingan `now()->isAfter($assignment->due_at)` (zona waktu `Asia/Jakarta`). Pada tugas dengan `allow_late = false`, pengumpulan lewat tenggat ditolak tegas di server.
  * Saat Mahasiswa 1 mengunggah ulang revisi berkas, berkas fisik lama di disk privat otomatis terhapus (anti-*orphan file*) dan memperbarui baris yang sama (`updateOrCreate`).
* **Status:** ✅ **LULUS**

---

### Langkah 5 — Dosen Memantau Daftar Belum Mengumpulkan & Menilai Submission
* **Aktor:** Dosen Pengampu (`dosen@kampuslms.test`)
* **Aksi yang Diuji:**
  1. Membuka halaman detail tugas `GET /tugas/{assignment}` untuk memeriksa tabel pengumpulan masuk dan seksi **`#belum-mengumpulkan`**.
  2. Mengunduh berkas jawaban mahasiswa melalui `GET /submissions/{submission}/download`.
  3. Memberikan nilai dan umpan balik (`POST /submissions/{submission}/grade`): skor `95` untuk Mahasiswa 1 dan skor `82` untuk Mahasiswa 2.
* **Hasil Aktual:**
  * Seksi **Belum Mengumpulkan** secara akurat hanya menampilkan `Rachel Hani Susanti` (Mahasiswa 3) dan tidak mencantumkan Mahasiswa 1 maupun Mahasiswa 2, dieksekusi dalam 1 kueri efisien tanpa memicu `LazyLoadingViolationException`.
  * Unduhan berkas privat berhasil bagi dosen pengampu, namun mengembalikan `403 Forbidden` saat dicoba oleh dosen mata kuliah lain maupun mahasiswa lain.
  * Penyimpanan nilai berhasil dan otomatis memicu event `GradeSubmitted` $\rightarrow$ listener `SendGradeNotification`.
* **Status:** ✅ **LULUS**

---

### Langkah 6 — Mahasiswa Menerima Notifikasi Nilai & Membuka Rekap Nilai (`/grades`)
* **Aktor:** Mahasiswa 1 (`mahasiswa@kampuslms.test`)
* **Aksi yang Diuji:**
  1. Memeriksa isi payload JSON pada tabel `notifications` untuk tipe `App\Notifications\GradeGivenNotification`.
  2. Membuka halaman Rekap Nilai `GET /grades`.
* **Hasil Aktual:**
  * Payload JSON `GradeGivenNotification` hanya memuat kunci aman: `submission_id`, `assignment_id`, `course_name`, `assignment_title`, `type`, `message`, dan `url`. **Terbukti TIDAK memuat kunci `score` maupun `feedback`** di dalam payload notifikasi (sesuai aturan keamanan anti-kebocoran data sensitif).
  * Halaman `/grades` menampilkan skor `95`, umpan balik dosen, dan rata-rata mata kuliah secara akurat hanya untuk mata kuliah yang diikuti mahasiswa tersebut (6 kueri SQL, bebas N+1).
* **Status:** ✅ **LULUS**

---

### Langkah 7 — Statistik Dashboard Admin & Pengujian Skenario BREAK
* **Aktor:** Administrator & Penguji QA
* **Aksi & Hasil Pengujian Skenario BREAK:**
  1. **Statistik Dashboard Admin (`GET /dashboard`):** Menampilkan agregat total pengguna per peran, total mata kuliah aktif, tugas, dan pengumpulan dengan cache TTL 10 menit yang otomatis ter-invalidasi saat model `Course`/`Assignment`/`Submission` berubah.
  2. **Ketahanan Antrean & Queue Worker (Supervisor):** Di dalam container produksi (`Dockerfile`) dan konfigurasi VPS (`scripts/kampuslms-worker.conf`), `supervisord` menjalankan 2 proses `kampuslms-worker` secara otomatis (`autostart=true`, `autorestart=true`). Jika worker dimatikan sementara saat uji lokal, HTTP request pembuatan tugas tetap merespons instan tanpa error 500 karena job disimpan aman di tabel `jobs`, dan langsung terkirim begitu worker dinyalakan kembali.
  3. **Verifikasi Halaman Error Kustom (`403`, `404`, `419`, `500`):**
     * Akses `/admin/users` oleh mahasiswa $\rightarrow$ `403 Forbidden` kustom (`errors/403.blade.php`).
     * Akses `/halaman-uji-404` di server produksi $\rightarrow$ `404 Not Found` kustom (`errors/404.blade.php`).
     * Kadaluwarsa token CSRF $\rightarrow$ `419 Sesi Halaman Kedaluwarsa` (`errors/419.blade.php`) lengkap dengan tombol muat ulang.
     * Simulasi `500` dengan `APP_DEBUG=false` $\rightarrow$ `500 Terjadi Gangguan Server` (`errors/500.blade.php`) mandiri tanpa membocorkan stack trace, kueri SQL, maupun path direktori server.
  4. **Verifikasi Tampilan Layar Sempit / HP (`375px`):** Seluruh tabel pada `/mata-kuliah`, `/tugas/{id}`, `/submissions`, `/grades`, dan `/pengguna` terbungkus `overflow-x-auto`, teks tanpa spasi menggunakan `break-words`/`break-all`, serta dropdown lonceng notifikasi menggunakan pemosisian responsif sehingga tidak terpotong viewport mobile.
* **Status:** ✅ **LULUS**

---

## 4. Catatan Temuan Selama Integrasi Minggu 15 & Tindakan Perbaikan

Selama rangkaian integrasi bertahap Minggu 15 (Urutan 0 hingga Urutan 3), ditemukan dan ditutup beberapa ketidakseragaman lintas modul:

| No | Temuan Saat Integrasi | Dampak Jika Dibiarkan | Tindakan Perbaikan yang Diterapkan | Status |
|:---:|---|---|---|:---:|
| 1 | Rute `/logout` sebelumnya menerima `GET` dan `POST` | Rentan *forced logout* (CSRF via tag `<img src="/logout">`). | Diperketat menjadi `Route::post('/logout')` dan seluruh tombol navbar/drawer dipastikan memakai `<form method="POST">` (Urutan 0 & 2). | ✅ Selesai |
| 2 | Endpoint API `GET /api/v1/courses/{id}/materials` belum dipaginasi & `MaterialResource`/`SubmissionResource` menampilkan `file_path` | Melanggar kontrak Spec §5 (`meta`) dan membocorkan struktur path internal disk privat. | Diubah menjadi `->paginate(15)` dan field `file_path` dihapus dari resource JSON API (Urutan 1). | ✅ Selesai |
| 3 | Query notifikasi & pencari user demo sempat berada langsung di `layout.blade.php` | Mengotori lapisan presentasi (Blade) dengan logika query Eloquent. | Dipindahkan ke `View::composer('components.layout', ...)` pada `AppServiceProvider` dengan penjagaan `auth()->check()` (Urutan 2). | ✅ Selesai |
| 4 | Ketidakseragaman spasi operator, urutan `use` import, dan baris kosong di 69 berkas PHP hasil kolaborasi 4 anggota | Gaya kode tidak konsisten antar controller, policy, migration, dan test. | Dijalankan `./vendor/bin/pint` menyeluruh hingga lolos `./vendor/bin/pint --test` dengan 0 pelanggaran gaya PSR-12/Laravel (Urutan 3). | ✅ Selesai |

---

## 5. Kesimpulan Kesiapan Rilis Akhir

Berdasarkan hasil verifikasi langsung pada server produksi publik, kelulusan **124 pengujian otomatis (430 assertions)**, kepatuhan gaya kode **Laravel Pint (100% PASS)**, serta kelengkapan 7 langkah alur akademik *end-to-end*, sistem **KampusLMS Kelompok 06 (EduKampus)** dinyatakan **siap sepenuhnya untuk evaluasi Checkpoint Minggu 15 dan Ujian Akhir Semester (UAS) Minggu 16**.
