# Panduan Sistem Penilaian dan Kesiapan ISO di BestQ DMS

Dokumen ini menjelaskan cara kerja penilaian ISO di BestQ DMS berdasarkan implementasi aktual pada sistem, mencakup dua sudut pandang utama: **Penilaian Kepatuhan Klausul ISO** (berbasis dokumen bukti terhadap standar ISO) dan **Rekap Kesiapan Unit Kerja** (berbasis kelengkapan folder dan dokumen per unit).

---

## 1. Gambaran Besar: Dua Jenis Penilaian

Di BestQ DMS, kesiapan audit dipantau melalui dua metrik yang saling melengkapi:

| Aspek | Rekap Kesiapan Unit Kerja | Matriks Kepatuhan Klausul ISO |
| :--- | :--- | :--- |
| **Lokasi di Aplikasi** | Menu **Rekap Kesiapan Unit** (`/readiness`) | Halaman **Detail Proyek** -> Tab **Matriks Klausul** |
| **Fokus Penilaian** | Kelengkapan folder & status review per **Unit Kerja** | Pemenuhan persyaratan **Klausul Standar ISO** |
| **Sumber Perhitungan** | Folder & dokumen milik masing-masing unit kerja | Dokumen terverifikasi yang ditautkan ke klausul (`iso_document_clauses`) |
| **Metrik Utama** | **Kelengkapan Wajib (%)** & Status Unit (`Siap Audit`, dll.) | **Kepatuhan Klausul Wajib (%)** & Status Klausul (`Terpenuhi`, dll.) |

---

## 2. Matriks Kepatuhan Klausul ISO (Penilaian Standar ISO)

Implementasi: `app/Services/ClauseComplianceService.php` dan `app/Http/Controllers/ProjectClauseAssessmentController.php`.

### A. Prinsip Dasar (Document-Centric)
1. **Sumber kebenaran berasal dari dokumen, bukan folder.**
   Status sebuah klausul dihitung dari dokumen-dokumen yang ditautkan langsung ke klausul tersebut, bukan dari nama atau status folder.
2. **Warisan otomatis dari folder (Auto-Inherit).**
   Setiap template folder standar dapat memiliki daftar klausul default. Saat PIC mengunggah dokumen ke suatu folder, dokumen tersebut otomatis mewarisi tag klausul default milik folder tersebut agar PIC tidak perlu menebak dari nol.
3. **Satu dokumen bisa memiliki banyak klausul, dan satu klausul bisa dipenuhi oleh beberapa dokumen.**
   Jika satu dokumen mencakup beberapa klausul (misalnya 4.1 dan 5.2), dokumen tersebut dapat ditautkan ke keduanya. Sebaliknya, jika satu klausul membutuhkan 2 dokumen bukti dari unit berbeda, sistem menghitung akumulasi dokumen terverifikasi dari seluruh unit di proyek tersebut.
4. **Penyesuaian tag klausul saat review.**
   Consultant Admin atau Admin Organisasi dapat menambah atau menghapus tag klausul pada dokumen saat melakukan review (baik melalui modal review di halaman **Tugas Saya** maupun di **Detail Proyek**).

### B. Target Minimal Dokumen (`min_documents`)
Setiap klausul pada Master Standar ISO memiliki atribut **`min_documents`** (minimal `1`). Atribut ini menentukan berapa banyak dokumen berstatus **Disetujui** (`Approved`) yang dibutuhkan agar klausul tersebut otomatis dinyatakan **Terpenuhi**.

### C. Aturan Status Otomatis Klausul
Untuk setiap klausul, sistem menghitung jumlah dokumen tertaut berdasarkan status review-nya:
- `approvedCount`: jumlah dokumen berstatus **Disetujui**
- `pendingCount`: jumlah dokumen berstatus **Menunggu Review**
- `revisionCount`: jumlah dokumen berstatus **Perlu Revisi**

Status otomatis ditentukan secara berurutan dari kondisi teratas:

1. **Terpenuhi (`fulfilled`)**
   Jika `approvedCount >= min_documents`.
2. **Sebagian Terpenuhi (`partial`)**
   Jika `approvedCount > 0`, namun masih kurang dari `min_documents`.
3. **Dalam Review (`in_review`)**
   Jika belum ada dokumen Disetujui (`approvedCount = 0`), tetapi ada minimal 1 dokumen **Menunggu Review** (`pendingCount > 0`).
4. **Perlu Revisi (`needs_revision`)**
   Jika belum ada dokumen Disetujui maupun Menunggu Review, tetapi ada minimal 1 dokumen **Perlu Revisi** (`revisionCount > 0`).
5. **Belum Ada Bukti (`gap`)**
   Jika belum ada dokumen sama sekali yang tertaut ke klausul tersebut.

### D. Verifikasi Akhir / Override Manual oleh Konsultan
Adakalanya target `min_documents` misalnya `2`, tetapi pada praktiknya organisasi menggabungkan seluruh bukti ke dalam 1 file PDF lengkap. Untuk kasus seperti ini, **Consultant Admin** atau **Admin Organisasi** dapat melakukan **Verifikasi Akhir Status Klausul** langsung dari baris klausul pada tab **Matriks Klausul**:

- **Otomatis (`auto`)**: Menghapus penilaian manual dan mengembalikan status ke perhitungan otomatis dokumen.
- **Terpenuhi - Manual (`fulfilled`)**: Menetapkan klausul sebagai terpenuhi meskipun jumlah file lebih sedikit dari `min_documents`, disertai catatan audit.
- **Sebagian Terpenuhi - Manual (`partial`)**: Menetapkan klausul sebagai sebagian terpenuhi dengan catatan audit.

Setiap perubahan manual mencatat nama penilai, waktu penilaian, catatan audit, dan terekam di **Activity Log**.

### E. Rumus Skor Kepatuhan Klausul Wajib (%)
Persentase yang tampil pada tab **Matriks Klausul (X%)** dan kartu ringkasan **Kepatuhan Klausul Wajib** hanya menghitung klausul yang ditandai **Wajib** (`is_mandatory = true`):

```text
Kepatuhan Klausul Wajib (%) = round( (Jumlah Klausul Wajib Berstatus "Terpenuhi" / Total Klausul Wajib) * 100 )
```

- Klausul non-wajib tetap tampil di tabel matriks dan dapat dipantau statusnya, tetapi tidak menurunkan skor persentase klausul wajib.
- Jika standar ISO belum memiliki klausul wajib sama sekali, skor bernilai `0%`.

---

## 3. Rekap Kesiapan Unit Kerja (Penilaian per Unit / Departemen)

Implementasi: `app/Services/DashboardAnalyticsService.php` (`getReadinessData()`) dan `resources/views/dashboard/readiness.blade.php`.

Halaman ini digunakan untuk melihat unit kerja mana yang paling siap atau paling tertinggal dalam melengkapi dokumen di proyek ISO yang dipilih.

### A. Rumus Persentase Kelengkapan Unit (`completion_percent`)
- Jika proyek memiliki **Folder Wajib** (`is_required = true` pada template folder standar):
  ```text
  Kelengkapan (%) = round( (Jumlah Folder Wajib yang Sudah Terisi >= 1 Dokumen / Total Folder Wajib) * 100 )
  ```
- Jika proyek tidak memiliki Folder Wajib (`requiredTotal = 0`):
  ```text
  Kelengkapan (%) = round( (Jumlah Folder yang Sudah Terisi >= 1 Dokumen / Total Folder Unit) * 100 )
  ```

Catatan: Persentase ini mengukur **keterisian folder** (apakah unit sudah mulai mengunggah dokumen di folder-folder wajibnya). Valid atau tidaknya isi dokumen tercermin pada **Status Kesiapan Unit** di bawah ini.

### B. Aturan Status Kesiapan Unit (`readiness_status`)
Status setiap unit kerja ditentukan berurutan sebagai berikut:

1. **Belum Mulai (`not_started`)**
   Total dokumen yang diunggah unit tersebut = `0`.
2. **Ada Revisi (`needs_revision`)**
   Unit memiliki minimal 1 dokumen berstatus **Perlu Revisi**.
3. **Siap Audit (`ready`)**
   - Jika proyek memiliki folder wajib: **semua** folder wajib unit tersebut sudah memiliki minimal 1 dokumen **Disetujui**, **dan** tidak ada dokumen berstatus **Menunggu Review** maupun **Perlu Revisi**.
   - Jika proyek tidak memiliki folder wajib: seluruh folder unit sudah terisi, tidak ada dokumen Menunggu Review/Perlu Revisi, dan terdapat minimal 1 dokumen Disetujui.
4. **Dalam Proses (`in_progress`)**
   Kondisi selain di atas (misalnya dokumen sudah diunggah sebagian atau masih dalam antrean review).

### C. Urutan Prioritas di Tabel
Tabel **Rekap Kesiapan Unit** otomatis mengurutkan unit yang paling tertinggal di baris paling atas (persentase kelengkapan terendah terlebih dahulu, lalu jumlah revisi terbanyak, lalu alfabetis nama unit), serta menyediakan fitur **Ekspor CSV (Excel)** dan filter status.

---

## 4. Alur Kerja Praktis dari Awal hingga Siap Audit

1. **Konfigurasi Master Standar ISO (Consultant Admin)**
   Pastikan daftar klausul ISO (kode, judul, `is_mandatory`, `min_documents`) dan template folder (beserta default klausulnya) sudah lengkap pada **Master Standar ISO**.
2. **Pembuatan Proyek ISO**
   Saat proyek dibuat, folder wajib otomatis dibuat untuk setiap unit kerja aktif di organisasi.
3. **Pengunggahan Dokumen oleh PIC Unit Kerja**
   PIC mengunggah link Google Drive dokumen bukti ke folder unitnya melalui halaman **Tugas Saya** atau **Detail Proyek**. Dokumen otomatis mendapat tag klausul warisan dari folder.
4. **Review Dokumen oleh Consultant / Admin Organisasi**
   Buka menu **Tugas Saya** -> klik **Periksa & Review** untuk membuka modal pratinjau Google Drive side-by-side:
   - Periksa isi dokumen pada panel kiri.
   - Pastikan tag **Klausul ISO Terkait** sudah sesuai di panel kanan.
   - Pilih keputusan **Setujui Dokumen** atau **Minta Revisi** beserta catatan.
5. **Evaluasi Matriks Klausul & Rekap Kesiapan Unit**
   - Pantau tab **Matriks Klausul** di halaman proyek untuk melihat klausul yang masih `Belum Ada Bukti` atau `Sebagian Terpenuhi`.
   - Jika seluruh bukti suatu klausul sudah lengkap dalam format gabungan (misalnya 1 dokumen merangkum semua syarat), gunakan **Verifikasi Akhir Status Klausul** untuk menetapkannya sebagai **Terpenuhi (Manual)**.
   - Pantau menu **Rekap Kesiapan Unit** untuk memastikan seluruh unit kerja berstatus **Siap Audit** sebelum pelaksanaan audit eksternal.
