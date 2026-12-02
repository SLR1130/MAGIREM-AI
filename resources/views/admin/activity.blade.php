@extends('layouts.app')

@section('title', 'Privacy-safe activity · MAGIREM AI')

@section('content')
<div class="admin-reports" style="--forest:#164B36;--emerald:#16845B;--mint:#B8E6D0;--gold:#D6AD55;--ivory:#F8F7F0">
    <header class="ar-head">
        <div>
            <span class="ar-eyebrow">Administrative overview</span>
            <h1>Recent system activity</h1>
            <p>Daily AI interaction totals from the current analytics-consented population. No conversation text, emotion labels, or student identifiers are loaded.</p>
        </div>
        <aside class="ar-scope">
            <strong>Privacy threshold</strong>
            <span>{{ $minimum }} distinct consenting students per visible day</span>
        </aside>
    </header>

    <section class="ar-panel" aria-labelledby="activity-table-heading">
        <div class="ar-intro">
            <div>
                <strong id="activity-table-heading">Aggregate AI interaction volume</strong>
                <p>One row per day; rows with fewer than {{ $minimum }} contributing students are withheld.</p>
            </div>
            <a class="ar-pill" href="{{ route('admin.dashboard') }}">Back to dashboard</a>
        </div>

        @if($activity->isEmpty())
            <div class="ar-empty"><strong>No activity records</strong>No consent-scoped AI interaction dates are available for this report.</div>
        @else
            <div class="ar-table-scroll" role="region" aria-label="Paginated privacy-safe activity records" tabindex="0">
                <table class="ar-data-table">
                    <caption>Daily AI interaction totals. Suppressed means the minimum participant threshold was not met.</caption>
                    <thead><tr><th scope="col">Date</th><th scope="col">Activity</th><th scope="col">Interactions</th></tr></thead>
                    <tbody>
                    @foreach($activity as $day)
                        <tr>
                            <th scope="row">{{ \Illuminate\Support\Carbon::parse($day->activity_date)->format('M j, Y') }}</th>
                            <td>Consented AI interactions</td>
                            <td>{{ $day->suppressed ? 'Suppressed for privacy' : $day->display_count }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <nav class="ar-pagination" aria-label="Activity pages">{{ $activity->links() }}</nav>
        @endif
    </section>
</div>
@endsection
