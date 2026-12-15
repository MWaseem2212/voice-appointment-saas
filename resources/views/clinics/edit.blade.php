@extends('layouts.app')

@section('title', 'Edit clinic')

@section('content')
    <form method="POST" action="{{ route('clinics.update', $clinic) }}" class="mx-auto max-w-2xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        @csrf
        @method('PUT')
        <h1 class="mb-6 text-xl font-semibold">Edit clinic</h1>

        @include('partials.clinic-profile')

        <h2 class="mb-3 mt-8 text-sm font-semibold uppercase tracking-wide text-slate-500">Plan and prices</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="plan_name" class="mb-1 block text-sm font-medium text-slate-700">Plan name</label>
                <input id="plan_name" name="plan_name" type="text" value="{{ old('plan_name', $clinic->plan_name) }}" placeholder="e.g. Basic"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                @error('plan_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="low_balance_threshold" class="mb-1 block text-sm font-medium text-slate-700">Low credit warning at (Rs)</label>
                <input id="low_balance_threshold" name="low_balance_threshold" type="number" step="0.01" min="0" required value="{{ old('low_balance_threshold', $clinic->low_balance_threshold) }}"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                @error('low_balance_threshold') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="rate_per_message" class="mb-1 block text-sm font-medium text-slate-700">Price per WhatsApp message (Rs)</label>
                <input id="rate_per_message" name="rate_per_message" type="number" step="0.01" min="0.01" required value="{{ old('rate_per_message', $clinic->rate_per_message) }}"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                <p class="mt-1 text-xs text-slate-400">Meta's cost + your margin.</p>
                @error('rate_per_message') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="voice_rate" class="mb-1 block text-sm font-medium text-slate-700">Price per voice appointment (Rs)</label>
                <input id="voice_rate" name="voice_rate" type="number" step="0.01" min="0" required value="{{ old('voice_rate', $clinic->voice_rate) }}"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                <p class="mt-1 text-xs text-slate-400">Covers the Groq (voice) cost. 0 = free.</p>
                @error('voice_rate') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end gap-3">
            <a href="{{ route('clinics.show', $clinic) }}" class="rounded-lg px-4 py-2 text-sm text-slate-600 hover:bg-slate-100">Cancel</a>
            <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-medium text-white shadow hover:bg-indigo-700">Save changes</button>
        </div>
    </form>
@endsection
