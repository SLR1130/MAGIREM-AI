<section class="journal-book-page journal-book-page--write" data-notes-page data-notes-number="{{ $pageNumber }}" aria-label="{{ $editing ? 'Edit note' : 'New blank page' }}">
    <div class="journal-book-page-heading"><span>{{ $editing ? 'Edit page' : 'New page' }}</span><span class="journal-book-page-number">{{ str_pad((string) $pageNumber, 2, '0', STR_PAD_LEFT) }}</span></div>
    <form class="journal-form notes-editor-form" method="POST" action="{{ $editing ? route('student.journal.notes.update', $editing) : route('student.journal.notes.store') }}" data-notes-editor data-notes-unsaved="{{ $errors->any() ? '1' : '0' }}">
        @csrf
        @if($editing)
            @method('PUT')
            <input type="hidden" name="return_page" value="{{ $notes->currentPage() }}">
            <input type="hidden" name="return_query" value="{{ $query }}">
        @endif
        <label for="note-title">Title (optional)</label>
        <input class="journal-title-input" id="note-title" name="title" maxlength="120" value="{{ old('title', $editing?->title) }}" placeholder="Give your page a title">
        <label for="note-content">Your note</label>
        <textarea id="note-content" name="content" maxlength="10000" required placeholder="Start writing here...">{{ old('content', $editing?->content) }}</textarea>
        <div class="journal-writing-feedback"><span>Just your words, at your pace.</span><span data-notes-count>0 / 10000</span></div>
        <div class="journal-form-footer"><div class="journal-form-actions">
            @if($editing)<a href="{{ route('student.journal', array_filter(['page' => $notes->currentPage(), 'q' => $query ?: null])) }}">Cancel</a>@endif
            <button class="journal-submit" type="submit">{{ $editing ? 'Save changes' : 'Save page' }} <span aria-hidden="true">→</span></button>
        </div></div>
    </form>
</section>
