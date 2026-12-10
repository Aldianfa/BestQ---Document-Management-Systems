<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms of Service - BestQ ISO DMS</title>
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
                <a href="{{ route('legal.privacy') }}" class="text-slate-600 hover:text-blue-600 transition">Privacy Policy</a>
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
                        Ketentuan Layanan
                    </span>
                    <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Ketentuan Layanan (Terms of Service)</h1>
                    <p class="text-xs text-slate-500 mt-1">
                        BestQ ISO Document Management System (<span class="font-mono">bestq.my.id</span>) • Pembaruan terakhir: {{ date('d F Y') }}
                    </p>
                </div>

                <section class="space-y-2">
                    <h2 class="text-base font-bold text-slate-900">1. Ruang Lingkup Layanan</h2>
                    <p>
                        BestQ ISO DMS adalah aplikasi manajemen dokumen untuk mendukung implementasi, pendampingan, review, dan audit kesiapan sistem manajemen ISO pada organisasi mitra. Dengan mengakses dan menggunakan layanan ini, Anda menyetujui ketentuan layanan yang berlaku.
                    </p>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-bold text-slate-900">2. Akun &amp; Tanggung Jawab Pengguna</h2>
                    <ul class="list-disc list-inside space-y-1.5 pl-2">
                        <li>Akun pengguna dikelola oleh administrator sistem dan hanya boleh digunakan oleh personel yang berwenang di masing-masing organisasi atau unit kerja.</li>
                        <li>Pengguna bertanggung jawab menjaga kerahasiaan kata sandi serta keabsahan dan keakuratan dokumen ISO yang diunggah ke dalam proyek.</li>
                        <li>Dilarang menggunakan layanan untuk mengunggah materi ilegal, melanggar hak cipta, atau mengganggu ketersediaan sistem.</li>
                    </ul>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-bold text-slate-900">3. Integrasi Google Drive</h2>
                    <p>
                        Kepemilikan seluruh berkas dokumen yang diunggah melalui BestQ DMS tetap berada sepenuhnya pada akun Google Drive organisasi/proyek yang dihubungkan. BestQ DMS tidak bertanggung jawab atas perubahan atau penghapusan file yang dilakukan secara langsung di luar aplikasi pada Google Drive tersebut.
                    </p>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-bold text-slate-900">4. Ketersediaan &amp; Perubahan Ketentuan</h2>
                    <p>
                        Pengelola berupaya menjaga keandalan sistem secara berkelanjutan namun tidak menjamin layanan bebas gangguan di luar kendali wajar (seperti gangguan pihak ketiga atau jaringan). Ketentuan ini dapat diperbarui sewaktu-waktu sesuai kebutuhan operasional dan kepatuhan regulasi.
                    </p>
                </section>
            </article>
        </main>

        <footer class="max-w-4xl w-full mx-auto text-xs text-slate-400 text-center py-2 flex flex-col sm:flex-row items-center justify-between gap-2">
            <span>&copy; {{ date('Y') }} BestQ Document Management System.</span>
            <div class="flex items-center gap-4">
                <a href="{{ route('legal.privacy') }}" class="hover:text-slate-600 transition">Privacy Policy</a>
                <a href="{{ route('legal.terms') }}" class="text-slate-600 font-semibold">Terms of Service</a>
            </div>
        </footer>
    </div>
</body>
</html>
