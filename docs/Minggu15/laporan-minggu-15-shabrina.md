# Laporan Minggu 15 

## Nama: Shabrina Putri Az-Zahra
## NIM: 10241066
## Kelompok: 06 

## 1. Tahap 1: READ — Memahami Kode Anggota Lain (Persiapan UAS)

Sesuai instruksi Modul 15 Subbab 15.3 (READ) dan kriteria evaluasi UAS (*setiap anggota wajib memahami minimal satu fitur yang bukan tulisannya*), saya menelusuri alur **Fitur Diferensiasi #7: Pengumuman Mata Kuliah & Broadcast Notifikasi Asinkron** (ditulis oleh Tika Mila Wahyuni pada PR #62) serta **Proteksi Policy Anti-IDOR pada Submission** (`SubmissionPolicy` & `SubmissionController`):

### 1.1 Alur Fitur: Pengumuman Mata Kuliah & Broadcast Notifikasi (`AnnouncementController`)

Berkas yang ditelusuri:
1. [`routes/web.php`](../../routes/web.php#L183-L185)
2. [`app/Http/Requests/StoreAnnouncementRequest.php`](../../app/Http/Requests/StoreAnnouncementRequest.php)
3. [`app/Policies/AnnouncementPolicy.php`](../../app/Policies/AnnouncementPolicy.php)
4. [`app/Models/Announcement.php`](../../app/Models/Announcement.php)
5. [`app/Http/Controllers/AnnouncementController.php`](../../app/Http/Controllers/AnnouncementController.php)
6. [`app/Notifications/NewAnnouncementNotification.php`](../../app/Notifications/NewAnnouncementNotification.php)
7. [`resources/views/courses/show.blade.php`](../../resources/views/courses/show.blade.php#L547-L668)

**Penjelasan Alur Kerja:**
1. **Routing & Request:** Permintaan pembuatan pengumuman dikirim ke `POST /mata-kuliah/{course}/pengumuman` (`pengumuman.store`) yang berada di dalam middleware `auth` dan diarahkan ke `AnnouncementController@store`.
2. **Validasi Server-Side:** `StoreAnnouncementRequest` memvalidasi `title` (`required|string|max:255`), `content` (`required|string|max:5000`), dan `is_pinned` (`nullable|boolean`) dengan pesan error berbahasa Indonesia.
3. **Otorisasi Gate/Policy:** Controller memanggil `Gate::authorize('create', [Announcement::class, $course])`. Pada `AnnouncementPolicy::create()`, hanya **Admin** atau **Dosen pengampu mata kuliah tersebut** (`$course->lecturer_id === $user->id`) yang diizinkan; dosen lain dan mahasiswa ditolak dengan `403 Forbidden`.
4. **Penyimpanan & Broadcast Asinkron:** Setelah baris `Announcement` dibuat di database, controller mengambil seluruh peserta kelas dalam 1 query (`$course->students()->get()`) lalu menyiarkan `NewAnnouncementNotification` via `Notification::send($students, ...)`. Karena `NewAnnouncementNotification` mengimplementasikan `ShouldQueue`, setiap pengiriman notifikasi diproses di background queue tanpa memblokir HTTP request dosen.
5. **Keamanan & Navigasi Payload:** `NewAnnouncementNotification::toDatabase()` memanggil `$this->announcement->loadMissing(['course', 'author'])` agar tidak melanggar `Model::preventLazyLoading()`, lalu menyertakan `url` relatif menuju tab pengumuman (`route('mata-kuliah.show', ['course' => ..., 'tab' => 'pengumuman'], false)`).
6. **Penghapusan Aman:** `AnnouncementController@destroy` memanggil `$announcement->loadMissing('course')` dan `Gate::authorize('delete', $announcement)` sebelum menghapus pengumuman, lalu kembali ke tab `pengumuman` dengan flash message PRG.

### 1.2 Alur Proteksi Anti-IDOR pada Submission (`SubmissionPolicy` & `SubmissionController`)

Berkas yang ditelusuri:
1. [`app/Policies/SubmissionPolicy.php`](../../app/Policies/SubmissionPolicy.php#L26-L77)
2. [`app/Http/Controllers/SubmissionController.php`](../../app/Http/Controllers/SubmissionController.php#L49-L130)

**Penjelasan Ringkas:**
* Pada `SubmissionController@show()`, `download()`, dan `grade()`, controller selalu memanggil `$submission->loadMissing(...)` sebelum `Gate::authorize('view', $submission)` atau `Gate::authorize('grade', $submission)`.
* `SubmissionPolicy@view()` mengizinkan **Admin** melihat semua, **Dosen** hanya jika `lecturer_id === $user->id` pada mata kuliah terkait, dan **Mahasiswa** hanya jika `$submission->user_id === $user->id`. Mahasiswa lain yang mencoba menebak ID submission via URL langsung ditolak dengan `403 Forbidden`, sedangkan `download()` membaca berkas dari disk privat `'local'` (`storage/app/private`).

---

## 2. Tahap 2: Implementasi Perapian Minggu 15 (Urutan 2)

1. **Halaman Error Kustom `419` dan `500`:**
   * [`resources/views/errors/419.blade.php`](../../resources/views/errors/419.blade.php): Menampilkan pesan ramah *Sesi Halaman Kedaluwarsa* (`419`) selaras tema `403`/`404`, dilengkapi tombol **Muat Ulang Halaman** dan navigasi ke **Dashboard** (`@auth`) atau **Login** (`@else`).
   * [`resources/views/errors/500.blade.php`](../../resources/views/errors/500.blade.php): Menampilkan pesan ramah *Terjadi Gangguan Server* (`500`) menggunakan template mandiri tanpa query database/session dan **tanpa mencetak** pesan exception, stack trace, path file, maupun error SQL.
2. **Pembersihan Query Database dari `layout.blade.php`:**
   * Memindahkan query `User::where(...)` (mode demo lokal) serta `$headerUser->unreadNotifications()->count()` dan `$headerUser->notifications()->latest()->take(5)->get()` dari [`layout.blade.php`](../../resources/views/components/layout.blade.php) ke `View::composer('components.layout', ...)` di [`AppServiceProvider.php`](../../app/Providers/AppServiceProvider.php#L30-L60) dengan pemeriksaan `auth()->check()`.
   * Memverifikasi seluruh tombol keluar pada navbar desktop dan mobile drawer di `layout.blade.php` menggunakan `<form method="POST" action="{{ route('logout') }}">` (bukan tautan GET).
   * Memperbaiki posisi dropdown notifikasi pada layar mobile (`fixed left-4 right-4 top-[74px] sm:absolute ...`) agar tidak terpotong di tepi kiri viewport sempit.
3. **Daftar Mahasiswa Belum Mengumpulkan & Perapian View Tugas:**
   * Pada [`AssignmentController::show()`](../../app/Http/Controllers/AssignmentController.php#L120-L150), menambahkan query efisien 1-kueri untuk `$unsubmittedStudents` (mahasiswa terdaftar pada `$assignment->course` yang `id`-nya belum ada pada `$allSubmissions`, tanpa N+1 dan lolos `Model::preventLazyLoading()`).
   * Pada [`assignments/show.blade.php`](../../resources/views/assignments/show.blade.php), menambahkan ringkasan jumlah *Belum Mengumpulkan* pada kartu samping serta tabel **Belum Mengumpulkan** lengkap dengan *empty state* dan pembungkus `overflow-x-auto`.
   * Pada [`assignments/edit.blade.php`](../../resources/views/assignments/edit.blade.php) dan [`AssignmentController.php`](../../app/Http/Controllers/AssignmentController.php), menambahkan `@error('status')` serta menyelaraskan opsi dan validasi status (`draft`, `active`, `published`, `closed`) berikut pemicuan event `AssignmentPublished` untuk `active` maupun `published`.
4. **Audit *Empty State*, Konsistensi Istilah Indonesia, & Ketahanan Teks Panjang:**
   * Memeriksa dan merapikan `courses/index.blade.php`, `submissions/index.blade.php`, `grades/index.blade.php`, `notifications/index.blade.php`, dan `users/index.blade.php`:
     * Memastikan setiap daftar memiliki blok `@if ($items->isEmpty())` dengan ikon, pesan informatif yang membedakan kondisi data nol vs filter aktif, serta tombol aksi terarah (*Reset Filter* / *Tambah* / *Lihat Mata Kuliah*).
     * Menyeragamkan istilah Indonesia (mis. `"Semua Role"` $\rightarrow$ `"Semua Peran"` dan konfirmasi hapus formal `"Apakah Anda yakin..."` di `users/index.blade.php`, `"Atur Ulang Filter"`).
     * Memastikan seluruh tabel terbungkus `overflow-x-auto` dan menambahkan kelas `min-w-0`, `break-words`, `break-all`, serta `max-w-full` pada judul panjang, email, nama berkas, dan `<select>` filter agar tidak merusak lebar halaman.
     * Memastikan seluruh tombol hapus menggunakan warna rose/merah dan `onsubmit="return confirm(...)"`, serta tidak ada penggunaan `{!! !!}` pada view Blade.

---

## 3. Tahap 3: BREAK & Uji Ketahanan UI (Hasil Pengamatan Nyata)

### 3.1 Uji Kondisi Nol Data (`migrate:fresh` tanpa seeder) & Error Pages

Pengujian dijalankan terhadap basis data SQLite terisolasi setelah `php artisan migrate:fresh --force` **tanpa seeder** (kondisi 0 mata kuliah, 0 tugas, 0 submission, 0 nilai, 0 notifikasi) serta melalui server lokal `127.0.0.1:8000`:

| Skenario Uji | Rute / View | Hasil Pengamatan Nyata |
|---|---|---|
| **Halaman 404 kustom** | `GET /halaman-ngawur` (live `127.0.0.1:8000` & test kernel) | Mengembalikan status HTTP `404` dengan tampilan `404.blade.php` (*"Halaman Tidak Ditemukan"*). |
| **Halaman 419 kustom** | Render `errors.419` (guest) | Menampilkan *"419 — Sesi Halaman Kedaluwarsa"* beserta tombol *Muat Ulang Halaman* dan *Kembali ke Login*. |
| **Halaman 500 kustom (anti-leak)** | Render `errors.500` dengan `RuntimeException` berisi `SQLSTATE` & path sensitif | Menampilkan *"500 — Terjadi Gangguan Server"*; teks `SQLSTATE`, kata sandi simulasi, dan path server **tidak muncul** di output HTML. |
| **Daftar Mata Kuliah (0 data)** | `GET /mata-kuliah` (admin & mahasiswa) | HTTP `200`, menampilkan ikon `menu_book`, pesan *"Belum ada mata kuliah tersedia"*, dan tombol *Tambah Mata Kuliah Pertama* (khusus admin). |
| **Daftar Pengumpulan (0 data)** | `GET /submissions` (admin & mahasiswa) | HTTP `200`, menampilkan ikon `inbox`, pesan *"Belum ada pengumpulan tugas"*, dan tombol *Lihat Mata Kuliah* (mahasiswa). |
| **Rekap Nilai (0 data)** | `GET /grades` (admin & mahasiswa) | HTTP `200`, menampilkan ikon `grading`, pesan *"Belum Ada Data Perkuliahan"*, dan tombol *Lihat Daftar Mata Kuliah*. |
| **Notifikasi (0 data & filter unread)** | `GET /notifications` & `?filter=unread` | HTTP `200`, menampilkan *"Belum Ada Notifikasi"* / *"Tidak Ada Notifikasi Belum Dibaca"* beserta tautan navigasi. |
| **Pengguna (filter hasil kosong)** | `GET /pengguna?role=dosen` (0 dosen) | HTTP `200`, menampilkan *"Tidak ada pengguna yang cocok"* dan tombol *Atur Ulang Filter*. |

### 3.2 Uji Nama Panjang, `Belum Mengumpulkan`, & `View::composer`

* **Pengujian `AssignmentController@show` (`Model::preventLazyLoading()` aktif):** Dengan mata kuliah bernama 103 karakter, judul tugas panjang, berkas bernama `laporan_tugas_minggu_15_super_panjang_tanpa_spasi_sama_sekali_untuk_uji_ketahanan_tampilan_mobile_375px.pdf`, 1 mahasiswa sudah mengumpulkan (`Andi Sudah Kumpul`), 1 mahasiswa belum mengumpulkan (`Budi Belum Kumpul`), serta 1 notifikasi pengumuman belum dibaca:
  * Halaman `/tugas/{id}` merespons `200 OK` tanpa *LazyLoadingViolationException*.
  * Bagian `#belum-mengumpulkan` hanya menampilkan `Budi Belum Kumpul` dan tidak mencantumkan `Andi Sudah Kumpul`.
  * Header navbar menampilkan notifikasi pengumuman melalui `View::composer('components.layout', ...)`.
* **Pengujian `/tugas/{id}/edit`:** Merespons `200 OK`, opsi status `draft`, `active`, `published`, dan `closed` tampil lengkap beserta blok `@error('status')`.
* **Catatan Uji Peramban Layar HP (`375px`):** Pemeriksaan kelas responsif (`overflow-x-auto`, `overflow-x-clip`, `fixed left-4 right-4` dropdown notifikasi, `min-w-0`, `break-words`) telah dikompilasi melalui `npm run build`. Koneksi otomasi Chrome DevTools (`DevToolsActivePort`) pada lingkungan eksekusi sesi ini sedang tidak aktif, sehingga verifikasi visual langsung pada viewport `375px` di Chrome DevTools lokal dilakukan sebagai pengecekan manual akhir sebelum penggabungan PR.

---

## 4. Verifikasi Build & Pengujian Otomatis

Perintah verifikasi yang dijalankan setelah seluruh perubahan final:

```bash
npm run build
php artisan view:clear
php artisan test
```

* **`npm run build`:** Selesai dalam `4.61s` (`public/build/assets/app-C_M0-UJV.css` `88.39 kB`).
* **`php artisan view:clear`:** Cache Blade view dibersihkan dengan sukses.
* **`php artisan test`:** **124 passed (430 assertions)** dalam `21.51s` (**100% PASS**, 0 gagal, 0 dilewati).
* **Audit Keamanan Blade (`Select-String` pada `resources/views/**/*.blade.php`):** 0 temuan `{!! !!}`, 0 temuan `User::where`, dan 0 temuan query `unreadNotifications`/`notifications(` di dalam berkas Blade.
