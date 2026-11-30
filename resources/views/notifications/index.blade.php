<x-layout title="Notifikasi Saya">

    <div class="max-w-4xl mx-auto space-y-6">

        {{-- Header & Aksi Utama --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-3xl shadow-sm border border-slate-200/80">
            <div>
                <nav class="flex items-center gap-1.5 text-xs text-slate-400 font-medium mb-1.5">
                    <span>Portal</span>
                    <span>/</span>
                    <span class="text-indigo-600 font-semibold">Notifikasi</span>
                </nav>
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <span class="material-symbols-outlined text-2xl">notifications</span>
                    </div>
                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                        Notifikasi Perkuliahan
                    </h1>
                </div>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Pemberitahuan tugas baru, publikasi nilai, dan aktivitas perkuliahan terintegrasi.
                </p>
            </div>

            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.markAllAsRead') }}" class="shrink-0 self-start sm:self-auto">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-xs transition border border-indigo-200 shadow-sm">
                        <span class="material-symbols-outlined text-[18px]">done_all</span>
                        Tandai Semua Dibaca
                    </button>
                </form>
            @endif
        </div>

        {{-- Filter Tab Capsule --}}
        <div class="inline-flex flex-wrap items-center gap-1.5 bg-slate-100 p-1.5 rounded-2xl text-xs font-semibold max-w-full">
            <a href="{{ route('notifications.index', ['filter' => 'all']) }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl transition {{ $filter !== 'unread' ? 'bg-white text-indigo-700 shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900' }}">
                Semua Notifikasi
                <span class="px-2 py-0.2 rounded-full text-[11px] {{ $filter !== 'unread' ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-200 text-slate-700' }}">
                    {{ $notifications->total() }}
                </span>
            </a>

            <a href="{{ route('notifications.index', ['filter' => 'unread']) }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl transition {{ $filter === 'unread' ? 'bg-white text-indigo-700 shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900' }}">
                Belum Dibaca
                @if ($unreadCount > 0)
                    <span class="px-2 py-0.2 rounded-full text-[11px] bg-rose-500 text-white font-bold">
                        {{ $unreadCount }}
                    </span>
                @endif
            </a>
        </div>

        {{-- Daftar Notifikasi --}}
        @if ($notifications->isEmpty())
            {{-- State Kosong --}}
            <div class="p-12 sm:p-16 text-center bg-white rounded-3xl border border-slate-200/80 space-y-3">
                <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-3xl">
                        {{ $filter === 'unread' ? 'mark_email_read' : 'notifications_off' }}
                    </span>
                </div>
                <h3 class="text-base font-bold text-slate-800">
                    {{ $filter === 'unread' ? 'Tidak Ada Notifikasi Belum Dibaca' : 'Belum Ada Notifikasi' }}
                </h3>
                <p class="text-xs text-slate-400 max-w-sm mx-auto">
                    @if ($filter === 'unread')
                        Seluruh notifikasi telah Anda baca. Anda dapat meninjau riwayat notifikasi pada tab semua notifikasi.
                    @else
                        Anda belum memiliki notifikasi perkuliahan. Notifikasi akan otomatis muncul ketika dosen mempublikasikan tugas, pengumuman, atau memberikan nilai.
                    @endif
                </p>
                <div class="pt-2">
                    @if ($filter === 'unread')
                        <a href="{{ route('notifications.index', ['filter' => 'all']) }}"
                           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition">
                            <span class="material-symbols-outlined text-[16px]">notifications</span>
                            Lihat Semua Notifikasi
                        </a>
                    @else
                        <a href="{{ route('mata-kuliah.index') }}"
                           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs transition shadow-sm">
                            <span class="material-symbols-outlined text-[16px]">menu_book</span>
                            Jelajahi Mata Kuliah
                        </a>
                    @endif
                </div>
            </div>
        @else
            <div class="space-y-3">
                @foreach ($notifications as $notification)
                    @php
                        $data = $notification->data ?? [];
                        $isUnread = is_null($notification->read_at);
                        $type = $data['type'] ?? 'general';
                        $rawUrl = $data['url'] ?? null;
                        $url = null;

                        if ($rawUrl) {
                            $parsed = parse_url($rawUrl);
                            $path = $parsed['path'] ?? '';
                            $query = !empty($parsed['query']) ? '?' . $parsed['query'] : '';
                            $url = $path !== '' ? ($path . $query) : $rawUrl;
                        } elseif (!empty($data['assignment_id'])) {
                            $url = route('tugas.show', $data['assignment_id'], false);
                        } elseif (!empty($data['submission_id'])) {
                            $url = route('submissions.show', $data['submission_id'], false);
                        }

                        $iconBoxClass = match ($type) {
                            'grade_submitted' => 'bg-emerald-100 text-emerald-700',
                            'announcement_created' => 'bg-amber-100 text-amber-700',
                            default => 'bg-indigo-100 text-indigo-700',
                        };
                        $iconName = match ($type) {
                            'grade_submitted' => 'verified',
                            'announcement_created' => 'campaign',
                            default => 'assignment',
                        };
                    @endphp

                    <div class="p-4 sm:p-5 rounded-2xl border transition duration-150 {{ $isUnread ? 'bg-indigo-50/40 border-indigo-200/80 shadow-sm' : 'bg-white border-slate-200/80' }}">
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                            <div class="flex items-start gap-3.5 min-w-0 flex-1">
                                {{-- Ikon Jenis Notifikasi --}}
                                <div class="w-10 h-10 rounded-2xl flex items-center justify-center shrink-0 {{ $iconBoxClass }}">
                                    <span class="material-symbols-outlined text-[20px]">{{ $iconName }}</span>
                                </div>

                                {{-- Teks Konten --}}
                                <div class="space-y-1 min-w-0 flex-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        @if (!empty($data['course_name']))
                                            <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200 break-words max-w-full">
                                                {{ $data['course_name'] }}
                                            </span>
                                        @endif
                                        @if ($isUnread)
                                            <span class="inline-flex items-center px-2 py-0.2 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-700 border border-rose-200">
                                                Baru
                                            </span>
                                        @endif
                                        <span class="text-xs text-slate-400 font-medium">
                                            {{ $notification->created_at->diffForHumans() }}
                                        </span>
                                    </div>

                                    <p class="text-sm font-bold text-slate-900 break-words">
                                        {{ $data['title'] ?? ($data['assignment_title'] ?? 'Pemberitahuan Sistem') }}
                                    </p>

                                    <p class="text-xs text-slate-600 leading-relaxed break-words">
                                        {{ $data['message'] ?? 'Ada pembaruan pada aktivitas perkuliahan Anda.' }}
                                    </p>

                                    @if (!empty($data['due_at']))
                                        <p class="text-[11px] text-amber-700 font-semibold pt-1 flex items-center gap-1">
                                            <span class="material-symbols-outlined text-[14px]">schedule</span>
                                            Tenggat Waktu: {{ $data['due_at'] }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            {{-- Aksi / Tombol --}}
                            <div class="flex items-center gap-1.5 shrink-0 self-end sm:self-start">
                                @if ($url)
                                    <a href="{{ $url }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition whitespace-nowrap">
                                        <span>Buka</span>
                                        <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
                                    </a>
                                @endif

                                @if ($isUnread)
                                    <form method="POST" action="{{ route('notifications.markAsRead', $notification->id) }}">
                                        @csrf
                                        <button type="submit"
                                                title="Tandai Sudah Dibaca"
                                                class="p-1.5 rounded-xl text-slate-400 hover:text-indigo-600 hover:bg-indigo-100 transition">
                                            <span class="material-symbols-outlined text-[18px]">done</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach

                @if ($notifications->hasPages())
                    <div class="pt-4">
                        {{ $notifications->links() }}
                    </div>
                @endif
            </div>
        @endif

    </div>

</x-layout>
