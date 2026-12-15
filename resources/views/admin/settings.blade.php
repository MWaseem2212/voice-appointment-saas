@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}" class="mx-auto max-w-2xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        @csrf
        @method('PUT')
        <h1 class="mb-1 text-xl font-semibold">Settings for new signups</h1>
        <p class="mb-6 text-sm text-slate-500">Anybody can sign up. These numbers apply to every <b>new</b> clinic. Clinics that already signed up keep what they got.</p>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="trial_days" class="mb-1 block text-sm font-medium text-slate-700">Free trial (days)</label>
                <input id="trial_days" name="trial_days" type="number" min="0" max="365" required value="{{ old('trial_days', $trialDays) }}"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                <p class="mt-1 text-xs text-slate-400">After these days the clinic must pay. WhatsApp is never part of the trial.</p>
                @error('trial_days') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="trial_credit" class="mb-1 block text-sm font-medium text-slate-700">Free credit in the trial (Rs)</label>
                <input id="trial_credit" name="trial_credit" type="number" step="0.01" min="0" required value="{{ old('trial_credit', $trialCredit) }}"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                <p class="mt-1 text-xs text-slate-400">Pays for the voice appointments in the trial. 0 = no free voice.</p>
                @error('trial_credit') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="default_voice_rate" class="mb-1 block text-sm font-medium text-slate-700">Price per voice appointment (Rs)</label>
                <input id="default_voice_rate" name="default_voice_rate" type="number" step="0.01" min="0" required value="{{ old('default_voice_rate', $voiceRate) }}"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                @error('default_voice_rate') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="default_message_rate" class="mb-1 block text-sm font-medium text-slate-700">Price per WhatsApp message (Rs)</label>
                <input id="default_message_rate" name="default_message_rate" type="number" step="0.01" min="0.01" required value="{{ old('default_message_rate', $messageRate) }}"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                @error('default_message_rate') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="mt-6 flex justify-end">
            <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-medium text-white shadow hover:bg-indigo-700">Save settings</button>
        </div>
    </form>
@endsection
