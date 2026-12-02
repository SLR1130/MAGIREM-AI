@extends('layouts.app')

@section('title', 'My Notes - MAGIREM AI')

@section('content')
@include('student.partials.notes-book-styles')
<noscript><style>.notes-book .journal-book-spread{width:100%!important;display:block;transform:none!important}.notes-book .journal-book-page{width:100%;max-width:none}.notes-book .journal-book-controls{display:none}</style></noscript>
@php
    $isFirstBatch = $notes->currentPage() === 1;
    $editPosition = $editing ? $notes->getCollection()->search(fn ($note) => $note->id === $editing->id) : false;
    $editIsInBatch = $editPosition !== false;
    $showEditor = $editing ? ! $editIsInBatch : (! $notes->hasMorePages() || $errors->any());
    $notesOffset = ($notes->currentPage() - 1) * $notes->perPage();
    $bookPageCount = (int) $isFirstBatch + $notes->count() + (int) $showEditor;
    $savedPosition = $notes->getCollection()->search(fn ($note) => (int) $note->id === (int) session('open_note_id', 0));
    if ($editing || $errors->any()) {
        $bookStart = $editIsInBatch ? (int) $isFirstBatch + $editPosition : $bookPageCount - 1;
    } elseif (request('book_start') === 'last') {
        $bookStart = $bookPageCount - 1;
    } elseif ($savedPosition !== false) {
        $bookStart = (int) $isFirstBatch + $savedPosition;
    } elseif (request('book_start') === 'first' || request()->has('page') || $query !== '') {
        $bookStart = 0;
    } else {
        $bookStart = $notes->isNotEmpty() ? (int) $isFirstBatch + $notes->count() - 1 : 0;
    }
@endphp
<div class="journal-page notes-book">
    <header class="journal-heading">
        <div><span class="journal-kicker">Your space to write</span><h1>My notes</h1></div>
        <div class="journal-heading-side"><a class="journal-heading-link" href="{{ route('student.journal.previous') }}" aria-label="Choose from previous records">Previous records →</a></div>
    </header>
    @if(session('success'))<div class="journal-notice success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="journal-notice error" role="alert">{{ $errors->first() }}</div>@endif

    <section class="journal-writing-grid" aria-label="Your notes notebook">
        <div class="journal-panel journal-form-panel">
            <form class="notes-search-form" method="GET" action="{{ route('student.journal') }}" role="search" data-notes-search>
                <label class="sr-only" for="notes-search">Search notes</label>
                <input id="notes-search" type="search" name="q" value="{{ $query }}" placeholder="Search notes...">
                <button type="submit">Search</button>
                @if($query !== '')<a href="{{ route('student.journal') }}">Clear</a>@endif
            </form>
            <div class="notes-draft-warning" data-notes-draft-warning role="status" hidden>
                <span>You have unsaved changes. Save your page, or discard them before leaving.</span>
                <div class="notes-draft-actions"><button type="button" data-notes-stay>Keep writing</button><button type="button" data-notes-discard>Discard and continue</button></div>
            </div>

            <div class="journal-book-form">
                <div class="journal-book-spread" data-notes-book data-notes-start="{{ $bookStart }}" data-notes-offset="{{ $notesOffset }}" data-notes-total="{{ $notes->total() }}" data-prev-url="{{ $notes->previousPageUrl() }}" data-next-url="{{ $notes->nextPageUrl() }}" style="--note-page-count: {{ $bookPageCount }}">
                    @if($isFirstBatch)
                        <section class="journal-book-page journal-book-page--intro" data-notes-page data-notes-number="cover" aria-label="Notebook cover">
                            <div class="journal-panel-title"><div><span class="journal-kicker">Your notebook</span><h2>A page for your thoughts.</h2><p>Write whatever you want to remember.</p></div></div>
                            <p class="journal-book-intro-note">Turn the page to read your notes and write on a new page.</p>
                            @if($query !== '' && $notes->isEmpty())<p class="journal-book-intro-note">No pages match your search. Clear it to see your notebook.</p>@endif
                        </section>
                    @endif

                    @foreach($notes as $note)
                        @if($editing && $note->id === $editing->id)
                            @include('student.partials.notes-editor-page', ['pageNumber' => $notesOffset + $loop->iteration])
                        @else
                        <section class="journal-book-page journal-book-page--saved" data-notes-page data-notes-number="{{ $notesOffset + $loop->iteration }}" aria-label="Note page {{ $notesOffset + $loop->iteration }}">
                            <div class="journal-book-page-heading"><span>Page {{ $notesOffset + $loop->iteration }}</span><span class="journal-book-page-number">{{ str_pad((string) ($notesOffset + $loop->iteration), 2, '0', STR_PAD_LEFT) }}</span></div>
                            <h3>{{ $note->title ?: 'Untitled note' }}</h3>
                            <time class="notes-page-meta" datetime="{{ $note->updated_at->toIso8601String() }}">Updated {{ $note->updated_at->format('M j, Y · g:i A') }}</time>
                            <p class="notes-page-text" tabindex="0">{{ $note->content }}</p>
                            <div class="notes-page-actions">
                                <a href="{{ route('student.journal', array_filter(['edit' => $note->id, 'page' => $notes->currentPage(), 'q' => $query ?: null])) }}">Edit<span class="sr-only"> {{ $note->title ?: 'note' }}</span></a>
                                <details class="notes-delete"><summary>Delete<span class="sr-only"> {{ $note->title ?: 'note' }}</span></summary>
                                    <p>Delete this note? This cannot be undone.</p>
                                    <form method="POST" action="{{ route('student.journal.notes.destroy', $note) }}">@csrf @method('DELETE')<button type="submit">Confirm delete</button></form>
                                </details>
                            </div>
                        </section>
                        @endif
                    @endforeach

                    @if($showEditor)
                        @include('student.partials.notes-editor-page', ['pageNumber' => $notes->total() + 1])
                    @endif
                </div>
            </div>
            <nav class="journal-book-controls" aria-label="Notebook page controls">
                <button type="button" class="journal-book-control" data-notes-prev aria-label="Previous page">←</button>
                <span class="journal-book-status" data-notes-status aria-live="polite"></span>
                <button type="button" class="journal-book-control" data-notes-next aria-label="Next page">→</button>
            </nav>
            @if($notes->hasPages())
                <nav class="notes-extra-pages" aria-label="More notebook pages" data-notes-batch-links>
                    @if($notes->previousPageUrl())<a href="{{ $notes->previousPageUrl() }}">← Earlier pages</a>@endif
                    @if($notes->nextPageUrl())<a href="{{ $notes->nextPageUrl() }}">Later pages →</a>@endif
                </nav>
            @endif
        </div>
    </section>
</div>
<script src="{{ asset('js/notes-book.js') }}?v=2" defer></script>
@endsection
