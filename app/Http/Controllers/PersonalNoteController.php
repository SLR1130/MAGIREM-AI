<?php

namespace App\Http\Controllers;

use App\Models\EmotionalEntry;
use App\Models\PersonalNote;
use Illuminate\Http\Request;

class PersonalNoteController extends Controller
{
    public function index(Request $request)
    {
        $query = trim((string) $request->query('q', ''));
        $notesQuery = PersonalNote::where('user_id', $request->user()->id)
            ->when($query !== '', fn ($builder) => $builder->where(fn ($nested) => $nested
                ->where('title', 'like', '%'.$query.'%')
                ->orWhere('content', 'like', '%'.$query.'%')));

        // A book keeps its pages in creation order even when an older one is edited.
        $perPage = 12;
        $total = (clone $notesQuery)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $defaultPage = $query !== '' ? 1 : $lastPage;
        $page = max(1, min($lastPage, (int) $request->query('page', $defaultPage)));
        $notes = $notesQuery->orderBy('id')->paginate($perPage, ['*'], 'page', $page)->withQueryString();

        $editing = $request->filled('edit')
            ? PersonalNote::where('user_id', $request->user()->id)->findOrFail($request->query('edit'))
            : null;

        return view('student.notes', compact('notes', 'editing', 'query'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['title' => 'nullable|string|max:120', 'content' => 'required|string|max:10000']);
        $note = PersonalNote::create(['user_id' => $request->user()->id, 'title' => $data['title'] ?? null, 'content' => $data['content']]);
        return redirect()->route('student.journal')->with('success', 'Page saved.')->with('open_note_id', $note->id);
    }

    public function update(Request $request, PersonalNote $note)
    {
        abort_unless((int) $note->user_id === (int) $request->user()->id, 404);
        $data = $request->validate([
            'title' => 'nullable|string|max:120',
            'content' => 'required|string|max:10000',
            'return_page' => 'nullable|integer|min:1',
            'return_query' => 'nullable|string|max:200',
        ]);
        $note->update(['title' => $data['title'] ?? null, 'content' => $data['content']]);
        $params = [];
        if (!empty($data['return_page'])) $params['page'] = $data['return_page'];
        if (!empty($data['return_query'])) $params['q'] = $data['return_query'];
        return redirect()->route('student.journal', $params)->with('success', 'Page updated.')->with('open_note_id', $note->id);
    }

    public function destroy(Request $request, PersonalNote $note)
    {
        abort_unless((int) $note->user_id === (int) $request->user()->id, 404);
        $note->delete();
        return redirect()->route('student.journal')->with('success', 'Note deleted.');
    }

    public function choosePrevious(Request $request)
    {
        $entries = EmotionalEntry::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(10);
        $copiedIds = PersonalNote::where('user_id', $request->user()->id)
            ->whereIn('source_entry_id', $entries->pluck('id'))->pluck('source_entry_id')->all();
        return view('student.notes-previous', compact('entries', 'copiedIds'));
    }

    public function copyPrevious(Request $request, EmotionalEntry $entry)
    {
        abort_unless((int) $entry->user_id === (int) $request->user()->id, 404);
        $context = is_array($entry->conversation_context) ? $entry->conversation_context : [];
        PersonalNote::firstOrCreate(
            ['user_id' => $request->user()->id, 'source_entry_id' => $entry->id],
            ['title' => mb_substr(trim((string) ($context['title'] ?? '')), 0, 120) ?: null, 'content' => $entry->entry_text]
        );
        return redirect()->route('student.journal.previous')->with('success', 'Copied to notes. The original record was not changed.');
    }
}
