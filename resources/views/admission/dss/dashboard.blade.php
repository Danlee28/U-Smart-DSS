@extends('admission.dss.layout')
@section('title','Applicant evaluations')
@section('content')
<div class="page-heading"><div class="page-heading-start"><a class="button back-link" href="/dashboard">Back</a><h1>Applicant evaluations</h1></div><a class="button" href="/admission/dss/programs">Manage program standards</a></div>
<section class="card"><h2>External context</h2><p class="muted">Official aggregate observations help staff interpret trends. They do not affect eligibility or recommendations. Each observation includes its source and publication date.</p>
    @forelse($externalContext as $observation)
        <div class="result-row"><strong>{{ $observation->metric }}:</strong> {{ $observation->value }} {{ $observation->unit }} — {{ $observation->geography }}, {{ $observation->period }}.<br><span class="muted">{{ $observation->source_attribution }} · published {{ $observation->published_at?->format('Y-m-d') ?? 'date not supplied' }} · retrieved {{ $observation->retrieved_at?->format('Y-m-d') }}</span> · <a href="{{ $observation->source_record_url }}" rel="noopener noreferrer" target="_blank">View source</a></div>
    @empty
        <p class="muted">No public aggregate datasets have been imported. Current evaluation is based only on verified applicant results and configured university program standards.</p>
    @endforelse
    <a class="button secondary" href="{{ route('admission.dss.external-data.index') }}">Manage external data</a>
</section>
<section class="card">
    <form class="toolbar" method="get" action="/admission/dss">
        <input name="q" value="{{ request('q') }}" placeholder="Search by applicant name or email" aria-label="Search applicants">
        <select name="filter" aria-label="Filter evaluations">
            <option value="">All applicants</option>
            <option value="pending" @selected($filter==='pending')>Pending evaluation</option>
            <option value="incomplete" @selected($filter==='incomplete')>Incomplete records</option>
            <option value="eligible" @selected($filter==='eligible')>Eligible for a preferred program</option>
            <option value="none" @selected($filter==='none')>No eligible preferred program</option>
            <option value="published" @selected($filter==='published')>Published results</option>
        </select><button type="submit">Apply filters</button>
    </form>
</section>
<section class="card"><div class="table-wrap"><table><thead><tr><th>Application</th><th>Applicant</th><th>Program preferences</th><th>Exam</th><th>Evaluation</th><th>Recommendation</th><th>Last evaluated</th><th>Action</th></tr></thead><tbody>
@forelse($applicants as $app)@php($evaluation=$app->latestAdmissionEvaluation)<tr>
    <td>#{{ $app->id }}</td><td><strong>{{ $app->user?->name ?? 'Unknown applicant' }}</strong><br><span class="muted">{{ $app->user?->email }}</span></td>
    <td>@forelse($app->programPreferences as $preference)<div>{{ $preference->rank }}. {{ $preference->program?->name ?? 'Unavailable program' }}</div>@empty{{ $app->program ?: 'No preferences saved' }}@endforelse</td>
    <td><span class="pill">{{ $app->exam_verified_at ? 'Verified' : 'Missing / unverified' }}</span></td>
    <td>{{ $evaluation?->status ?? 'Pending evaluation' }}@if($evaluation?->published_at)<br><span class="muted">Published</span>@endif</td>
    <td>{{ $evaluation?->recommended_program ?? '—' }}</td><td>{{ $evaluation?->evaluated_at?->format('Y-m-d H:i') ?? '—' }}</td>
    <td><a class="button secondary" href="/admission/dss/applicants/{{ $app->id }}">Review</a></td>
</tr>@empty<tr><td colspan="8">No applicants match these filters.</td></tr>@endforelse
</tbody></table></div><div class="actions" style="justify-content:space-between;margin-top:12px"><span class="muted">{{ $applicants->firstItem() ?? 0 }}–{{ $applicants->lastItem() ?? 0 }} of {{ $applicants->total() }} applicants</span>{{ $applicants->links() }}</div></section>
@endsection
