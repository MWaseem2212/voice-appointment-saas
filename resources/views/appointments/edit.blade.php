@extends('layouts.app')

@section('title', 'Edit appointment')

@section('content')
    <div class="mx-auto max-w-2xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <h1 class="mb-1 text-xl font-semibold">Edit appointment</h1>
        <p class="mb-6 text-sm text-slate-500">{{ auth()->user()->clinic->usesWhatsApp() ? 'Saving does not send anything on WhatsApp. You can send it from the appointment page.' : 'Change anything and save.' }}</p>

        <form method="POST" action="{{ route('appointments.update', $appointment) }}">
            @csrf
            @method('PUT')
            @include('appointments._form')

            <div class="mt-6 flex items-center justify-end gap-3">
                <a href="{{ route('appointments.show', $appointment) }}" class="rounded-lg px-4 py-2 text-sm text-slate-600 hover:bg-slate-100">Cancel</a>
                <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-medium text-white shadow hover:bg-indigo-700">Save changes</button>
            </div>
        </form>
    </div>
@endsection
