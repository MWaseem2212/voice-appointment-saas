<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Your appointment</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Noto+Naskh+Arabic:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { font-family: 'Inter', 'Noto Naskh Arabic', system-ui, sans-serif; }</style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    <div class="mx-auto max-w-md px-4 py-10">
        <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
            <div class="bg-gradient-to-r from-indigo-600 to-violet-600 px-6 py-5 text-white">
                <p class="text-sm text-indigo-100">Appointment confirmed{{ $clinic ? ' at ' . $clinic->name : '' }}</p>
                <h1 dir="auto" class="mt-1 text-xl font-semibold">{{ $appointment->customer_name }}</h1>
            </div>

            <dl class="divide-y divide-slate-100 px-6">
                <div class="flex items-center justify-between py-4">
                    <dt class="text-sm text-slate-500">Date</dt>
                    <dd class="text-sm font-medium">{{ $appointment->appointment_date->format('l, d M Y') }}</dd>
                </div>
                <div class="flex items-center justify-between py-4">
                    <dt class="text-sm text-slate-500">Time</dt>
                    <dd class="text-sm font-medium">{{ \Carbon\Carbon::createFromFormat('H:i', $appointment->appointment_time)->format('h:i A') }}</dd>
                </div>
                @if ($appointment->doctorName())
                    <div class="flex items-center justify-between py-4">
                        <dt class="text-sm text-slate-500">Doctor</dt>
                        <dd dir="auto" class="text-sm font-medium">{{ $appointment->doctorName() }}</dd>
                    </div>
                @endif
                @if ($arriveBy)
                    <div class="flex items-center justify-between py-4">
                        <dt class="text-sm text-slate-500">Please arrive by</dt>
                        <dd class="text-sm font-medium">{{ $arriveBy }}</dd>
                    </div>
                @endif
                @if ($appointment->details)
                    <div class="py-4">
                        <dt class="mb-1 text-sm text-slate-500">Details</dt>
                        <dd dir="auto" class="whitespace-pre-line text-sm leading-relaxed">{{ $appointment->details }}</dd>
                    </div>
                @endif
                @if ($clinic?->instructions)
                    <div class="py-4">
                        <dt class="mb-1 text-sm text-slate-500">Please note</dt>
                        <dd dir="auto" class="whitespace-pre-line text-sm leading-relaxed">{{ $clinic->instructions }}</dd>
                    </div>
                @endif
                @if ($clinic?->address)
                    <div class="py-4">
                        <dt class="mb-1 text-sm text-slate-500">Address</dt>
                        <dd dir="auto" class="whitespace-pre-line text-sm leading-relaxed">{{ $clinic->address }}</dd>
                        @if ($clinic->maps_link)
                            <a href="{{ $clinic->maps_link }}" target="_blank" rel="noopener" class="mt-2 inline-block text-sm font-medium text-indigo-600 hover:underline">Open in Maps</a>
                        @endif
                    </div>
                @endif
            </dl>
        </div>
    </div>
</body>
</html>
