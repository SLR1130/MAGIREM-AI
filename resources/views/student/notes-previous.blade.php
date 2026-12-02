@extends('layouts.app')

@section('title', 'Choose previous records - MAGIREM AI')

@section('content')
@include('student.partials.notes-styles')
<main class="notes-page notes-previous">
    <header class="notes-header"><div><h1>Choose previous records</h1><span class="notes-subtitle">Previous Journal and MAGI chat records are mixed together. Choose only what you want to copy into notes; originals stay unchanged.</span></div></header>
    <a class="notes-link" href="{{ route('student.journal') }}">← Back to notes</a>
    @if(session('success'))<div class="notes-message" role="status">{{ session('success') }}</div>@endif
    @forelse($entries as $entry)
        <article class="notes-card">
            <time datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->format('M j, Y · g:i A') }}</time>
            <p>{{ $entry->entry_text }}</p>
            @if(in_array($entry->id, $copiedIds))
                <span>Already copied to notes</span>
            @else
                <form method="POST" action="{{ route('student.journal.previous.copy', $entry) }}">@csrf<button class="notes-button notes-button--secondary" type="submit">Copy to notes</button></form>
            @endif
        </article>
    @empty
        <div class="notes-empty">No previous records to choose from.</div>
    @endforelse
    <nav class="notes-pagination" aria-label="Previous record pages">@if($entries->previousPageUrl())<a href="{{ $entries->previousPageUrl() }}">← Previous</a>@endif @if($entries->nextPageUrl())<a href="{{ $entries->nextPageUrl() }}">Next →</a>@endif</nav>
</main>
@endsection
