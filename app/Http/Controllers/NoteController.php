<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\Request;

class NoteController extends Controller
{
    // READ (list + search)
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $notes = Note::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('title', 'like', "%{$q}%")
                      ->orWhere('content', 'like', "%{$q}%");
                });
            })
            ->latest()
            ->paginate(9)
            ->withQueryString();

        return view('notes.index', compact('notes', 'q'));
    }

    public function create()
    {
        return view('notes.create');
    }

    // CREATE
    public function store(Request $request)
    {
        $data = $this->validated($request);
        Note::create($data);

        return redirect()->route('notes.index')->with('success', 'Note saved.');
    }

    public function edit(Note $note)
    {
        return view('notes.edit', compact('note'));
    }

    // UPDATE
    public function update(Request $request, Note $note)
    {
        $note->update($this->validated($request));

        return redirect()->route('notes.index')->with('success', 'Note updated.');
    }

    // DELETE
    public function destroy(Note $note)
    {
        $note->delete();

        return redirect()->route('notes.index')->with('success', 'Note deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title'   => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:10000'],
        ]);

        $data['title'] = $data['title'] ?: 'Untitled note';

        return $data;
    }
}
