# Laporan Praktikum Minggu 15 — Integrasi Proyek dan Perapian Akhir
## Nama: Oktavia Nur Rahmadani
## NIM: 10241060 / 10241064
## Kelompok: 06 (EduKampus)
**Peran Minggu 15 (Urutan 1):** Perapian REST API `/api/v1`, Konfigurasi Timezone, `DemoAccountSeeder`, & Dokumentasi  
**Repositori:** KampusLMS (Laravel 12)  
**Dokumen & Berkas Terkait:** [`docs/api.md`](../api.md), [`app/Http/Controllers/Api/CourseController.php`](../../app/Http/Controllers/Api/CourseController.php), [`app/Http/Controllers/Api/AssignmentController.php`](../../app/Http/Controllers/Api/AssignmentController.php), [`app/Http/Controllers/Api/SubmissionController.php`](../../app/Http/Controllers/Api/SubmissionController.php), [`config/app.php`](../../config/app.php), [`database/seeders/DemoAccountSeeder.php`](../../database/seeders/DemoAccountSeeder.php)

---

## 1. Tahap 1: READ — Memahami Kode Anggota Lain (Persiapan UAS)

Sesuai instruksi Modul 15 Subbab 15.3 (READ) dan kriteria UAS Subbab 16.1 (*setiap anggota wajib menguasai minimal satu fitur non-API yang bukan tulisannya*), saya menelusuri alur **Otorisasi Policy & Anti-IDOR Unduhan Berkas Privat** serta **Pembersihan Berkas Fisik di Model Event**:

### 1.1 Alur Fitur 1: Proteksi Unduhan Berkas Submission (`SubmissionController@download` & `SubmissionPolicy`)
Berkas yang ditelusuri:
1. [`routes/web.php`](../../routes/web.php#L67-L69)
2. [`app/Http/Controllers/SubmissionController.php`](../../app/Http/Controllers/SubmissionController.php#L65-L95)
3. [`app/Policies/SubmissionPolicy.php`](../../app/Policies/SubmissionPolicy.php#L26-L77)

**Penjelasan Alur Kerja:**
1. Berkas tugas mahasiswa disimpan pada disk privat `'local'` (`storage/app/private/submissions/{assignment_id}`), bukan di `public/`, sehingga tidak memiliki URL publik dan tidak dapat diakses langsung oleh Nginx/Apache.
2. Saat pengguna mengakses rute `GET /submissions/{submission}/download`, `SubmissionController@download` memanggil `$submission->loadMissing(['assignment.course'])` terlebih dahulu agar relasi tersedia tanpa memicu *lazy loading violation*.
3. Controller memanggil `Gate::authorize('view', $submission)` yang mendelegasikan pemeriksaan ke `SubmissionPolicy@view`:
   * **Admin:** diizinkan mengunduh semua submission.
   * **Dosen:** hanya diizinkan jika `$submission->assignment?->course` memiliki `lecturer_id === $user->id` (dosen pengampu MK terkait).
   * **Mahasiswa:** hanya diizinkan jika `$submission->user_id === $user->id` (pemilik submission itu sendiri). Mahasiswa lain langsung ditolak dengan status `403 Forbidden` (menutup celah IDOR).
4. Setelah lolos otorisasi, controller mengecek keberadaan `$submission->file_path` di disk `'local'` (dengan fallback `'public'` untuk kompatibilitas data lama) dan mengirim file menggunakan `Storage::disk('local')->download(...)` dengan nama file asli `original_name`.

### 1.2 Alur Fitur 2: Pembersihan Berkas Fisik Otomatis (`Course::deleting` & `Material::deleting`)
Berkas yang ditelusuri:
1. [`app/Models/Course.php`](../../app/Models/Course.php#L29-L48)
2. [`app/Models/Material.php`](../../app/Models/Material.php#L26-L33)

**Penjelasan Alur Kerja:**
1. Ketika sebuah mata kuliah dihapus (baik melalui controller Web, Artisan, maupun seeder), model event `Course::deleting` dijalankan sebelum baris database terhapus oleh *cascade delete*.
2. Event memanggil `$course->loadMissing(['materials', 'assignments.submissions'])` untuk memuat seluruh materi dan submission secara efisien tanpa *lazy loading*, lalu menghapus setiap `file_path` yang ada di `Storage::disk('local')`.
3. Pendekatan di level Model Event mencegah terjadinya *orphan files* (berkas fisik yatim di disk server) meskipun penghapusan dipicu dari luar controller Web.

---

## 2. Tahap 2: Perapian Kontrak REST API `/api/v1` (Spec §5)

1. **Paginasi `GET /api/v1/courses/{id}/materials` ([`CourseController.php`](../../app/Http/Controllers/Api/CourseController.php#L54-L65)):**
   Mengubah `->get()` menjadi `->paginate(15)` sehingga `MaterialResource::collection($materials)` menghasilkan blok `"meta"` (`current_page`, `last_page`, `total`) sesuai kontrak Spec §5.
2. **Penghapusan Kebocoran `file_path` pada API Resource:**
   Menghapus field `'file_path'` dari [`MaterialResource.php`](../../app/Http/Resources/MaterialResource.php) dan [`SubmissionResource.php`](../../app/Http/Resources/SubmissionResource.php) agar lokasi internal storage privat server tidak terekspos ke klien API, sambil mempertahankan `original_name`, `file_size`, dan metadata publik lainnya.
3. **Sinkronisasi Event Notifikasi, Policy, & Validasi Endpoint API:**
   * [`Api\AssignmentController.php`](../../app/Http/Controllers/Api/AssignmentController.php): Menambahkan `AssignmentPublished::dispatch($assignment)` pada `store` saat status `published`/`active`, serta pada `update` saat transisi dari `draft` ke `published`/`active`; menyelaraskan aturan validasi `instructions` menjadi `nullable` agar seragam dengan skema database dan controller Web.
   * [`Api\SubmissionController.php`](../../app/Http/Controllers/Api/SubmissionController.php): Mengganti pemeriksaan otorisasi manual pada `grade()` dengan `Gate::authorize('grade', $submission)` (memanfaatkan `SubmissionPolicy@grade` yang konsisten dengan kepemilikan MK) dan memicu `GradeSubmitted::dispatch($grade, $submission)` setelah nilai disimpan.
4. **Perbaikan & Penambahan Feature Test API serta Pemutakhiran `docs/api.md`:**
   * [`NotificationApiTest.php`](../../tests/Feature/Api/NotificationApiTest.php): Mengganti string kelas fiktif `'App\Notifications\AssignmentCreated'` menjadi `NewAssignmentNotification::class`.
   * Menambahkan test paginasi dan pencegahan kebocoran `file_path` pada [`CourseApiTest.php`](../../tests/Feature/Api/CourseApiTest.php), test dispatch `AssignmentPublished` pada [`AssignmentApiTest.php`](../../tests/Feature/Api/AssignmentApiTest.php), serta test dispatch `GradeSubmitted` dan pengecekan `file_path` pada [`SubmissionApiTest.php`](../../tests/Feature/Api/SubmissionApiTest.php).
   * Menyelaraskan contoh respons di [`docs/api.md`](../api.md) (penambahan `meta` pada `GET /courses/{id}/materials`, penghapusan `file_path`, `instructions` opsional, dan `NewAssignmentNotification`).

---

## 3. Tahap 3: Penyeragaman Konfigurasi Timezone & `DemoAccountSeeder`

1. **Zona Waktu Aplikasi ([`config/app.php`](../../config/app.php#L68) & [`.env.example`](../../.env.example)):**
   * Mengubah `'timezone'` di `config/app.php` menjadi `env('APP_TIMEZONE', 'Asia/Jakarta')`.
   * Menambahkan `APP_TIMEZONE=Asia/Jakarta` dan `SESSION_SECURE_COOKIE=false` (dengan catatan `true` di produksi HTTPS) ke `.env.example`.
2. **Sinkronisasi [`DemoAccountSeeder.php`](../../database/seeders/DemoAccountSeeder.php) dengan [`docs/deployment.md`](../deployment.md#L467-L471):**
   * Menambahkan konfigurasi `demo_passwords` per peran pada `config/app.php` dengan nilai default yang selaras 100% dengan tabel akun demo produksi di `docs/deployment.md` (`KampusLMS@Admin2026!`, `KampusLMS@Dosen2026!`, `KampusLMS@Mhs2026!`).
   * Memperbarui `DemoAccountSeeder.php` agar menetapkan kata sandi sesuai peran masing-masing akun dan memperbarui komentar override di `.env.example`.

---

## 4. Verifikasi Pengujian Otomatis

Seluruh pengujian dijalankan setelah perubahan final:

```bash
php artisan test tests/Feature/Api
php artisan test
```

* **Hasil `tests/Feature/Api`:** **34 passed (109 assertions)** — seluruh suite API (`AssignmentApiTest`, `AuthApiTest`, `CourseApiTest`, `NotificationApiTest`, `SubmissionApiTest`) **100% PASS**.
* **Hasil Seluruh Proyek (`php artisan test`):** **124 passed (430 assertions)** — **100% PASS** tanpa ada test gagal atau dilewati.
