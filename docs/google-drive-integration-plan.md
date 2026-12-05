# Implementation Plan: Integrasi Google Drive per Proyek ISO

- **Fase:** Phase 10 --- Google Drive OAuth 2.0 & Direct File Upload
- **Tanggal Penyusunan:** 4 Desember 2026
- **Status:** Disetujui untuk Perencanaan (Siap Eksekusi)
- **Arsitektur:** Contract-Service-Repository Pattern (Laravel 13 / PHP 8.4, tanpa dependensi Composer tambahan dengan memanfaatkan Laravel HTTP Client)

---

## 1. Latar Belakang & Tujuan

Pada fase MVP sebelumnya, BestQ DMS hanya menyimpan referensi tautan Google Drive yang disalin secara manual oleh Department PIC. Pada fase ini, BestQ DMS diintegrasikan langsung dengan **Google Drive API v3** menggunakan **OAuth 2.0 per Proyek ISO** sehingga:

1. Setiap proyek ISO dapat dihubungkan langsung ke akun Google Drive milik instansi terkait.
2. Struktur folder (`Proyek -> Departemen -> Folder ISO`) dibuat secara otomatis dan terstruktur di Google Drive instansi tanpa perlu dibuat manual.
3. Department PIC cukup mengunggah file dokumen langsung melalui antarmuka BestQ DMS tanpa perlu membuka Google Drive dan menyalin tautan manual.
4. Konsultan dan auditor tetap dapat membuka *In-App Document Preview* secara lancar di dalam halaman review proyek.

---

## 2. Keputusan Desain yang Disepakati

| No | Aspek | Keputusan |
| :--- | :--- | :--- |
| 1 | **Level Koneksi Drive** | **Per Proyek ISO (`iso_projects`)** --- setiap proyek terhubung ke akun Google Drive instansi masing-masing. |
| 2 | **Wewenang Menghubungkan / Memutus Drive** | **Consultant Admin** dan **Organization Admin** (khusus proyek milik organisasinya sendiri). |
| 3 | **Waktu Pembuatan Folder Drive** | **Otomatis saat dibutuhkan (On-Demand / Lazy):** 1 folder induk proyek dibuat langsung saat proyek dihubungkan (1-2 detik); subfolder departemen dan subfolder klausul ISO dibuat otomatis saat unggahan pertama di folder tersebut. |
| 4 | **Metode Input Dokumen PIC** | **Khusus Upload File Langsung** di UI (maksimal 20 MB). Saat mengajukan ulang revisi, PIC mengunggah file revisi baru yang disimpan sebagai **file baru** di Google Drive (file lama tetap menjadi arsip, tautan aktif diperbarui ke file terbaru). |
| 5 | **Hak Akses File di Google Drive** | **`Anyone with the link` (Viewer / Hanya Baca)** agar *Side-by-Side In-App Preview* berjalan lancar untuk konsultan dan auditor eksternal tanpa kendala *Request Access*. |
| 6 | **Penghapusan Dokumen di DMS** | **File di Drive tetap aman.** Menghapus dokumen di BestQ DMS hanya melakukan *soft-delete* pada catatan database aplikasi, tidak pernah menghapus atau memindahkan file ke Trash di Google Drive. |
| 7 | **Scope OAuth Google** | `https://www.googleapis.com/auth/drive.file` + `https://www.googleapis.com/auth/userinfo.email` (**Non-Sensitive Scope**: gratis, tanpa audit keamanan berbayar CASA, dan hanya mengakses folder/file yang dibuat oleh BestQ DMS). |

---

## 3. Struktur Folder Otomatis di Google Drive Instansi

Ilustrasi perubahan isi Google Drive instansi (misalnya `mutu@kampus.ac.id`):

1. **Saat Admin klik "Hubungkan Google Drive":**
   ```text
   My Drive/
    └── BestQ DMS - Implementasi ISO 9001:2015/
   ```
2. **Saat PIC BAAK mengunggah file pertama (`SOP-KRS-2026.pdf`) ke folder "03. Prosedur Operasional (SOP)":**
   ```text
   My Drive/
    └── BestQ DMS - Implementasi ISO 9001:2015/
         └── BAAK - Biro Administrasi Akademik/
              └── 03. Prosedur Operasional (SOP)/
                   └── SOP-KRS-2026.pdf
   ```
3. **Saat PIC BAAK mengunggah file kedua atau revisi pada folder yang sama:**
   ID folder Google Drive sudah tersimpan di database, sehingga file langsung diunggah ke folder tersebut tanpa membuat folder baru.

---

## 4. Konfigurasi Google Cloud Console & Environment

Cukup **1 aplikasi OAuth** dibuat oleh penyedia BestQ DMS di Google Cloud Console. Instansi klien tidak perlu melakukan konfigurasi teknis apa pun.

### 4.1 Variabel `.env` & `config/services.php`
Tambahkan pada `.env` dan `.env.example`:
```env
GOOGLE_DRIVE_CLIENT_ID=
GOOGLE_DRIVE_CLIENT_SECRET=
GOOGLE_DRIVE_REDIRECT_URI="${APP_URL}/google-drive/callback"
```

Tambahkan pada `config/services.php`:
```php
'google_drive' => [
    'client_id' => env('GOOGLE_DRIVE_CLIENT_ID'),
    'client_secret' => env('GOOGLE_DRIVE_CLIENT_SECRET'),
    'redirect_uri' => env('GOOGLE_DRIVE_REDIRECT_URI', env('APP_URL') . '/google-drive/callback'),
    'scopes' => [
        'https://www.googleapis.com/auth/drive.file',
        'https://www.googleapis.com/auth/userinfo.email',
    ],
],
```

---

## 5. Desain Database & Migrasi

### 5.1 Tabel Baru: `project_google_drive_connections`
Menyimpan status koneksi dan token OAuth 2.0 terenkripsi untuk setiap proyek ISO.

| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | `bigIncrements` | Primary key |
| `iso_project_id` | `foreignId` (unique, cascade delete) | Relasi 1-to-1 ke `iso_projects` |
| `connected_by` | `foreignId` (nullable, nullOnDelete) | Admin yang menghubungkan akun Google |
| `google_email` | `string` | Alamat email Google Drive yang terhubung |
| `access_token` | `text` | Disimpan terenkripsi (`encrypted` cast) |
| `refresh_token` | `text` | Disimpan terenkripsi (`encrypted` cast) |
| `token_expires_at` | `timestamp` (nullable) | Waktu kedaluwarsa `access_token` |
| `root_folder_id` | `string` (nullable, indexed) | ID folder induk proyek di Google Drive |
| `root_folder_url` | `string` (nullable) | URL `webViewLink` folder induk proyek |
| `created_at` / `updated_at` | `timestamps` | Metadata waktu |

### 5.2 Penambahan Kolom pada Tabel Existing
1. **`iso_project_department_folders`:**
   - `drive_folder_id` (`string`, nullable, indexed) --- ID folder Google Drive milik kombinasi `(Proyek, Departemen, Folder ISO)`.
   - `drive_folder_url` (`string`, nullable) --- Tautan langsung ke folder di Google Drive.
2. **`iso_project_folder_documents`:**
   - `original_filename` (`string`, nullable) --- Nama file asli saat diunggah.
   - `mime_type` (`string`, nullable) --- Tipe MIME file (misal `application/pdf`).
   - `file_size` (`unsignedBigInteger`, nullable) --- Ukuran file dalam byte.

---

## 6. Arsitektur Backend (Models, Contracts, Services, Controllers)

### 6.1 Models
- **Baru: `app/Models/ProjectGoogleDriveConnection.php`**
  - Cast `access_token` dan `refresh_token` menggunakan `'encrypted'`.
  - Cast `token_expires_at` menggunakan `'datetime'`.
  - Relasi `project(): BelongsTo` dan `connectedBy(): BelongsTo`.
  - Helper `isTokenExpired(): bool` (dengan buffer 60 detik sebelum expired).
- **Update: `app/Models/IsoProject.php`**
  - Relasi `googleDriveConnection(): HasOne`.
  - Helper `hasGoogleDriveConnected(): bool`.
- **Update: `app/Models/IsoProjectDepartmentFolder.php`**
  - Tambah `drive_folder_id` dan `drive_folder_url` ke `$fillable`.
- **Update: `app/Models/IsoProjectFolderDocument.php`**
  - Tambah `original_filename`, `mime_type`, `file_size` ke `$fillable`.
  - Helper `formattedFileSize(): ?string` (misal `1.4 MB`, `320 KB`).

### 6.2 Contract & Service Google Drive
- **Baru: `app/Contract/Services/GoogleDriveServiceContract.php`**
- **Baru: `app/Services/GoogleDriveService.php`** (di-bind di `app/Providers/RepositoryServiceProvider.php`)

Metode utama:
1. `isConfigured(): bool` --- Memastikan `client_id` dan `client_secret` sudah terisi.
2. `buildAuthorizationUrl(string $state): string` --- Membangun URL Google OAuth dengan `access_type=offline` dan `prompt=consent`.
3. `exchangeAuthorizationCode(string $code): array` --- Menukar `code` menjadi `access_token`, `refresh_token`, `expires_in`, serta mengambil `google_email` dari endpoint userinfo.
4. `getValidAccessToken(ProjectGoogleDriveConnection $connection): string` --- Menggunakan token yang masih valid atau otomatis me-refresh menggunakan `refresh_token`.
5. `findOrCreateFolder(ProjectGoogleDriveConnection $connection, string $folderName, ?string $parentFolderId = null): array` --- Mencari folder non-trashed di Drive API v3 sebelum membuat folder baru (idempoten).
6. `ensureDepartmentFolder(IsoProjectDepartmentFolder $assignment): array` --- Memastikan hierarki `[Root Proyek] -> [KODE - Nama Departemen] -> [Nama Folder ISO]` tersedia dan menyimpannya pada `iso_project_department_folders`.
7. `uploadFile(ProjectGoogleDriveConnection $connection, UploadedFile $file, string $parentFolderId, ?string $displayName = null): array` --- Mengunggah file via multipart upload ke Google Drive v3, menyetel permission `role=reader, type=anyone`, dan mengembalikan metadata (`file_id`, `web_view_link`, `original_filename`, `mime_type`, `file_size`).

### 6.3 Policy, Routes & Controllers
- **Update: `app/Policies/IsoProjectPolicy.php`**
  - Tambah `manageGoogleDrive(User $user, IsoProject $project): bool`:
    - `ConsultantAdmin`: diizinkan untuk semua proyek.
    - `OrganizationAdmin`: diizinkan hanya jika `$user->organization_id === $project->organization_id`.
    - `DepartmentPic`: ditolak (`false`).
- **Baru: `app/Http/Controllers/ProjectGoogleDriveController.php`**
  - `GET /projects/{project}/google-drive/connect` (`projects.google-drive.connect`): cek otorisasi, simpan state nonce + `project_id` di session, redirect ke Google OAuth.
  - `GET /google-drive/callback` (`google-drive.callback`): validasi state & otorisasi ulang, tukar kode OAuth, buat folder induk proyek `BestQ DMS - {project_name}`, simpan/perbarui `ProjectGoogleDriveConnection`, catat log aktivitas `google_drive_connected`, redirect ke `projects.show`.
  - `DELETE /projects/{project}/google-drive/disconnect` (`projects.google-drive.disconnect`): cek otorisasi, hapus record koneksi di database (file di Drive tetap aman), catat log aktivitas `google_drive_disconnected`.
- **Update: `app/Services/ProjectFolderDocumentService.php` & `app/Http/Controllers/DocumentReferenceController.php`**
  - Tambah `uploadDocument(int $departmentFolderId, UploadedFile $file, array $data, ?int $userId): IsoProjectFolderDocument`.
  - Tambah dukungan ganti file saat update dokumen (mengunggah file baru ke Drive dan memperbarui `drive_url`, `drive_file_id`, `original_filename`, `mime_type`, `file_size`).
  - Validasi upload: file wajib ada pada alur upload, ekstensi aman (`pdf, doc, docx, xls, xlsx, ppt, pptx, png, jpg, jpeg, csv, txt`), ukuran maksimal `20480` KB (20 MB).
  - Tetap pertahankan metode `addDocument()` untuk kompatibilitas backward dengan data dan test lama.
- **Update: `app/Services/ReviewDocumentService.php` & `app/Http/Controllers/DocumentReviewController.php`**
  - Perbarui `resubmit()` untuk menerima parameter opsional `?UploadedFile $file = null`:
    - Jika file diunggah: pastikan folder Drive tersedia, unggah sebagai **file baru** di Google Drive, perbarui `drive_url`, `drive_file_id`, `original_filename`, `mime_type`, `file_size`, ubah status menjadi `Pending`, dan catat metadata `previous_drive_file_id` di `activity_logs`.
- **Update: `app/Repositories/IsoProjectRepository.php` & `app/Repositories/IsoProjectDepartmentFolderRepository.php`**
  - Eager load relasi `googleDriveConnection` pada proyek.

---

## 7. Rencana Perubahan Antarmuka Pengguna (UI/UX)

### 7.1 Halaman Detail Proyek (`resources/views/projects/show.blade.php`)
Tambahkan panel **Koneksi Google Drive Proyek** (khusus untuk Consultant Admin & Organization Admin):
- **Kondisi Belum Terhubung:**
  - Tag status `Belum Terhubung` + deskripsi singkat.
  - Tombol **"Hubungkan Google Drive"** (mengarah ke `projects.google-drive.connect`).
  - Jika `.env` belum dikonfigurasi, tampilkan petunjuk singkat bahwa `GOOGLE_DRIVE_CLIENT_ID` dan `GOOGLE_DRIVE_CLIENT_SECRET` perlu diisi.
- **Kondisi Sudah Terhubung:**
  - Tag status hijau `Terhubung` + email akun Google instansi.
  - Tombol **"Buka Folder Induk Drive"** (membuka `root_folder_url` di tab baru).
  - Tombol **"Putuskan Koneksi"** dengan modal konfirmasi yang menegaskan bahwa seluruh file di Google Drive tetap aman.

### 7.2 Halaman Folder Departemen (`resources/views/my-folders/show.blade.php`)
- **Indikator Status Drive di Header Folder:**
  - Jika proyek belum terhubung Google Drive: tampilkan banner peringatan informatif agar Admin Organisasi/Konsultan menghubungkan Google Drive proyek terlebih dahulu, serta nonaktifkan tombol unggah.
  - Jika sudah terhubung: tampilkan status tersambung dan tombol **"Buka Folder di Drive"** (jika `drive_folder_url` sudah tersedia).
- **Modal Tambah Dokumen (Khusus Upload File):**
  - Form `enctype="multipart/form-data"` dengan input:
    - **Pilih Berkas Dokumen** (`<input type="file" name="document_file" required>`), auto-fill field Nama Dokumen dari nama file (tanpa ekstensi) agar PIC lebih cepat.
    - **Nama Dokumen** (`required`).
    - **Keterangan Tambahan** (`optional`).
  - Menghapus input URL manual dari form UI agar PIC tidak perlu repot buka Google Drive.
- **Modal Edit Dokumen:**
  - Ubah Nama Dokumen, Keterangan, dan opsional **Unggah File Pengganti** (membuat file baru di Drive).
- **Modal Ajukan Ulang Revisi:**
  - Form `enctype="multipart/form-data"` dengan input **Unggah File Revisi Baru** (membuat file baru di Google Drive dan memperbarui berkas aktif yang ditinjau reviewer) + Catatan Perbaikan.
- **Kartu & Tabel Dokumen:**
  - Menampilkan ukuran file (contoh: `1.2 MB`) secara ringkas bila tersedia.

---

## 8. Keamanan & Penanganan Error

1. **Enkripsi Token:** `access_token` dan `refresh_token` dienkripsi di database menggunakan Laravel `encrypted` cast (`APP_KEY`).
2. **Proteksi CSRF OAuth:** Parameter `state` menggunakan token acak 40 karakter yang dicocokkan terhadap session Laravel dan diverifikasi ulang terhadap hak akses user saat callback.
3. **Refresh Token Otomatis:** Jika `access_token` kedaluwarsa (1 jam), sistem otomatis meminta token baru memakai `refresh_token` secara transparan. Jika `refresh_token` dicabut oleh pemilik akun Google, sistem menampilkan pesan error ramah agar admin menghubungkan ulang Drive proyek.
4. **Penghapusan Aman:** Tidak ada pemanggilan endpoint `DELETE` Google Drive API di seluruh codebase; soft-delete hanya terjadi pada tabel database BestQ DMS.
5. **Audit Trail:** Seluruh aktivitas koneksi Drive (`google_drive_connected`, `google_drive_disconnected`), upload dokumen, dan upload revisi tercatat di `activity_logs`.

---

## 9. Checklist Tahapan Eksekusi

- [ ] **Phase 10.1 --- Konfigurasi & Database:**
  - Update `config/services.php` dan `.env.example`.
  - Buat & jalankan migrasi `project_google_drive_connections` dan penambahan kolom Drive pada `iso_project_department_folders` serta `iso_project_folder_documents`.
- [ ] **Phase 10.2 --- Models & Policy:**
  - Buat `ProjectGoogleDriveConnection`, perbarui `IsoProject`, `IsoProjectDepartmentFolder`, `IsoProjectFolderDocument`.
  - Tambah `manageGoogleDrive` pada `IsoProjectPolicy`.
- [ ] **Phase 10.3 --- Google Drive Service & OAuth Controller:**
  - Buat `GoogleDriveServiceContract` dan `GoogleDriveService` (HTTP Client + Drive API v3 + Viewer permission + auto token refresh).
  - Bind di `RepositoryServiceProvider`.
  - Buat `ProjectGoogleDriveController` dan daftarkan routes di `routes/web.php`.
- [ ] **Phase 10.4 --- Integrasi Upload & Revisi Dokumen:**
  - Perbarui `ProjectFolderDocumentService`, `DocumentReferenceController`, `ReviewDocumentService`, `DocumentReviewController`, dan Repositories terkait.
- [ ] **Phase 10.5 --- Pembaruan UI Blade:**
  - Perbarui `resources/views/projects/show.blade.php` (panel koneksi Google Drive proyek).
  - Perbarui `resources/views/my-folders/show.blade.php` (form upload file, edit file pengganti, resubmit file revisi, dan indikator Drive).
  - Jalankan `npm run build`.
- [ ] **Phase 10.6 --- Pengujian & Verifikasi:**
  - Buat `tests/Feature/ProjectGoogleDriveIntegrationTest.php`.
  - Jalankan seluruh automated test suite (`php artisan test`) dan pastikan 100% lulus.

---

## 10. Rencana Pengujian

### 10.1 Automated Tests (`tests/Feature/ProjectGoogleDriveIntegrationTest.php`)
- Consultant Admin dan Organization Admin (organisasi sama) dapat memulai koneksi dan memutus koneksi Google Drive proyek.
- Organization Admin dari organisasi lain dan Department PIC mendapatkan `403 Forbidden` saat mencoba menghubungkan/memutuskan Drive.
- Alur OAuth callback berhasil menyimpan `access_token` dan `refresh_token` terenkripsi, membuat folder induk proyek, serta mencatat `activity_logs`.
- Callback dengan `state` tidak valid ditolak dengan aman.
- Department PIC mengunggah file PDF/DOCX berhasil:
  - Membuat folder `[Departemen] -> [Folder ISO]` secara otomatis (on-demand) dan menyimpan `drive_folder_id`.
  - Mengunggah file ke Drive dan menyetel permission `Anyone with the link (Viewer)`.
  - Menyimpan `drive_url`, `drive_file_id`, `original_filename`, `mime_type`, `file_size`.
- Upload ditolak dengan pesan jelas apabila proyek belum terhubung Google Drive.
- Resubmit revisi dengan file baru mengunggah file baru ke Drive, memperbarui `drive_file_id` & `drive_url`, serta mereset status ke `Pending`.
- Menghapus dokumen hanya melakukan soft-delete di database tanpa memanggil API delete Google Drive.

### 10.2 Verifikasi Manual Setelah Setup Kredensial `.env`
1. Isi `GOOGLE_DRIVE_CLIENT_ID` dan `GOOGLE_DRIVE_CLIENT_SECRET` dari Google Cloud Console di `.env`.
2. Klik **Hubungkan Google Drive** pada salah satu proyek -> login akun Google -> pastikan folder induk `BestQ DMS - [Nama Proyek]` muncul di Google Drive.
3. Login sebagai Department PIC -> unggah file PDF -> pastikan subfolder departemen & klausul terbentuk otomatis di Drive dan file masuk ke dalamnya.
4. Login sebagai Consultant Admin -> klik **Preview & Review** -> pastikan dokumen PDF langsung tampil di modal *Side-by-Side In-App Preview* tanpa permintaan akses Google.
5. Minta revisi -> login sebagai PIC -> klik **Ajukan Ulang** dan unggah file revisi baru -> pastikan file baru muncul di Drive dan preview konsultan menampilkan file revisi terbaru.
