@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <h1 class="mb-6 text-xl font-semibold">Billing and credit</h1>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs uppercase tracking-wide text-slate-500">Credit balance</p>
            <p class="mt-1 text-2xl font-semibold {{ (float) $clinic->credit_balance < 0 ? 'text-red-600' : '' }}">Rs {{ number_format((float) $clinic->credit_balance, 2) }}</p>
        </div>
        @if ($clinic->usesWhatsApp())
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <p class="text-xs uppercase tracking-wide text-slate-500">WhatsApp message</p>
                <p class="mt-1 text-2xl font-semibold">Rs {{ number_format((float) $clinic->rate_per_message, 2) }}</p>
                <p class="text-xs text-slate-400">about {{ $clinic->messagesLeft() }} messages left</p>
            </div>
        @endif
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs uppercase tracking-wide text-slate-500">Voice appointment</p>
            <p class="mt-1 text-2xl font-semibold">Rs {{ number_format((float) $clinic->voice_rate, 2) }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs uppercase tracking-wide text-slate-500">Subscription</p>
            <p class="mt-1 text-lg font-semibold">@include('partials.clinic-badge', ['c' => $clinic])</p>
            <p class="text-xs text-slate-400">{{ $clinic->valid_until ? 'valid until ' . $clinic->valid_until->format('d M Y') : 'no end date' }}</p>
        </div>
    </div>

    <div class="mb-6 rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-900">
        Your credit pays for voice appointments{{ $clinic->usesWhatsApp() ? ' and WhatsApp messages' : '' }}. {{ $online ? 'You can pay online below.' : 'To add credit or upgrade, contact support and it will be added here.' }}
    </div>

    @if ($online)
        <div class="mb-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            @if ($clinic->isTrial())
                <p class="font-medium">Like it? Upgrade now, you do not have to wait for the trial to end.</p>
                <p class="mb-3 text-sm text-slate-500">A paid plan unlocks WhatsApp messages and adds credit.</p>
            @else
                <p class="font-medium">Plan or credit</p>
                <p class="mb-3 text-sm text-slate-500">Renew your plan or add credit online.</p>
            @endif
            <a href="{{ route('billing.upgrade') }}" class="inline-block rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">{{ $clinic->isTrial() ? 'Upgrade to a paid plan' : 'Pay online' }}</a>
        </div>
    @endif

    <h2 class="mb-3 text-base font-semibold">History</h2>
    @include('partials.ledger')
@endsection
