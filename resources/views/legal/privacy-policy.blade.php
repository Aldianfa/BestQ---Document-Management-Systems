<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy - BestQ ISO DMS</title>
    <link rel="icon" type="image/png" href="{{ asset('images/bestq-logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f0f3f8] text-slate-800 font-sans antialiased min-h-full text-sm selection:bg-blue-100 selection:text-blue-900">
    <div class="min-h-screen flex flex-col justify-between p-4 sm:p-6">
        <header class="max-w-4xl w-full mx-auto bg-white rounded-2xl py-3.5 px-6 shadow-sm border border-slate-200/70 flex items-center justify-between gap-4">
            <a href="{{ route('login') }}" class="flex items-center gap-3.5">
                <img src="{{ asset('images/bestq-logo.png') }}" alt="Best-Q Institute" class="h-9 w-auto object-contain shrink-0">
                <div class="h-6 w-px bg-slate-200 hidden sm:block"></div>
                <div class="hidden sm:flex flex-col">
                    <span class="text-xs font-bold text-blue-700 tracking-wide uppercase leading-none">ISO DMS</span>
                    <span class="text-[11px] font-medium text-slate-400 leading-tight mt-0.5">Document &amp; Google Drive Management</span>
                </div>
            </a>

            <div class="flex items-center gap-3 text-xs font-semibold">
                <a href="{{ route('legal.terms') }}" class="text-slate-600 hover:text-blue-600 transition">Terms of Service</a>
                <a href="{{ Auth::check() ? route('dashboard') : route('login') }}"
                   class="px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white transition shadow-2xs">
                    {{ Auth::check() ? 'Kembali ke Aplikasi' : 'Masuk ke Sistem' }}
                </a>
            </div>
        </header>

        <main class="flex-1 max-w-4xl w-full mx-auto py-8">
            <article class="bg-white border border-slate-200/80 rounded-3xl shadow-xs p-6 sm:p-10 space-y-6 leading-relaxed text-slate-700">
                <div class="border-b border-slate-100 pb-5">
                    <span class="inline-block px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200/70 mb-2">
                        Legal &amp; Google API Compliance
                    </span>
                    <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Kebijakan Privasi (Privacy Policy)</h1>
                    <p class="text-xs text-slate-500 mt-1">
                        Berlaku untuk BestQ ISO Document Management System (<span class="font-mono">bestq.my.id</span>) • Pembaruan terakhir: {{ date('d F Y') }}
                    </p>
                </div>

                <section class="space-y-2">
                    <h2 class="text-base font-bold text-slate-900">1. Informasi yang Kami Kumpulkan</h2>
                    <p>
                        BestQ ISO DMS mengumpulkan informasi akun pengguna yang didaftarkan oleh administrator organisasi/konsultan (nama lengkap, alamat email institusi, peran akses, serta unit kerja/departemen) dan metadata dokumen ISO (nama dokumen, tautan berkas, catatan review, dan riwayat aktivitas).
                    </p>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-bold text-slate-900">2. Penggunaan Akses Google Drive &amp; Google OAuth 2.0</h2>
                    <p>
                        Saat Admin Organisasi atau Konsultan menghubungkan akun Google Drive untuk suatu proyek ISO, BestQ DMS hanya meminta izin (scope) non-sensitif berikut:
                    </p>
                    <ul class="list-disc list-inside space-y-1.5 pl-2 text-slate-700">
                        <li>
                            <span class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded">https://www.googleapis.com/auth/userinfo.email</span> — digunakan hanya untuk menampilkan identitas email Google yang terhubung pada proyek tersebut.
                        </li>
                        <li>
                            <span class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded">https://www.googleapis.com/auth/drive.file</span> — digunakan hanya untuk membuat struktur folder proyek BestQ DMS dan mengunggah atau menampilkan pratinjau dokumen ISO yang diunggah melalui aplikasi ini. BestQ DMS <strong>tidak</strong> membaca, mengubah, atau menghapus file pribadi lain di Google Drive Anda yang tidak dibuat oleh aplikasi ini.
                        </li>
                    </ul>
                    <p class="pt-1">
                        Penggunaan dan transfer informasi yang diterima dari Google API oleh BestQ DMS mematuhi <strong>Google API Services User Data Policy</strong>, termasuk persyaratan <em>Limited Use</em>.
                    </p>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-bold text-slate-900">3. Penyimpanan &amp; Keamanan Data</h2>
                    <p>
                        Berkas fisik dokumen ISO tetap tersimpan secara mandiri di Google Drive milik organisasi/proyek masing-masing. Token otorisasi Google OAuth disimpan secara terenkripsi di basis data aplikasi dan hanya digunakan saat pengguna proyek yang berwenang melakukan pengunggahan atau pembaruan berkas proyek terkait. Kami tidak menjual, menyewakan, atau membagikan data pengguna maupun data Google Drive kepada pihak ketiga untuk keperluan iklan atau komersial.
                    </p>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-bold text-slate-900">4. Notifikasi Email</h2>
                    <p>
                        Alamat email pengguna digunakan untuk autentikasi akun dan pengiriman notifikasi transaksional terkait alur kerja dokumen ISO (pengajuan dokumen, permintaan revisi, persetujuan, dan pengingat kesiapan unit).
                    </p>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-bold text-slate-900">5. Pencabutan Akses &amp; Penghapusan Data</h2>
                    <p>
                        Anda dapat memutus koneksi Google Drive proyek kapan saja melalui tombol <strong>Putuskan</strong> pada halaman detail proyek di BestQ DMS (yang otomatis menghapus token akses dari basis data tanpa menghapus file Anda di Google Drive), atau langsung mencabut izin aplikasi melalui pengaturan keamanan akun Google Anda di <a href="https://myaccount.google.com/permissions" target="_blank" rel="noopener noreferrer" class="text-blue-600 hover:underline">myaccount.google.com/permissions</a>.
                    </p>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-bold text-slate-900">6. Kontak</h2>
                    <p>
                        Jika Anda memiliki pertanyaan terkait kebijakan privasi ini atau permintaan penghapusan data, silakan hubungi pengelola BestQ Institute melalui administrator sistem Anda atau email dukungan resmi yang terdaftar di halaman verifikasi aplikasi.
                    </p>
                </section>
            </article>
        </main>

        <footer class="max-w-4xl w-full mx-auto text-xs text-slate-400 text-center py-2 flex flex-col sm:flex-row items-center justify-between gap-2">
            <span>&copy; {{ date('Y') }} BestQ Document Management System.</span>
            <div class="flex items-center gap-4">
                <a href="{{ route('legal.privacy') }}" class="text-slate-600 font-semibold">Privacy Policy</a>
                <a href="{{ route('legal.terms') }}" class="hover:text-slate-600 transition">Terms of Service</a>
            </div>
        </footer>
    </div>
</body>
</html>
