@extends('layouts.app')

@section('title', $clinic->name)

@section('content')
    @php
        $input = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200';
    @endphp

    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('clinics.index') }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; All clinics</a>
            <h1 dir="auto" class="mt-1 text-xl font-semibold">{{ $clinic->name }}
                <span class="ml-1 align-middle">@include('partials.clinic-badge', ['c' => $clinic])</span>
            </h1>
            <p class="text-sm text-slate-500">{{ $owner?->name }} | {{ $owner?->email }} | {{ $appointmentCount }} appointments</p>
        </div>
        <a href="{{ route('clinics.edit', $clinic) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm text-slate-700 hover:bg-slate-100">Edit profile and prices</a>
    </div>

    @if ($problem = $clinic->accountProblem())
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><b>{{ $problem }}</b> This clinic cannot use voice or WhatsApp.</div>
    @elseif ($clinic->usesWhatsApp() && ! $clinic->hasCreditForMessage())
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><b>Credit finished.</b> WhatsApp is stopped for this clinic until you add credit.</div>
    @elseif ($clinic->isLowOnCredit())
        <div class="mb-6 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900"><b>Low credit.</b> About {{ $clinic->messagesLeft() }} messages left. Ask the clinic for the next advance.</div>
    @endif

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs uppercase tracking-wide text-slate-500">Balance</p>
            <p class="mt-1 text-2xl font-semibold {{ (float) $clinic->credit_balance < 0 ? 'text-red-600' : '' }}">Rs {{ number_format((float) $clinic->credit_balance, 2) }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs uppercase tracking-wide text-slate-500">Per WhatsApp message</p>
            <p class="mt-1 text-2xl font-semibold">Rs {{ number_format((float) $clinic->rate_per_message, 2) }}</p>
            <p class="text-xs text-slate-400">{{ $clinic->usesWhatsApp() ? $clinic->messagesLeft() . ' messages left' : 'WhatsApp not in use' }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs uppercase tracking-wide text-slate-500">Per voice appointment</p>
            <p class="mt-1 text-2xl font-semibold">Rs {{ number_format((float) $clinic->voice_rate, 2) }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs uppercase tracking-wide text-slate-500">Valid until</p>
            <p class="mt-1 text-2xl font-semibold">{{ $clinic->valid_until?->format('d M Y') ?? '-' }}</p>
            <p class="text-xs text-slate-400">plan: {{ $clinic->plan_name ?: '-' }}</p>
        </div>
    </div>

    <div class="mb-8 grid gap-6 lg:grid-cols-2">

        {{-- Money --}}
        <section class="space-y-4">
            <form method="POST" action="{{ route('clinics.topup', $clinic) }}" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                @csrf
                <h2 class="mb-3 text-base font-semibold">Add credit (advance received)</h2>
                <div class="grid gap-3">
                    <input type="number" name="amount" step="0.01" min="1" required placeholder="Amount, e.g. 5000" value="{{ old('amount') }}" class="{{ $input }}">
                    @error('amount') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    <input type="text" name="note" maxlength="200" placeholder="Note, e.g. December advance, JazzCash" class="{{ $input }}">
                    <button type="submit" class="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-medium text-white shadow hover:bg-emerald-700">Add credit</button>
                </div>
            </form>

            <form method="POST" action="{{ route('clinics.charge', $clinic) }}" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                @csrf
                <h2 class="mb-1 text-base font-semibold">Charge a fee</h2>
                <p class="mb-3 text-xs text-slate-500">For example a monthly fee. The balance can go below zero: the clinic then owes, and WhatsApp and voice stop until you add credit.</p>
                <div class="grid gap-3">
                    <input type="number" name="amount" step="0.01" min="1" required placeholder="Amount" class="{{ $input }}">
                    <input type="text" name="note" maxlength="200" required placeholder="Why, e.g. December monthly fee" class="{{ $input }}">
                    <button type="submit" class="rounded-lg bg-slate-800 px-5 py-2 text-sm font-medium text-white hover:bg-slate-900">Charge</button>
                </div>
            </form>
        </section>

        {{-- Account controls --}}
        <section class="space-y-4">
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <h2 class="mb-1 text-base font-semibold">WhatsApp</h2>
                <ul class="mb-3 space-y-1 text-sm text-slate-600">
                    <li>Clinic wants WhatsApp: <b>{{ $clinic->whatsapp_enabled ? 'Yes' : 'No' }}</b></li>
                    <li>Paid plan (WhatsApp is not in the trial): <b>{{ $clinic->isPaid() ? 'Yes' : 'No' }}</b></li>
                    <li>Blocked by you: <b>{{ $clinic->whatsapp_blocked ? 'Yes' : 'No' }}</b></li>
                    <li>In use right now: <b class="{{ $clinic->usesWhatsApp() ? 'text-emerald-700' : 'text-slate-500' }}">{{ $clinic->usesWhatsApp() ? 'Yes' : 'No' }}</b></li>
                </ul>
                <form method="POST" action="{{ route('clinics.whatsapp', $clinic) }}" class="flex items-center justify-between gap-3">
                    @csrf
                    <p class="text-xs text-slate-500">Block it if the WhatsApp bill is not paid. The rest of the app keeps working.</p>
                    <button type="submit" class="shrink-0 rounded-lg px-4 py-2 text-sm font-medium text-white shadow {{ $clinic->whatsapp_blocked ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-amber-600 hover:bg-amber-700' }}">
                        {{ $clinic->whatsapp_blocked ? 'Unblock WhatsApp' : 'Block WhatsApp' }}
                    </button>
                </form>
            </div>

            <form method="POST" action="{{ route('clinics.status', $clinic) }}" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                @csrf
                <h2 class="mb-1 text-base font-semibold">Account status</h2>
                <p class="mb-3 text-xs text-slate-500"><b>Trial</b> = free trial, no WhatsApp. <b>Active</b> = paid plan (WhatsApp becomes available). <b>Suspended</b> = the clinic cannot log in at all (for example, product fee not paid).</p>
                <div class="grid gap-3">
                    <select name="status" class="{{ $input }}">
                        @foreach (['trial' => 'Trial', 'active' => 'Active', 'suspended' => 'Suspended'] as $value => $label)
                            <option value="{{ $value }}" @selected($clinic->status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="suspended_reason" maxlength="255" placeholder="Reason shown to the clinic if suspended" value="{{ $clinic->suspended_reason }}" class="{{ $input }}">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-medium text-white shadow hover:bg-indigo-700">Save status</button>
                </div>
            </form>

            <form method="POST" action="{{ route('clinics.extend', $clinic) }}" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                @csrf
                <h2 class="mb-3 text-base font-semibold">Subscription</h2>
                <div class="flex items-center gap-3">
                    <select name="months" class="{{ $input }}">
                        @foreach ([1 => '1 month', 3 => '3 months', 6 => '6 months', 12 => '12 months'] as $m => $label)
                            <option value="{{ $m }}">Extend by {{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="shrink-0 rounded-lg bg-indigo-600 px-5 py-2 text-sm font-medium text-white shadow hover:bg-indigo-700">Extend</button>
                </div>
            </form>

            <form method="POST" action="{{ route('clinics.password', $clinic) }}" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                @csrf
                <h2 class="mb-3 text-base font-semibold">Reset clinic password</h2>
                <div class="flex items-center gap-3">
                    <input type="text" name="password" minlength="8" required placeholder="New password (min 8)" class="{{ $input }}">
                    <button type="submit" class="shrink-0 rounded-lg bg-slate-800 px-5 py-2 text-sm font-medium text-white hover:bg-slate-900">Set</button>
                </div>
                @error('password') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </form>
        </section>
    </div>

    <h2 class="mb-3 text-base font-semibold">Clinic information</h2>
    <div class="mb-8 rounded-2xl bg-white p-5 text-sm shadow-sm ring-1 ring-slate-200">
        <dl class="grid gap-3 sm:grid-cols-2">
            <div><dt class="text-xs uppercase text-slate-500">Doctors</dt><dd dir="auto" class="whitespace-pre-line">{{ $clinic->doctors ?: '-' }}</dd></div>
            <div><dt class="text-xs uppercase text-slate-500">Phone</dt><dd>{{ $clinic->phone ?: '-' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs uppercase text-slate-500">Address</dt><dd dir="auto">{{ $clinic->address ?: '-' }}</dd></div>
            <div><dt class="text-xs uppercase text-slate-500">Arrive before</dt><dd>{{ $clinic->arrive_before_minutes }} minutes</dd></div>
            <div><dt class="text-xs uppercase text-slate-500">Instructions</dt><dd dir="auto">{{ $clinic->instructions ?: '-' }}</dd></div>
        </dl>
    </div>

    @if ($recent->count())
        <h2 class="mb-3 text-base font-semibold">Latest appointments (read only)</h2>
        <ul class="mb-8 divide-y divide-slate-100 rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
            @foreach ($recent as $a)
                <li class="flex items-center justify-between gap-3 px-4 py-3">
                    <div>
                        <p dir="auto" class="text-sm font-medium">{{ $a->customer_name }}</p>
                        <p class="text-xs text-slate-500">{{ $a->appointment_date->format('d M Y') }}, {{ \Carbon\Carbon::createFromFormat('H:i', $a->appointment_time)->format('h:i A') }}</p>
                    </div>
                    @include('partials.wa-badge', ['a' => $a, 'wa' => $clinic->usesWhatsApp()])
                </li>
            @endforeach
        </ul>
    @endif

    <h2 class="mb-3 text-base font-semibold">Credit history</h2>
    @include('partials.ledger')
@endsection
