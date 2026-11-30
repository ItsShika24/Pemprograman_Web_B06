<x-layout title="419 - Halaman Kedaluwarsa">

    <div class="min-h-[70vh] flex items-center justify-center px-4">
        <div class="max-w-md w-full text-center">

            {{-- Icon Badge --}}
            <div class="w-20 h-20 mx-auto rounded-3xl bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-600 mb-6 shadow-sm">
                <span class="material-symbols-outlined text-4xl">hourglass_disabled</span>
            </div>

            <div class="text-7xl font-extrabold text-slate-900 tracking-tight">
                419
            </div>

            <h1 class="mt-3 text-2xl font-bold text-slate-800">
                Sesi Halaman Kedaluwarsa
            </h1>

            <p class="mt-3 text-sm text-slate-500 leading-relaxed">
                Maaf, sesi atau token keamanan halaman Anda telah kedaluwarsa karena terlalu lama tidak aktif. Silakan muat ulang halaman atau kembali ke portal untuk melanjutkan.
            </p>

            <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
                <button
                    type="button"
                    onclick="window.location.reload()"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-slate-200 px-5 py-2.5
                           font-semibold text-slate-700 text-sm transition hover:bg-slate-300 cursor-pointer"
                >
                    <span class="material-symbols-outlined text-[18px]">refresh</span>
                    Muat Ulang Halaman
                </button>

                @auth
                    <a
                        href="{{ route('dashboard') }}"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5
                               font-semibold text-white text-sm transition hover:bg-indigo-700 shadow-sm"
                    >
                        <span class="material-symbols-outlined text-[18px]">dashboard</span>
                        Ke Dashboard
                    </a>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5
                               font-semibold text-white text-sm transition hover:bg-indigo-700 shadow-sm"
                    >
                        <span class="material-symbols-outlined text-[18px]">login</span>
                        Kembali ke Login
                    </a>
                @endauth
            </div>

        </div>
    </div>

</x-layout>
