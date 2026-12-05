<p align="center">
  <img src="public/images/bestq-logo.png" alt="Best-Q Institute Logo" width="240">
</p>

# BestQ DMS — ISO Document Management System

Sistem Manajemen Dokumen (Document Management System) berbasis web untuk mendukung pendampingan, pengelolaan, verifikasi, dan audit kesiapan dokumen standar ISO (seperti ISO 9001:2015 dan ISO 21001:2018) di seluruh unit kerja organisasi, terintegrasi langsung dengan Google Drive dan notifikasi email.

---

## Fitur Utama

### 1. Manajemen Standar & Proyek ISO
- **Master Standar ISO & Template Klausul**: Kelola standar ISO beserta daftar folder wajib (*required*) dan opsional (*optional*).
- **Master Organisasi, Unit Kerja (Department), & Pengguna**: Pemisahan data multi-organisasi dengan hak akses berbasis peran (*Role-Based Access Control*).
- **Otomatisasi Struktur Folder Proyek**: Saat proyek ISO dibuat, seluruh folder wajib langsung digenerate dan didistribusikan ke setiap unit kerja terkait, serta mendukung penambahan folder opsional maupun folder kustom.

### 2. Pengumpulan & Review Dokumen Terintegrasi
- **Workspace Master-Detail per Unit Kerja**: Konsultan dan Admin Organisasi dapat meninjau dokumen per unit kerja lengkap dengan pencarian folder, filter status (`Semua`, `Menunggu Review`, `Revisi`, `Disetujui`), dan toggle sembunyikan folder kosong.
- **Side-by-Side In-App Review**: Pratinjau berkas Google Drive langsung di dalam aplikasi sambil menyetujui (*Approve*) atau meminta revisi (*Request Revision*) beserta catatan review secara *real-time* tanpa reload halaman.
- **Portal PIC Unit Kerja (`My Folders`)**: PIC setiap unit kerja hanya melihat folder proyek yang menjadi tanggung jawabnya, dapat mengunggah berkas baru, serta memperbaiki dokumen yang berstatus *Perlu Revisi*.

### 3. Integrasi Google Drive OAuth 2.0 (Per Proyek)
- Koneksi Google Drive independen per proyek ISO menggunakan OAuth 2.0 (scope non-sensitif `drive.file` dan `userinfo.email`) dengan penyimpanan token terenkripsi.
- **On-Demand Folder Provisioning**: Struktur folder otomatis dibuat di Google Drive proyek (`BestQ DMS - [Proyek] / [Kode - Unit Kerja] / [Nama Folder Klausul]`) saat berkas pertama diunggah.
- Mendukung dua mode penyerahan dokumen: **Upload File Langsung ke Google Drive** atau **Tautkan URL Google Drive** secara manual.

### 4. Dashboard Tugas & Kesiapan Unit
- **Tugas Saya (`/my-tasks`)**:
  - Untuk **PIC Unit Kerja**: menampilkan daftar dokumen yang perlu direvisi dan folder wajib yang masih kosong.
  - Untuk **Consultant Admin / Organization Admin**: menampilkan antrean review terprioritas (pengajuan baru vs pengajuan ulang revisi) serta peringatan proyek yang belum terhubung ke Google Drive.
- **Kesiapan Unit (`/readiness`)**: memantau persentase kelengkapan dan verifikasi dokumen setiap unit kerja (diurutkan dari unit yang paling tertinggal), dilengkapi filter cepat, tombol **Ingatkan PIC**, dan ekspor laporan **CSV** (UTF-8 BOM, siap dibuka di Excel).

### 5. Notifikasi In-App, Email, & Audit Trail
- **Notifikasi Real-Time & Email**: Notifikasi lonceng di aplikasi dan pengiriman email otomatis saat dokumen diajukan, direview (disetujui/perlu revisi), maupun saat admin mengirim pengingat kesiapan ke PIC unit kerja.
- **Log Aktivitas (`/activity-logs`)**: Pencatatan lengkap setiap aktivitas pengunggahan, revisi, verifikasi, dan pengelolaan proyek beserta modal detail.

---

## Peran Pengguna (Roles)

| Peran | Hak Akses Utama |
| :--- | :--- |
| **Consultant Admin** | Akses penuh lintas organisasi: kelola master data, buat proyek ISO, hubungkan Google Drive, review dokumen, pantau kesiapan seluruh unit, dan kirim pengingat. |
| **Organization Admin** | Kelola proyek ISO di organisasinya, hubungkan Google Drive proyek, review dokumen seluruh unit dalam organisasinya, pantau kesiapan unit, dan kirim pengingat. |
| **Department PIC** | Akses terbatas pada unit kerjanya sendiri: unggah dokumen, perbaiki dokumen yang diminta revisi, dan pantau daftar tugas unit. |

---

## Tech Stack

- **Backend**: PHP 8.3+ / 8.4, Laravel 13 (`^13.17`), Livewire 4 (`4.4`)
- **Frontend**: Blade, Tailwind CSS v4, Vite 8, Plus Jakarta Sans
- **Database**: SQLite (default lokal) / MySQL / PostgreSQL
- **Integrasi**: Google Drive REST API v3 & OAuth 2.0 (native Laravel HTTP Client), SMTP Email
- **Pengujian**: PHPUnit 12 (`66` automated tests)

---

## Instalasi Lokal

### Prasyarat
- PHP >= 8.3 (disarankan 8.4) dengan ekstensi standar Laravel (`pdo`, `mbstring`, `openssl`, `fileinfo`, `curl`)
- Composer
- Node.js >= 20 & npm

### Langkah Setup

1. **Clone repositori**
   ```bash
   git clone https://github.com/Aldianfa/BestQ---Document-Management-Systems.git
   cd BestQ---Document-Management-Systems
   ```

2. **Install dependensi backend dan frontend**
   ```bash
   composer install
   npm install
   ```

3. **Konfigurasi file environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Jalankan migrasi dan seeder contoh**
   ```bash
   php artisan migrate --seed
   ```
   *(Jika memakai SQLite, pastikan file `database/database.sqlite` sudah tersedia atau sesuaikan pengaturan MySQL di `.env`.)*

5. **Build asset frontend dan jalankan server lokal**
   ```bash
   npm run build
   php artisan serve
   ```
   Akses aplikasi di `http://localhost:8000`.

---

## Akun Demo (Hasil Seeder)

Seluruh akun bawaan `DatabaseSeeder` menggunakan password default: `password`

| Peran | Email | Unit / Cakupan |
| :--- | :--- | :--- |
| Consultant Admin | `consultant@bestq.id` | Seluruh organisasi |
| Organization Admin | `admin.org@kampus.ac.id` | Universitas Teknologi Nusantara (`UNS-TEK`) |
| Department PIC | `pic.akademik@kampus.ac.id` | Biro Administrasi Akademik (`BAAK`) |
| Department PIC | `pic.keuangan@kampus.ac.id` | Biro Administrasi Umum & Keuangan (`BAUK`) |
| Department PIC | `pic.lpmi@kampus.ac.id` | Lembaga Penjaminan Mutu Internal (`LPMI`) |

---

## Konfigurasi Integrasi

### Google Drive OAuth 2.0
Tambahkan kredensial OAuth 2.0 Web Application dari Google Cloud Console ke `.env`:

```env
GOOGLE_DRIVE_CLIENT_ID=your-client-id.apps.googleusercontent.com
GOOGLE_DRIVE_CLIENT_SECRET=your-client-secret
GOOGLE_DRIVE_REDIRECT_URI="${APP_URL}/google-drive/callback"
```

Pastikan **Google Drive API** aktif dan URI redirect `${APP_URL}/google-drive/callback` terdaftar di **Authorized redirect URIs**.

### Email SMTP (Notifikasi)
Sesuaikan konfigurasi email pada `.env`:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.domain-anda.com
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=noreply@domain-anda.com
MAIL_PASSWORD="app-password-atau-smtp-password"
MAIL_FROM_ADDRESS="noreply@domain-anda.com"
MAIL_FROM_NAME="BestQ DMS"
```

---

## Menjalankan Pengujian

```bash
php artisan test
```

---

## Struktur Ringkas Proyek

```text
app/
├── Contract/          # Kontrak Repository & Service (GoogleDriveServiceContract, dll.)
├── Enums/             # UserRole, ProjectStatus, FolderType, DocumentReviewStatus
├── Http/Controllers/  # Controller proyek, review, Google Drive, notifikasi, master data
├── Models/            # Model Eloquent (IsoProject, IsoProjectFolderDocument, dll.)
├── Notifications/     # Notifikasi in-app & email (submit, review, reminder)
├── Policies/          # Otorisasi berbasis peran & unit kerja
├── Repositories/      # Implementasi akses data
└── Services/          # Business logic (GoogleDriveService, DashboardAnalyticsService, dll.)
docs/                  # PRD, desain, spesifikasi teknis, dan rencana integrasi Google Drive
resources/views/       # Template Blade UI
tests/                 # Feature & Unit tests
```

---

## Lisensi

Proyek ini menggunakan lisensi [MIT](https://opensource.org/licenses/MIT).
