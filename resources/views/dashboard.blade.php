@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 dir="auto" class="text-xl font-semibold">{{ $clinic->name }}</h1>
            <p class="text-sm text-slate-500">
                @include('partials.clinic-badge', ['c' => $clinic])
                @if ($clinic->valid_until)
                    <span class="ml-1">valid until {{ $clinic->valid_until->format('d M Y') }}</span>
                @endif
            </p>
        </div>
        <a href="{{ route('appointments.create') }}"
           class="flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white shadow hover:bg-indigo-700">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18.5a4 4 0 0 0 4-4V7a4 4 0 1 0-8 0v7.5a4 4 0 0 0 4 4Zm0 0V22m-6-7.5a6 6 0 0 0 12 0"/></svg>
            New appointment (voice)
        </a>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs uppercase tracking-wide text-slate-500">Today</p>
            <p class="mt-1 text-2xl font-semibold">{{ $stats['today'] }}</p>
            <p class="text-xs text-slate-400">appointments</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs uppercase tracking-wide text-slate-500">Upcoming</p>
            <p class="mt-1 text-2xl font-semibold">{{ $stats['upcoming'] }}</p>
            <p class="text-xs text-slate-400">after today</p>
        </div>
        @if ($wa)
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <p class="text-xs uppercase tracking-wide text-slate-500">WhatsApp sent</p>
                <p class="mt-1 text-2xl font-semibold text-emerald-700">{{ $stats['sent'] }}</p>
                <p class="text-xs text-slate-400">{{ $stats['not_sent'] }} not sent, of {{ $stats['total'] }} total</p>
            </div>
        @else
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <p class="text-xs uppercase tracking-wide text-slate-500">All appointments</p>
                <p class="mt-1 text-2xl font-semibold">{{ $stats['total'] }}</p>
                <p class="text-xs text-slate-400">saved</p>
            </div>
        @endif
        <a href="{{ route('billing') }}" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 hover:ring-indigo-300">
            <p class="text-xs uppercase tracking-wide text-slate-500">Credit</p>
            <p class="mt-1 text-2xl font-semibold">Rs {{ number_format((float) $clinic->credit_balance, 0) }}</p>
            <p class="text-xs text-slate-400">{{ $wa ? 'about ' . $clinic->messagesLeft() . ' WhatsApp messages' : 'for voice appointments' }}</p>
        </a>
    </div>

    @if ($clinic->whatsappAvailable() && ! $clinic->whatsapp_enabled)
        <div class="mb-6 rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600">
            WhatsApp messages are available on your plan. <a href="{{ route('settings.edit') }}" class="font-medium text-indigo-600 underline">Turn them on</a> if you want to send appointments to patients.
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <section>
            <h2 class="mb-3 text-base font-semibold">Today's appointments</h2>
            @if ($todays->count())
                <ul class="divide-y divide-slate-100 rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
                    @foreach ($todays as $a)
                        <li>
                            <a href="{{ route('appointments.show', $a) }}" class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-slate-50">
                                <div>
                                    <p dir="auto" class="text-sm font-medium">{{ $a->customer_name }}</p>
                                    <p class="text-xs text-slate-500">{{ \Carbon\Carbon::createFromFormat('H:i', $a->appointment_time)->format('h:i A') }}</p>
                                </div>
                                @include('partials.wa-badge', ['a' => $a, 'wa' => $wa])
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="rounded-2xl border border-dashed border-slate-300 bg-white py-8 text-center text-sm text-slate-500">No appointments today.</p>
            @endif
        </section>

        <section>
            <h2 class="mb-3 text-base font-semibold">Recently created</h2>
            @if ($recent->count())
                <ul class="divide-y divide-slate-100 rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
                    @foreach ($recent as $a)
                        <li>
                            <a href="{{ route('appointments.show', $a) }}" class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-slate-50">
                                <div>
                                    <p dir="auto" class="text-sm font-medium">{{ $a->customer_name }}</p>
                                    <p class="text-xs text-slate-500">{{ $a->appointment_date->format('d M Y') }}, {{ \Carbon\Carbon::createFromFormat('H:i', $a->appointment_time)->format('h:i A') }}</p>
                                </div>
                                @include('partials.wa-badge', ['a' => $a, 'wa' => $wa])
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="rounded-2xl border border-dashed border-slate-300 bg-white py-8 text-center text-sm text-slate-500">Nothing yet. Press "New appointment" and speak.</p>
            @endif
        </section>
    </div>
@endsection
