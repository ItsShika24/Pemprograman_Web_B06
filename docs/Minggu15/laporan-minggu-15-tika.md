# Laporan Praktikum Minggu 15 — Integrasi Proyek dan Perapian Akhir
## Nama: Tika Mila Wahyuni
## NIM: 10241070
## Kelompok: 06 (EduKampus)
**Peran Utama:** Backend & Security Lead  
**Repositori:** KampusLMS (Laravel 12)  
**Dokumen Terkait:** [`README.md`](../../README.md), [`docs/keamanan.md`](../keamanan.md), [`tests/Feature/AuthorizationWebTest.php`](../../tests/Feature/AuthorizationWebTest.php)

---

## 1. Tahap 1: READ — Memahami Kode Anggota Lain (Persiapan UAS)

Sesuai instruksi Modul 15 Subbab 15.3 (READ) dan kriteria UAS Subbab 16.1 (*setiap anggota wajib menguasai minimal satu fitur yang bukan tulisannya*), saya menelusuri secara mendalam alur **Event, Queue Listener, & Notifikasi Asinkron** yang dirancang oleh **Shabrina Putri Azzahra** (`Database & Async Lead`).

### 1.1 Alur Fitur: Notifikasi Tugas Baru Asinkron
Berkas yang ditelusuri:
1. [`app/Http/Controllers/AssignmentController.php`](../../app/Http/Controllers/AssignmentController.php#L80-L82)
2. [`app/Events/AssignmentPublished.php`](../../app/Events/AssignmentPublished.php)
3. [`app/Listeners/SendAssignmentNotification.php`](../../app/Listeners/SendAssignmentNotification.php)
4. [`app/Notifications/NewAssignmentNotification.php`](../../app/Notifications/NewAssignmentNotification.php)

**Penjelasan Alur Kerja:**
1. Ketika dosen menyimpan tugas baru yang berstatus `active`/`published` melalui `AssignmentController@store`, controller memanggil `AssignmentPublished::dispatch($assignment)` setelah transaksi penyimpanan selesai.
2. Laravel Event Discovery secara otomatis menghubungkan event `AssignmentPublished` ke listener `SendAssignmentNotification` tanpa perlu registrasi manual di `EventServiceProvider`.
3. Karena `SendAssignmentNotification` mengimplementasikan antarmuka `ShouldQueue`, Laravel tidak langsung mengeksekusinya di siklus HTTP request dosen, melainkan memasukkannya ke dalam tabel antrean `jobs` (`QUEUE_CONNECTION=database`). Hal ini membuat respon web tetap cepat meskipun jumlah mahasiswa di kelas banyak.
4. Proses pekerja latar belakang (`php artisan queue:work` yang diawasi Supervisor) mengambil job dari tabel `jobs`, menjalankan method `handle()`, memanggil `$assignment->loadMissing('course')`, mengambil seluruh mahasiswa terdaftar dengan 1 query (`$course->students()->get()`), lalu mengirim `NewAssignmentNotification` via `Notification::send()`.
5. Jika terjadi kegagalan sementara, job otomatis dicoba ulang maksimal 3 kali (`$tries = 3`) dengan jeda 10 detik (`$backoff = 10`). Jika tetap gagal, method `failed()` mencatat error terstruktur via `Log::error()`.
6. Pada `NewAssignmentNotification::toDatabase()`, payload hanya menyimpan identitas publik (`assignment_id`, `course_name`, `title`, `due_at`, `url`) dan **dilarang keras** menyimpan data sensitif seperti nilai atau feedback pada notifikasi penilaian (`GradeGivenNotification`).

### 1.2 Pertanyaan Kritis Hasil Diskusi Lintas Anggota
1. *Mengapa `SerializesModels` pada Event/Notification berisiko memicu `LazyLoadingViolationException` saat `Model::preventLazyLoading()` aktif?*  
   **Jawaban hasil telusur:** Saat job di-unserialize oleh queue worker, Laravel hanya me-reload model induk (`Assignment` atau `Submission`) dari database tanpa relasi yang sempat ter-load sebelumnya. Karena itu, memanggil `$assignment->loadMissing('course')` sebelum membaca relasi sangat krusial di lingkungan non-produksi.
2. *Bagaimana cara endpoint API `/api/v1/assignments` dan `/api/v1/submissions/{id}/grade` diselaraskan agar juga memicu event notifikasi yang sama?*  
   Catatan ini diteruskan ke Raihandy (Urutan 1) pada tahap perapian API Minggu 15.

---

## 2. Tahap 2: Audit Kontribusi Git (`git shortlog`) vs `README.md`

Hasil pemeriksaan `git shortlog -sn --all` per awal Minggu 15:
* **Tika Mila Wahyuni:** 115 commit
* **Shabrina Putri Azzahra:** 56 commit (`ItsShika24` 33 + `shabrinakeif` 21 + `Shabrina Putri Az-Zahra` 2)
* **Raihandy Wijaya:** 24 commit
* **Oktavia Nur Rahmadani:** 14 commit (`06Victoire` 13 + `Oktavia Nur Rahmadani` 1)

Tabel pembagian peran di [`README.md`](../../README.md#L22-L27) telah diverifikasi mencerminkan fokus kontribusi masing-masing anggota di riwayat Git tanpa klaim fiktif.

---

## 3. Tahap 3: Perapian Keamanan, Test Web, & Dokumentasi (Urutan 0 Minggu 15)

1. **Pengetatan Route Logout (`routes/web.php:43`):**  
   Mengubah rute `/logout` dari `Route::match(['get', 'post'], ...)` menjadi `Route::post('/logout', ...)` untuk mencegah serangan CSRF logout melalui tautan/tag gambar `GET`, setelah memastikan seluruh tombol logout di `layout.blade.php` menggunakan form `POST`.
2. **Penambahan 4 Feature Test Web Penolakan (403 Forbidden):**
   * `test_dosen_lain_dilarang_menilai_submission_via_web` di [`AuthorizationWebTest.php`](../../tests/Feature/AuthorizationWebTest.php)
   * `test_mahasiswa_tidak_terdaftar_dilarang_melihat_detail_mata_kuliah_web` di [`AuthorizationWebTest.php`](../../tests/Feature/AuthorizationWebTest.php)
   * `test_non_admin_dilarang_eskalasi_role_lewat_http_update_pengguna` di [`AuthorizationWebTest.php`](../../tests/Feature/AuthorizationWebTest.php)
   * `test_dosen_lain_dan_mahasiswa_dilarang_menghapus_materi` di [`FileUploadSecurityTest.php`](../../tests/Feature/FileUploadSecurityTest.php)
3. **Pemutakhiran Akurasi [`docs/keamanan.md`](../keamanan.md):**  
   Memperbarui pemetaan baris 7, 8, dan 9 pada Tabel Matriks Titik Rawan IDOR agar 100% sesuai dengan nama test endpoint Web dan aksi yang diuji.
4. **Sinkronisasi [`README.md`](../../README.md):**  
   Memperbaiki URL repositori `git clone`, melengkapi daftar fitur hingga Minggu 15 (termasuk Fitur Diferensiasi #7 Pengumuman Mata Kuliah), dan menautkan seluruh dokumen resmi di `docs/`.

---

## 4. Verifikasi Checkpoint Minggu 15 (Bagian Tika)

* [x] Seluruh rute `logout` hanya menerima `POST`.
* [x] Seluruh baris di `docs/keamanan.md` memiliki pengujian HTTP yang tepat sasaran dan lulus (`PASS`).
* [x] Menguasai minimal 1 fitur yang bukan ditulis sendiri (alur Event, Queue Worker, & Notification Asinkron).
* [x] Tabel pembagian di `README.md` konsisten dengan `git shortlog -sn --all`.
