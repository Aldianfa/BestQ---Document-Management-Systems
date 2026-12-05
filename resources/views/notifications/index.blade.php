@extends('layouts.app', [
    'title' => 'Notifikasi',
    'breadcrumbs' => ['Notifikasi' => null]
])

@section('content')
<div class="space-y-5">
    <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight">Notifikasi</h1>
                @if($unreadCount > 0)
                    <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-blue-50 text-blue-800 border border-blue-200/80">
                        {{ $unreadCount }} Belum Dibaca
                    </span>
                @endif
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                Pemberitahuan pembaruan review, unggahan dokumen, dan pengingat kelengkapan unit kerja.
            </p>
        </div>

        @if($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit"
                        class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 text-xs font-semibold shadow-2xs transition cursor-pointer">
                    Tandai Semua Sudah Dibaca
                </button>
            </form>
        @endif
    </div>

    <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
        @if($notifications->isEmpty())
            <div class="px-6 py-12 text-center text-xs text-slate-400">
                Belum ada notifikasi yang masuk.
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($notifications as $notif)
                    @php
                        $nData = $notif->data;
                        $isUnread = $notif->read_at === null;
                        $tone = $nData['badge_tone'] ?? 'blue';
                        $badgeClasses = match($tone) {
                            'amber' => 'bg-amber-50 text-amber-800 border-amber-200/80',
                            'emerald' => 'bg-emerald-50 text-emerald-800 border-emerald-200/80',
                            'indigo' => 'bg-indigo-50 text-indigo-800 border-indigo-200/80',
                            default => 'bg-blue-50 text-blue-800 border-blue-200/80',
                        };
                    @endphp
                    <a href="{{ route('notifications.open', $notif->id) }}"
                       class="block px-5 py-4 hover:bg-slate-50 transition {{ $isUnread ? 'bg-blue-50/35' : '' }}">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
                            <div class="flex items-start gap-3 min-w-0">
                                <span class="w-2 h-2 rounded-full mt-1.5 shrink-0 {{ $isUnread ? 'bg-blue-600' : 'bg-slate-200' }}"></span>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        @if(! empty($nData['badge_label']))
                                            <span class="px-2 py-0.5 rounded-md text-2xs font-semibold border {{ $badgeClasses }}">
                                                {{ $nData['badge_label'] }}
                                            </span>
                                        @endif
                                        <span class="text-sm font-bold text-slate-900">
                                            {{ $nData['title'] ?? 'Notifikasi Sistem' }}
                                        </span>
                                    </div>
                                    @if(! empty($nData['message']))
                                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                            {{ $nData['message'] }}
                                        </p>
                                    @endif
                                    <div class="text-[11px] text-slate-400 mt-1">
                                        {{ $notif->created_at->format('d/m/Y H:i') }} WIB • {{ $notif->created_at->diffForHumans() }}
                                    </div>
                                </div>
                            </div>

                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 shrink-0 self-end sm:self-center">
                                <span>Buka</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>

            @if($notifications->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $notifications->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
