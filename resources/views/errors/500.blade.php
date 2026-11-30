<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 - Gangguan Server Internal | EduKampus</title>

    @if (file_exists(public_path('build/manifest.json')) || app()->environment('local'))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link
        rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200"
    />
</head>
<body class="min-h-screen flex flex-col bg-slate-50 font-['Inter'] text-slate-800 antialiased overflow-x-clip">

    {{-- Header minimal tanpa query basis data agar tetap aman saat gangguan internal --}}
    <header class="sticky top-0 z-50 w-full bg-slate-900/95 backdrop-blur-md border-b border-slate-800 shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-[70px]">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5 group py-1">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-600 via-indigo-500 to-sky-400
                                flex items-center justify-center text-white font-extrabold text-lg shadow-md shadow-indigo-500/20">
                        E
                    </div>
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="text-white font-bold text-base tracking-tight">EduKampus</span>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-400/30">
                                LMS
                            </span>
                        </div>
                        <p class="hidden sm:block text-[10px] text-slate-400 uppercase tracking-wider font-medium leading-none mt-0.5">
                            Sistem Akademik
                        </p>
                    </div>
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 flex items-center justify-center">
        <div class="min-h-[65vh] flex items-center justify-center px-4 w-full">
            <div class="max-w-md w-full text-center">

                {{-- Icon Badge --}}
                <div class="w-20 h-20 mx-auto rounded-3xl bg-rose-50 border border-rose-200 flex items-center justify-center text-rose-600 mb-6 shadow-sm">
                    <span class="material-symbols-outlined text-4xl">dns</span>
                </div>

                <div class="text-7xl font-extrabold text-slate-900 tracking-tight">
                    500
                </div>

                <h1 class="mt-3 text-2xl font-bold text-slate-800">
                    Terjadi Gangguan Server
                </h1>

                <p class="mt-3 text-sm text-slate-500 leading-relaxed">
                    Maaf, sistem sedang mengalami kendala teknis internal saat memproses permintaan Anda. Silakan coba beberapa saat lagi atau kembali ke halaman utama.
                </p>

                <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
                    <button
                        type="button"
                        onclick="window.location.reload()"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-slate-200 px-5 py-2.5
                               font-semibold text-slate-700 text-sm transition hover:bg-slate-300 cursor-pointer"
                    >
                        <span class="material-symbols-outlined text-[18px]">refresh</span>
                        Coba Lagi
                    </button>

                    <a
                        href="{{ url('/dashboard') }}"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5
                               font-semibold text-white text-sm transition hover:bg-indigo-700 shadow-sm"
                    >
                        <span class="material-symbols-outlined text-[18px]">home</span>
                        Ke Halaman Utama
                    </a>
                </div>

            </div>
        </div>
    </main>

</body>
</html>
