@extends('layouts.app')

@section('title', 'Admin dashboard')

@section('content')
    <div class="mb-6 flex items-center justify-between gap-3">
        <h1 class="text-xl font-semibold">Admin dashboard</h1>
        <a href="{{ route('clinics.index') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow hover:bg-indigo-700">All clinics</a>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs uppercase tracking-wide text-slate-500">Clinics</p>
            <p class="mt-1 text-2xl font-semibold">{{ $counts['total'] }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs uppercase tracking-wide text-slate-500">Active</p>
            <p class="mt-1 text-2xl font-semibold text-emerald-700">{{ $counts['active'] }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs uppercase tracking-wide text-slate-500">Trial</p>
            <p class="mt-1 text-2xl font-semibold text-sky-700">{{ $counts['trial'] }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs uppercase tracking-wide text-slate-500">Suspended</p>
            <p class="mt-1 text-2xl font-semibold text-red-600">{{ $counts['suspended'] }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs uppercase tracking-wide text-slate-500">Expired</p>
            <p class="mt-1 text-2xl font-semibold text-red-600">{{ $counts['expired'] }}</p>
        </div>
    </div>

    <h2 class="mb-3 text-base font-semibold">This month</h2>
    <div class="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs uppercase tracking-wide text-slate-500">Appointments</p>
            <p class="mt-1 text-2xl font-semibold">{{ $stats['appointments'] }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs uppercase tracking-wide text-slate-500">WhatsApp messages</p>
            <p class="mt-1 text-2xl font-semibold">{{ $stats['messages'] }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs uppercase tracking-wide text-slate-500">Voice appointments</p>
            <p class="mt-1 text-2xl font-semibold">{{ $stats['voice'] }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs uppercase tracking-wide text-slate-500">Charged to clinics</p>
            <p class="mt-1 text-2xl font-semibold">Rs {{ number_format($stats['charged'], 0) }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs uppercase tracking-wide text-slate-500">Credit added (advances)</p>
            <p class="mt-1 text-2xl font-semibold">Rs {{ number_format($stats['topups'], 0) }}</p>
            <p class="text-xs text-slate-400">credit held now: Rs {{ number_format($stats['credit_held'], 0) }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section>
            <h2 class="mb-3 text-base font-semibold">Needs attention</h2>
            @if ($needAttention->count())
                <ul class="divide-y divide-slate-100 rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
                    @foreach ($needAttention as $c)
                        <li>
                            <a href="{{ route('clinics.show', $c) }}" class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-slate-50">
                                <span dir="auto" class="text-sm font-medium">{{ $c->name }}</span>
                                <span class="text-xs {{ $c->hasCreditForMessage() ? 'text-amber-700' : 'text-red-600' }}">
                                    @if ($c->isExpired()) subscription expired, @endif
                                    credit Rs {{ number_format((float) $c->credit_balance, 0) }}
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="rounded-2xl border border-dashed border-slate-300 bg-white py-8 text-center text-sm text-slate-500">All clinics are fine.</p>
            @endif
        </section>

        <section>
            <h2 class="mb-3 text-base font-semibold">New signups</h2>
            @if ($latest->count())
                <ul class="divide-y divide-slate-100 rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
                    @foreach ($latest as $c)
                        <li>
                            <a href="{{ route('clinics.show', $c) }}" class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-slate-50">
                                <div>
                                    <p dir="auto" class="text-sm font-medium">{{ $c->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $c->users->first()?->email }} | {{ $c->created_at->format('d M Y') }}</p>
                                </div>
                                @include('partials.clinic-badge', ['c' => $c])
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="rounded-2xl border border-dashed border-slate-300 bg-white py-8 text-center text-sm text-slate-500">No clinics have signed up yet.</p>
            @endif
        </section>
    </div>
@endsection
