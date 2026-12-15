@extends('layouts.app')

@section('title', 'Clinic information')

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <form method="POST" action="{{ route('settings.update') }}" class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            @csrf
            @method('PUT')
            <h1 class="mb-1 text-xl font-semibold">Clinic information</h1>
            <p class="mb-5 text-sm text-slate-500">This is added to every WhatsApp message automatically, so you never have to say it in your voice.</p>

            @include('partials.clinic-profile')

            <div class="mt-6 flex justify-end">
                <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-medium text-white shadow hover:bg-indigo-700">Save</button>
            </div>
        </form>

        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h2 class="mb-1 text-lg font-semibold">WhatsApp messages</h2>
            <p class="mb-4 text-sm text-slate-500">{{ $clinic->whatsappNote() }}</p>

            @if ($clinic->whatsappAvailable())
                <form method="POST" action="{{ route('settings.whatsapp') }}" class="flex flex-wrap items-center justify-between gap-3">
                    @csrf
                    @method('PUT')
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="whatsapp_enabled" value="1" class="h-4 w-4 rounded border-slate-300" {{ $clinic->whatsapp_enabled ? 'checked' : '' }}>
                        Send appointment messages to my patients on WhatsApp
                    </label>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-medium text-white shadow hover:bg-indigo-700">Save</button>
                </form>
                <p class="mt-3 text-xs text-slate-400">Each message costs Rs {{ number_format((float) $clinic->rate_per_message, 2) }} from your credit. If you turn this off, appointments are only saved in your dashboard.</p>
            @endif
        </div>

        <form method="POST" action="{{ route('settings.password') }}" class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            @csrf
            @method('PUT')
            <h2 class="mb-4 text-lg font-semibold">Change password</h2>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="current_password" class="mb-1 block text-sm font-medium text-slate-700">Current password</label>
                    <input id="current_password" name="current_password" type="password" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('current_password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="new_password" class="mb-1 block text-sm font-medium text-slate-700">New password</label>
                    <input id="new_password" name="password" type="password" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="new_password_confirmation" class="mb-1 block text-sm font-medium text-slate-700">Repeat new password</label>
                    <input id="new_password_confirmation" name="password_confirmation" type="password" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
            </div>

            <div class="mt-5 flex justify-end">
                <button type="submit" class="rounded-lg bg-slate-800 px-5 py-2 text-sm font-medium text-white hover:bg-slate-900">Change password</button>
            </div>
        </form>
    </div>
@endsection
