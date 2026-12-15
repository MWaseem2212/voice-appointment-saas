<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Voice Appointments')</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Noto+Naskh+Arabic:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { font-family: 'Inter', 'Noto Naskh Arabic', system-ui, sans-serif; }</style>
</head>
<body class="min-h-screen bg-gradient-to-br from-indigo-600 to-violet-700 text-slate-800">
    <div class="mx-auto max-w-xl px-4 py-10">
        <div class="mb-6 text-center text-white">
            <h1 class="text-2xl font-semibold">Voice Appointments</h1>
            <p class="mt-1 text-sm text-indigo-100">Speak the appointment. We send it on WhatsApp.</p>
        </div>

        <div class="rounded-2xl bg-white p-6 shadow-xl">
            @if (session('success'))
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
            @endif

            @yield('content')
        </div>
    </div>
</body>
</html>
