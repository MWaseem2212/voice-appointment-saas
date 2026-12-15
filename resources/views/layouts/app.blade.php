<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Voice Appointments')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Noto+Naskh+Arabic:wght@400;500&display=swap" rel="stylesheet">

    {{-- Tailwind Play CDN: no npm / build step needed for the demo --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Inter', 'Noto Naskh Arabic', system-ui, sans-serif; }
        @keyframes ring { 0% { box-shadow: 0 0 0 0 rgba(239,68,68,.5); } 100% { box-shadow: 0 0 0 16px rgba(239,68,68,0); } }
        .mic-recording { animation: ring 1.1s infinite; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
@php
    $authUser   = auth()->user();
    $isAdmin    = $authUser && $authUser->isAdmin();
    $navClinic  = ($authUser && ! $isAdmin) ? $authUser->clinic : null;
@endphp

    <header class="bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-semibold">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18.5a4 4 0 0 0 4-4V7a4 4 0 1 0-8 0v7.5a4 4 0 0 0 4 4Zm0 0V22m-6-7.5a6 6 0 0 0 12 0"/></svg>
                Voice Appointments
                @if ($isAdmin)
                    <span class="rounded-full bg-white/20 px-2 py-0.5 text-xs font-medium">Admin</span>
                @endif
            </a>

            @auth
                <nav class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-indigo-100">
                    @if ($isAdmin)
                        <a href="{{ route('admin.dashboard') }}" class="hover:text-white">Dashboard</a>
                        <a href="{{ route('clinics.index') }}" class="hover:text-white">Clinics</a>
                        <a href="{{ route('admin.settings') }}" class="hover:text-white">Settings</a>
                    @else
                        <a href="{{ route('dashboard') }}" class="hover:text-white">Dashboard</a>
                        <a href="{{ route('appointments.index') }}" class="hover:text-white">Appointments</a>
                        <a href="{{ route('billing') }}" class="hover:text-white">Billing</a>
                        <a href="{{ route('settings.edit') }}" class="hover:text-white">Clinic info</a>
                    @endif

                    <span class="hidden text-indigo-200 sm:inline">|</span>
                    <span dir="auto" class="hidden max-w-[10rem] truncate text-indigo-100 sm:inline">{{ $navClinic?->name ?? $authUser->name }}</span>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-md bg-white/15 px-3 py-1 text-white hover:bg-white/25">Logout</button>
                    </form>
                </nav>
            @endauth
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-8">
        @if ($navClinic)
            @if ($problem = $navClinic->accountProblem())
                <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><b>{{ $problem }}</b> Creating appointments is stopped until this is fixed.</div>
            @elseif ($navClinic->isTrial())
                <div class="mb-6 rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900"><b>Free trial</b>{{ $navClinic->valid_until ? ' until ' . $navClinic->valid_until->format('d M Y') : '' }}. Voice appointments are included. WhatsApp messages come with a paid plan. After the trial you need to pay to continue.</div>
            @elseif ($navClinic->usesWhatsApp() && ! $navClinic->hasCreditForMessage())
                <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><b>Credit finished.</b> WhatsApp messages are stopped. Please contact support to add credit.</div>
            @elseif (($navClinic->usesWhatsApp() || (float) $navClinic->voice_rate > 0) && $navClinic->isLowOnCredit())
                <div class="mb-6 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900"><b>Low credit:</b> Rs {{ number_format((float) $navClinic->credit_balance, 2) }} left{{ $navClinic->usesWhatsApp() ? ' (about ' . $navClinic->messagesLeft() . ' WhatsApp messages)' : '' }}. Please arrange the next advance.</div>
            @endif
        @endif

        @if (session('success'))
            <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if (session('warning'))
            <div class="mb-6 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                {{ session('warning') }}
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="py-6 text-center text-xs text-slate-400">
        Laravel + Tailwind + Groq + WhatsApp Cloud API
    </footer>

    @stack('scripts')
</body>
</html>
