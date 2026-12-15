@extends('layouts.app')

@section('title', 'Edit note')

@section('content')
    <div class="mx-auto max-w-2xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <h1 class="mb-6 text-xl font-semibold">Edit note</h1>

        <form method="POST" action="{{ route('notes.update', $note) }}">
            @csrf
            @method('PUT')
            @include('notes._form')

            <div class="mt-6 flex items-center justify-end gap-3">
                <a href="{{ route('notes.index') }}" class="rounded-lg px-4 py-2 text-sm text-slate-600 hover:bg-slate-100">Cancel</a>
                <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-medium text-white shadow hover:bg-indigo-700">Update note</button>
            </div>
        </form>
    </div>
@endsection
