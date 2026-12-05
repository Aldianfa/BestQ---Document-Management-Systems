@extends('layouts.app', [
    'title' => 'Rekap Kesiapan Unit',
    'breadcrumbs' => ['Rekap Kesiapan Unit' => null]
])

@section('content')
<div class="space-y-5">
    {{-- Compact Header + Project Picker + CSV Export --}}
    <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
        <div class="px-5 py-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight">Rekap Kesiapan Unit Kerja</h1>
                @if($selectedProject)
                    <div class="text-xs text-slate-500 mt-1 flex items-center gap-2 flex-wrap">
                        <span class="font-medium text-slate-700">{{ $selectedProject->organization?->name }}</span>
                        <span class="text-slate-300">•</span>
                        <span>{{ $selectedProject->isoStandard?->name }}</span>
                    </div>
                @endif
            </div>

            <div class="flex items-center gap-2 flex-wrap shrink-0">
                @if($projects->isNotEmpty())
                    <form method="GET" action="{{ route('readiness.index') }}">
                        <select name="project_id"
                                onchange="this.form.submit()"
                                class="bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 focus:outline-none focus:border-blue-500 transition cursor-pointer max-w-xs sm:max-w-sm">
                            @foreach($projects as $proj)
                                <option value="{{ $proj->id }}" {{ $selectedProject?->id === $proj->id ? 'selected' : '' }}>
                                    {{ $proj->project_name }} ({{ $proj->organization?->code }})
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif

                @if($selectedProject)
                    <a href="{{ route('readiness.export', ['project_id' => $selectedProject->id]) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-2xs transition whitespace-nowrap">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>Ekspor CSV (Excel)</span>
                    </a>
                @endif
            </div>
        </div>

        @if($selectedProject)
            {{-- 1-Row Executive Summary Strip --}}
            <div class="px-5 py-2.5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between gap-3 flex-wrap text-xs">
                <div class="flex items-center gap-3 flex-wrap text-slate-600">
                    <span>Unit Aktif: <strong class="text-slate-900">{{ $summary['total_departments'] }}</strong></span>
                    <span class="text-slate-300">•</span>
                    <span>Rata-rata Kelengkapan: <strong class="text-blue-700">{{ $summary['average_completion_percent'] }}%</strong></span>
                    <span class="text-slate-300">•</span>
                    <span>Siap Audit: <strong class="text-emerald-700">{{ $summary['ready_departments'] }} Unit</strong></span>
                    <span class="text-slate-300">•</span>
                    <span>Belum Mulai: <strong class="{{ $summary['not_started_departments'] > 0 ? 'text-rose-700' : 'text-slate-700' }}">{{ $summary['not_started_departments'] }} Unit</strong></span>
                </div>

                <div class="flex items-center gap-2 text-[11px] font-semibold">
                    <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-800 border border-blue-200/80">{{ $summary['total_pending_docs'] }} Menunggu</span>
                    <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200/80">{{ $summary['total_revision_docs'] }} Revisi</span>
                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200/80">{{ $summary['total_approved_docs'] }} Disetujui</span>
                </div>
            </div>
        @endif
    </div>

    @if(! $selectedProject)
        <div class="bg-white border border-slate-200/90 rounded-2xl p-10 text-center text-sm text-slate-500">
            Belum ada proyek ISO yang tersedia untuk ditampilkan.
        </div>
    @else
        {{-- Readiness Table Card --}}
        <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
            {{-- Filter & Search Bar --}}
            <div class="px-5 py-3 border-b border-slate-100 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div class="flex items-center gap-1.5 flex-wrap">
                    <button type="button" onclick="filterReadinessRows('all')" data-readiness-filter="all"
                            class="readiness-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-blue-600 text-white shadow-2xs">
                        Semua ({{ $departmentRows->count() }})
                    </button>
                    <button type="button" onclick="filterReadinessRows('not_started')" data-readiness-filter="not_started"
                            class="readiness-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-white hover:bg-slate-100 text-slate-600 border border-slate-200/80">
                        Belum Mulai ({{ $departmentRows->where('readiness_status', 'not_started')->count() }})
                    </button>
                    <button type="button" onclick="filterReadinessRows('needs_revision')" data-readiness-filter="needs_revision"
                            class="readiness-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-white hover:bg-slate-100 text-slate-600 border border-slate-200/80">
                        Ada Revisi ({{ $departmentRows->where('readiness_status', 'needs_revision')->count() }})
                    </button>
                    <button type="button" onclick="filterReadinessRows('in_progress')" data-readiness-filter="in_progress"
                            class="readiness-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-white hover:bg-slate-100 text-slate-600 border border-slate-200/80">
                        Dalam Proses ({{ $departmentRows->where('readiness_status', 'in_progress')->count() }})
                    </button>
                    <button type="button" onclick="filterReadinessRows('ready')" data-readiness-filter="ready"
                            class="readiness-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-white hover:bg-slate-100 text-slate-600 border border-slate-200/80">
                        Siap Audit ({{ $departmentRows->where('readiness_status', 'ready')->count() }})
                    </button>
                </div>

                <div class="relative w-full md:w-60 shrink-0">
                    <input type="text"
                           id="readiness-search-input"
                           oninput="applyReadinessFilters()"
                           placeholder="Cari unit atau kode..."
                           class="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-blue-500 transition">
                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/75 border-b border-slate-200/80 text-slate-500 uppercase tracking-wider font-semibold">
                            <th class="py-3 px-5">Unit Kerja</th>
                            <th class="py-3 px-5 w-56">Kelengkapan Folder Wajib</th>
                            <th class="py-3 px-5 text-center w-48">Status Dokumen</th>
                            <th class="py-3 px-5 text-center w-32">Kesiapan</th>
                            <th class="py-3 px-5 text-center w-48">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($departmentRows as $row)
                            @php
                                $dept = $row['department'];
                                $pct = $row['completion_percent'];
                                $barColor = $pct === 100 ? 'bg-emerald-500' : ($pct >= 50 ? 'bg-blue-600' : ($pct > 0 ? 'bg-amber-500' : 'bg-slate-300'));
                            @endphp
                            <tr class="readiness-row hover:bg-slate-50/70 transition-colors"
                                data-status="{{ $row['readiness_status'] }}"
                                data-search="{{ strtolower($dept->name . ' ' . $dept->code) }}">
                                <td class="py-3.5 px-5">
                                    <div class="font-bold text-slate-900 text-xs">{{ $dept->name }}</div>
                                    <div class="mt-0.5 flex items-center gap-1.5 text-[11px] text-slate-400">
                                        <span class="font-mono text-slate-500 font-semibold">{{ $dept->code }}</span>
                                        <span>•</span>
                                        <span>{{ $row['filled_folders'] }}/{{ $row['total_folders'] }} total folder terisi</span>
                                    </div>
                                </td>

                                <td class="py-3.5 px-5">
                                    <div class="flex items-center justify-between text-[11px] mb-1">
                                        <span class="font-semibold text-slate-700">
                                            {{ $row['required_total'] > 0 ? "{$row['required_filled']}/{$row['required_total']} Wajib" : "{$row['filled_folders']}/{$row['total_folders']} Folder" }}
                                        </span>
                                        <span class="font-bold text-slate-900">{{ $pct }}%</span>
                                    </div>
                                    <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $pct }}%"></div>
                                    </div>
                                </td>

                                <td class="py-3.5 px-5 text-center">
                                    @if($row['total_docs'] === 0)
                                        <span class="text-slate-400">Belum ada berkas</span>
                                    @else
                                        <div class="inline-flex items-center gap-1.5 flex-wrap justify-center">
                                            @if($row['pending_docs'] > 0)
                                                <span class="px-1.5 py-0.5 rounded-md bg-blue-50 text-blue-800 border border-blue-200/80 font-semibold text-[11px]">
                                                    {{ $row['pending_docs'] }} Menunggu
                                                </span>
                                            @endif
                                            @if($row['revision_docs'] > 0)
                                                <span class="px-1.5 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200/80 font-semibold text-[11px]">
                                                    {{ $row['revision_docs'] }} Revisi
                                                </span>
                                            @endif
                                            @if($row['approved_docs'] > 0)
                                                <span class="px-1.5 py-0.5 rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200/80 font-semibold text-[11px]">
                                                    {{ $row['approved_docs'] }} Disetujui
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </td>

                                <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                    @if($row['readiness_status'] === 'ready')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-2xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/80">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <span>Siap Audit</span>
                                        </span>
                                    @elseif($row['readiness_status'] === 'needs_revision')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-2xs font-semibold bg-amber-50 text-amber-800 border border-amber-200/80">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            <span>Ada Revisi</span>
                                        </span>
                                    @elseif($row['readiness_status'] === 'in_progress')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-2xs font-semibold bg-blue-50 text-blue-800 border border-blue-200/80">
                                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                            <span>Dalam Proses</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-2xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                            <span>Belum Mulai</span>
                                        </span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if($row['readiness_status'] !== 'ready')
                                            <button type="button"
                                                    onclick="openRemindDeptModal('{{ route('readiness.remind', [$selectedProject->id, $dept->id]) }}', '{{ addslashes($dept->name) }}', '{{ addslashes($dept->code) }}')"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200/80 font-semibold transition cursor-pointer shadow-2xs"
                                                    title="Kirim pengingat via Email & Notifikasi ke PIC unit ini">
                                                <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                                </svg>
                                                <span>Ingatkan</span>
                                            </button>
                                        @endif

                                        <a href="{{ route('projects.show', $selectedProject->id) }}#dept-{{ $dept->id }}"
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-white hover:bg-blue-50 text-blue-700 border border-slate-200 hover:border-blue-300 font-semibold transition shadow-2xs">
                                            <span>Periksa</span>
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-slate-400">
                                    Belum ada unit kerja aktif terdaftar pada organisasi proyek ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div id="readiness-filter-empty" class="hidden py-8 text-center text-xs text-slate-400">
                    Tidak ada unit kerja yang sesuai dengan filter.
                </div>
            </div>
        </div>
    @endif
</div>

{{-- MODAL: Kirim Pengingat ke PIC Unit --}}
<div id="modal-remind-dept" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-base font-bold text-slate-900">Kirim Pengingat ke PIC Unit</h3>
                <p id="remind_dept_label" class="text-xs text-slate-500 mt-0.5">-</p>
            </div>
            <button type="button"
                    onclick="document.getElementById('modal-remind-dept').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                ✕
            </button>
        </div>

        <form id="form-remind-dept" method="POST" action="" class="space-y-4">
            @csrf
            <p class="text-xs text-slate-600 leading-relaxed">
                Sistem akan mengirim <strong>Email</strong> dan <strong>Notifikasi Aplikasi</strong> ke seluruh PIC unit ini berisi daftar folder wajib yang masih kosong serta dokumen yang memerlukan revisi.
            </p>

            <div>
                <label for="remind_custom_note" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Pesan Tambahan (Opsional)
                </label>
                <textarea id="remind_custom_note"
                          name="custom_note"
                          rows="3"
                          placeholder="Contoh: Mohon dilengkapi sebelum rapat tinjauan manajemen hari Jumat."
                          class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button"
                        onclick="document.getElementById('modal-remind-dept').classList.add('hidden')"
                        class="bg-white hover:bg-slate-50 text-slate-700 font-semibold px-4 py-2 rounded-xl border border-slate-300 text-xs cursor-pointer transition">
                    Batal
                </button>
                <button type="submit"
                        class="bg-amber-600 hover:bg-amber-700 text-white font-semibold px-4 py-2 rounded-xl text-xs shadow-2xs cursor-pointer transition">
                    Kirim Pengingat
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    let currentReadinessFilter = 'all';

    function openRemindDeptModal(actionUrl, deptName, deptCode) {
        document.getElementById('form-remind-dept').action = actionUrl;
        document.getElementById('remind_dept_label').textContent = `${deptName} (${deptCode})`;
        document.getElementById('remind_custom_note').value = '';
        document.getElementById('modal-remind-dept').classList.remove('hidden');
    }

    function filterReadinessRows(status) {
        currentReadinessFilter = status;

        document.querySelectorAll('.readiness-filter-btn').forEach(btn => {
            if (btn.getAttribute('data-readiness-filter') === status) {
                btn.className = 'readiness-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-blue-600 text-white shadow-2xs';
            } else {
                btn.className = 'readiness-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-white hover:bg-slate-100 text-slate-600 border border-slate-200/80';
            }
        });

        applyReadinessFilters();
    }

    function applyReadinessFilters() {
        const query = (document.getElementById('readiness-search-input')?.value || '').toLowerCase().trim();
        let visible = 0;

        document.querySelectorAll('.readiness-row').forEach(row => {
            const rowStatus = row.getAttribute('data-status');
            const rowText = row.getAttribute('data-search') || '';
            const matchStatus = currentReadinessFilter === 'all' || rowStatus === currentReadinessFilter;
            const matchSearch = query === '' || rowText.includes(query);

            if (matchStatus && matchSearch) {
                row.classList.remove('hidden');
                visible++;
            } else {
                row.classList.add('hidden');
            }
        });

        const emptyNotice = document.getElementById('readiness-filter-empty');
        if (emptyNotice) {
            if (visible === 0 && document.querySelectorAll('.readiness-row').length > 0) {
                emptyNotice.classList.remove('hidden');
            } else {
                emptyNotice.classList.add('hidden');
            }
        }
    }
</script>
@endsection
