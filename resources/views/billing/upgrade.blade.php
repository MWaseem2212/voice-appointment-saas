@extends('layouts.app')

@section('title', 'Pay online')

@section('content')
    <h1 class="mb-2 text-xl font-semibold">{{ $clinic->isTrial() ? 'Choose a plan' : 'Renew or add credit' }}</h1>
    <p class="mb-6 text-sm text-slate-500">You pay on Stripe's secure page. We never see or store your card number.</p>

    @unless ($online)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Online payment is not set up yet. Please contact support.</div>
    @else
        <div class="mb-6 grid max-w-2xl gap-4 sm:grid-cols-2">
            @foreach ($plans as $key => $plan)
                <form method="POST" action="{{ route('billing.checkout') }}" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    @csrf
                    <input type="hidden" name="kind" value="plan">
                    <input type="hidden" name="plan" value="{{ $key }}">
                    <p class="font-semibold">{{ $plan['name'] }}</p>
                    <p class="mt-2 text-2xl font-semibold">{{ $currency }} {{ number_format($plan['price']) }}</p>
                    <p class="mb-4 text-sm text-slate-500">{{ $plan['days'] }} days, Rs {{ number_format($plan['credit']) }} credit included, WhatsApp unlocked</p>
                    <button class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Pay for {{ $plan['name'] }}</button>
                </form>
            @endforeach
        </div>

        @unless ($clinic->isTrial())
            <form method="POST" action="{{ route('billing.checkout') }}" class="grid max-w-2xl gap-3 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:grid-cols-3">
                @csrf
                <input type="hidden" name="kind" value="topup">
                <p class="font-medium sm:col-span-3">Add credit only</p>
                <input name="amount" type="number" min="{{ config('saas.topup_min') }}" max="{{ config('saas.topup_max') }}" required placeholder="Amount ({{ $currency }})" value="{{ old('amount') }}"
                       class="rounded-lg border border-slate-300 px-3 py-2 text-sm sm:col-span-2">
                <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Pay</button>
                @error('amount') <p class="text-sm text-red-600 sm:col-span-3">{{ $message }}</p> @enderror
            </form>
        @endunless
    @endunless

    <a href="{{ route('billing') }}" class="mt-4 inline-block text-sm text-slate-500 hover:underline">&larr; Back to billing</a>
@endsection
