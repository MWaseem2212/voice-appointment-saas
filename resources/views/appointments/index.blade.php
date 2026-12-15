@extends('layouts.app')

@section('title', 'Appointments')

@section('content')
    @php $wa = $clinic->usesWhatsApp(); @endphp
    @include('partials.wa-off')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-semibold">Appointments</h1>

        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route('appointments.index') }}">
                <input type="search" name="q" value="{{ $q }}" placeholder="Search" dir="auto"
                       class="w-40 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200 sm:w-56">
            </form>
            <a href="{{ route('appointments.create') }}"
               class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow hover:bg-indigo-700">New appointment</a>
        </div>
    </div>

    @if ($appointments->count())
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($appointments as $a)
                <article class="flex flex-col rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 transition hover:shadow-md">
                    <div class="mb-3 flex items-start justify-between gap-2">
                        <a href="{{ route('appointments.show', $a) }}" dir="auto" class="text-base font-semibold text-slate-900 hover:text-indigo-700">{{ $a->customer_name }}</a>
                        @include('partials.wa-badge', ['a' => $a, 'wa' => $wa])
                    </div>

                    <p class="text-sm text-slate-600">{{ $a->appointment_date->format('d M Y') }}, {{ \Carbon\Carbon::createFromFormat('H:i', $a->appointment_time)->format('h:i A') }}</p>
                    <p class="mb-3 text-sm text-slate-400">+{{ $a->phone }}</p>

                    @if ($a->details)
                        <p dir="auto" class="mb-3 flex-1 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ \Illuminate\Support\Str::limit($a->details, 140) }}</p>
                    @else
                        <div class="flex-1"></div>
                    @endif

                    @if ($wa && in_array($a->whatsapp_status, ['failed', 'blocked', 'skipped'], true) && $a->whatsapp_error)
                        <p class="mb-3 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700">{{ $a->whatsapp_error }}</p>
                    @endif

                    <div class="flex flex-wrap items-center gap-1 border-t border-slate-100 pt-3">
                        <a href="{{ route('appointments.show', $a) }}"
                           class="rounded-md px-3 py-1 text-sm text-slate-600 hover:bg-slate-100">{{ (! $wa || $a->whatsapp_status === 'sent') ? 'View' : 'View / Send' }}</a>

                        <a href="{{ route('appointments.edit', $a) }}"
                           class="rounded-md px-3 py-1 text-sm text-indigo-600 hover:bg-indigo-50">Edit</a>

                        <form method="POST" action="{{ route('appointments.destroy', $a) }}"
                              onsubmit="return confirm('Delete this appointment?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-md px-3 py-1 text-sm text-red-600 hover:bg-red-50">Delete</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-6">{{ $appointments->links() }}</div>
    @else
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white py-16 text-center">
            <h2 class="text-lg font-semibold">
                {{ $q !== '' ? 'No appointments match your search' : 'No appointments yet' }}
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ $q !== '' ? 'Try a different word.' : 'Press "New appointment" and speak the details.' }}
            </p>
            <a href="{{ route('appointments.create') }}"
               class="mt-5 inline-block rounded-lg bg-indigo-600 px-5 py-2 text-sm font-medium text-white shadow hover:bg-indigo-700">New appointment</a>
        </div>
    @endif
@endsection
