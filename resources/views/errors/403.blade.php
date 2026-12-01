<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 Akses Ditolak — {{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center gov-grid-bg p-6 text-slate-900 antialiased">
    <div class="w-full max-w-md overflow-hidden rounded-2xl border border-[#d6ded7]/90 bg-white shadow-xl shadow-navy-950/8">
        <div class="h-1.5 w-full bg-red-600"></div>
        <div class="p-8 text-center">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl border border-red-200 bg-red-50 text-red-600">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </div>
            <p class="mt-4 font-mono text-xs font-bold text-red-600">HTTP 403</p>
            <h1 class="mt-1 text-xl font-bold text-[#10231b]">Akses Tidak Diizinkan</h1>
            <p class="mt-2 text-xs leading-relaxed text-[#3f5249]">
                {{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka halaman atau sumber daya pada portal ini.' }}
            </p>
            <a href="{{ auth()->check() ? auth()->user()->dashboardRoute() : route('login') }}"
               class="mt-6 inline-flex items-center justify-center rounded-lg bg-[#1b4332] px-5 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#143325]">
                &larr; Kembali ke Beranda
            </a>
        </div>
    </div>
</body>
</html>
