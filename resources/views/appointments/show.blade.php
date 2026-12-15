@extends('layouts.app')

@section('title', 'Appointment')

@section('content')
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('appointments.index') }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; All appointments</a>

        <div class="mt-2 mb-6 flex flex-wrap items-center justify-between gap-3">
            <h1 dir="auto" class="text-xl font-semibold">{{ $appointment->customer_name }}</h1>
            @include('partials.wa-badge', ['a' => $appointment, 'wa' => $message !== null])
        </div>

        <div class="mb-6 grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <p class="text-xs uppercase tracking-wide text-slate-500">Date</p>
                <p class="mt-1 font-semibold">{{ $appointment->appointment_date->format('D, d M Y') }}</p>
            </div>
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <p class="text-xs uppercase tracking-wide text-slate-500">Time</p>
                <p class="mt-1 font-semibold">{{ \Carbon\Carbon::createFromFormat('H:i', $appointment->appointment_time)->format('h:i A') }}</p>
            </div>
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <p class="text-xs uppercase tracking-wide text-slate-500">WhatsApp number</p>
                <p class="mt-1 text-lg font-semibold tracking-wide">+{{ $appointment->phone }}</p>
            </div>
        </div>

        @if ($appointment->doctorName())
            <div class="mb-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <p class="mb-1 text-xs uppercase tracking-wide text-slate-500">Doctor</p>
                <p dir="auto" class="text-sm font-medium">{{ $appointment->doctorName() }}</p>
            </div>
        @endif

        @if ($appointment->details)
            <div class="mb-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <p class="mb-1 text-xs uppercase tracking-wide text-slate-500">Reason / details</p>
                <p dir="auto" class="whitespace-pre-line text-sm">{{ $appointment->details }}</p>
            </div>
        @endif

        @include('partials.wa-off')

        @if ($message !== null)
        <div class="mb-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <p class="mb-2 text-xs uppercase tracking-wide text-slate-500">The WhatsApp message the patient will get</p>
                <pre dir="auto" class="whitespace-pre-wrap rounded-lg bg-emerald-50 p-4 font-sans text-sm leading-relaxed text-slate-800">{{ $message }}</pre>
                <p class="mt-2 text-xs text-slate-400">Clinic name, doctor, address, instructions and arrival time come from your clinic information. <a href="{{ route('settings.edit') }}" class="underline">Change it</a></p>
            </div>

            @if (in_array($appointment->whatsapp_status, ['failed', 'blocked', 'skipped'], true) && $appointment->whatsapp_error)
                <p class="mb-6 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $appointment->whatsapp_error }}</p>
            @endif

            <div class="flex flex-wrap items-center gap-3 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <form method="POST" action="{{ route('appointments.send', $appointment) }}"
                      onsubmit="return confirm('Send this message to +{{ $appointment->phone }} on WhatsApp? Rs {{ number_format((float) $clinic->rate_per_message, 2) }} will be charged from your credit.');">
                    @csrf
                    <button type="submit" class="rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-medium text-white shadow hover:bg-emerald-700">
                        {{ $appointment->whatsapp_status === 'sent' ? 'Send again on WhatsApp' : 'Send on WhatsApp' }}
                    </button>
                </form>

                <span class="text-xs text-slate-500">Costs Rs {{ number_format((float) $clinic->rate_per_message, 2) }}. Your credit: Rs {{ number_format((float) $clinic->credit_balance, 2) }}</span>

                <div class="ml-auto flex items-center gap-1">
                    <a href="{{ route('appointments.public', $appointment->public_token) }}" target="_blank" rel="noopener" class="rounded-md px-3 py-1 text-sm text-slate-600 hover:bg-slate-100">Open link</a>
                    <a href="{{ route('appointments.edit', $appointment) }}" class="rounded-md px-3 py-1 text-sm text-indigo-600 hover:bg-indigo-50">Edit</a>
                    <form method="POST" action="{{ route('appointments.destroy', $appointment) }}" onsubmit="return confirm('Delete this appointment?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-md px-3 py-1 text-sm text-red-600 hover:bg-red-50">Delete</button>
                    </form>
                </div>
            </div>

            <p class="mt-3 text-xs text-slate-400">Not sending is fine too: the appointment stays saved, and you can send it later.</p>
        @else
            <div class="flex flex-wrap items-center gap-1 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <p class="mr-auto text-sm text-slate-500">This appointment is saved in your dashboard.</p>
                <a href="{{ route('appointments.public', $appointment->public_token) }}" target="_blank" rel="noopener" class="rounded-md px-3 py-1 text-sm text-slate-600 hover:bg-slate-100">Open patient page</a>
                <a href="{{ route('appointments.edit', $appointment) }}" class="rounded-md px-3 py-1 text-sm text-indigo-600 hover:bg-indigo-50">Edit</a>
                <form method="POST" action="{{ route('appointments.destroy', $appointment) }}" onsubmit="return confirm('Delete this appointment?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-md px-3 py-1 text-sm text-red-600 hover:bg-red-50">Delete</button>
                </form>
            </div>
        @endif
    </div>
@endsection
