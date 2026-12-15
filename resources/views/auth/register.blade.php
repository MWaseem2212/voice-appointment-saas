@extends('layouts.guest')

@section('title', 'Create your clinic account')

@section('content')
    <h2 class="mb-1 text-lg font-semibold">Create your clinic account</h2>
    <p class="mb-5 text-sm text-slate-500">Start your <b>{{ $trialDays }}-day free trial</b>. Fill the clinic information once: it is used in every appointment message.</p>

    <form method="POST" action="{{ route('register') }}" class="space-y-6">
        @csrf

        <div>
            <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Clinic</h3>
            @include('partials.clinic-profile')
        </div>

        <div>
            <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">WhatsApp messages</h3>
            <label class="flex items-start gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">
                <input type="checkbox" name="wants_whatsapp" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300" {{ old('wants_whatsapp') ? 'checked' : '' }}>
                <span>
                    I want to send appointment messages to my patients on WhatsApp.
                    <span class="mt-1 block text-xs text-slate-500">WhatsApp is a paid feature. It is not part of the free trial, and starts after you move to a paid plan. If you leave this off, your appointments are simply saved in your dashboard. You can change this later.</span>
                </span>
            </label>
        </div>

        <div>
            <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Your login</h3>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="owner_name" class="mb-1 block text-sm font-medium text-slate-700">Your name</label>
                    <input id="owner_name" name="owner_name" type="text" dir="auto" required value="{{ old('owner_name') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('owner_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                    <input id="email" name="email" type="email" required value="{{ old('email') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password" class="mb-1 block text-sm font-medium text-slate-700">Password (min 8)</label>
                    <input id="password" name="password" type="password" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="mb-1 block text-sm font-medium text-slate-700">Repeat password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
            </div>
        </div>

        <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white shadow hover:bg-indigo-700">Create account</button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-500">
        Already have an account? <a href="{{ route('login') }}" class="font-medium text-indigo-600 hover:underline">Login</a>
    </p>
@endsection
