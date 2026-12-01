<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ukuran File Terlalu Besar</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex items-center justify-center px-4">
    <div class="w-full max-w-md rounded-2xl border border-rose-200 bg-white p-6 shadow-sm text-center space-y-4">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-rose-600 font-bold text-lg">
            413
        </div>
        <h1 class="text-lg font-bold text-slate-900">Ukuran File Terlalu Besar</h1>
        <p class="text-sm text-slate-600 leading-relaxed">
            {{ $message }}
        </p>
        <div class="pt-2">
            <a href="{{ $backUrl }}" class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                Kembali ke Halaman Sebelumnya
            </a>
        </div>
    </div>
</body>
</html>
