@extends('layouts.app')

@section('title', 'Voice Notes')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-semibold">Your notes</h1>

        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route('notes.index') }}">
                <input type="search" name="q" value="{{ $q }}" placeholder="Search notes" dir="auto"
                       class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200 sm:w-56">
            </form>
            <a href="{{ route('notes.create') }}"
               class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow hover:bg-indigo-700">New note</a>
        </div>
    </div>

    @if ($notes->count())
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($notes as $note)
                <article class="flex flex-col rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 transition hover:shadow-md">
                    <h2 dir="auto" class="mb-2 text-base font-semibold text-slate-900">{{ $note->title }}</h2>
                    <p dir="auto" class="mb-4 flex-1 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ \Illuminate\Support\Str::limit($note->content, 160) }}</p>

                    <div class="flex items-center justify-between border-t border-slate-100 pt-3">
                        <span class="text-xs text-slate-400">{{ $note->created_at->diffForHumans() }}</span>

                        <div class="flex items-center gap-2">
                            <a href="{{ route('notes.edit', $note) }}"
                               class="rounded-md px-3 py-1 text-sm text-indigo-600 hover:bg-indigo-50">Edit</a>

                            <form method="POST" action="{{ route('notes.destroy', $note) }}"
                                  onsubmit="return confirm('Delete this note?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-md px-3 py-1 text-sm text-red-600 hover:bg-red-50">Delete</button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-6">{{ $notes->links() }}</div>
    @else
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white py-16 text-center">
            <h2 class="text-lg font-semibold">
                {{ $q !== '' ? 'No notes match your search' : 'Start your first note' }}
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ $q !== '' ? 'Try a different word.' : 'Type it, or just say it out loud.' }}
            </p>
            <a href="{{ route('notes.create') }}"
               class="mt-5 inline-block rounded-lg bg-indigo-600 px-5 py-2 text-sm font-medium text-white shadow hover:bg-indigo-700">Create note</a>
        </div>
    @endif
@endsection
