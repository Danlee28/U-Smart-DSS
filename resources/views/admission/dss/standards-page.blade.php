@extends('admission.dss.layout')
@section('title','Program standards')
@section('content')
<div class="page-heading"><div class="page-heading-start"><a class="button back-link" href="/admission/dss">Back</a><div><h1>Program qualification standards</h1><p class="muted">Enter only admission criteria approved by QSU. Programs without configured criteria cannot produce an eligible recommendation.</p></div></div></div>
<section class="card"><h2>Add a program</h2><form method="post" action="/admission/dss/programs">@csrf
    <div class="grid"><div><label for="new-name">Program name</label><input id="new-name" name="name" required maxlength="190" value="{{ old('name') }}"></div><div><label for="new-code">Program code</label><input id="new-code" name="code" maxlength="40" value="{{ old('code') }}"></div></div>
    <label for="new-description">Description</label><textarea id="new-description" name="description">{{ old('description') }}</textarea>
    <div class="grid"><div><label for="new-exam">Minimum entrance examination score</label><input id="new-exam" name="minimum_exam_score" type="number" step="0.01" min="0" max="1000" value="{{ old('minimum_exam_score') }}"></div><div><label for="new-subject">Required subject, if applicable</label><input id="new-subject" name="new_subject" maxlength="100" value="{{ old('new_subject') }}"></div><div><label for="new-grade">Subject minimum</label><input id="new-grade" name="new_minimum" type="number" step="0.01" min="0" max="1000" value="{{ old('new_minimum') }}"></div><label class="inline"><input name="active" type="checkbox" value="1" @checked(old('active'))> Make active for applicant selection</label></div>
    <button type="submit">Save program</button>
</form></section>
<section class="stack">
@forelse($programs as $program)<article class="card"><details><summary>{{ $program->name }} <span class="pill">{{ $program->active ? 'Active' : 'Inactive' }}</span></summary><form method="post" action="/admission/dss/programs/{{ $program->id }}" style="margin-top:14px">@csrf @method('PUT')
    <div class="grid"><div><label>Program name</label><input name="name" value="{{ $program->name }}" required maxlength="190"></div><div><label>Program code</label><input name="code" value="{{ $program->code }}" maxlength="40"></div><div><label>Minimum entrance examination score</label><input name="minimum_exam_score" type="number" step="0.01" min="0" max="1000" value="{{ $program->minimum_exam_score }}"></div><label class="inline"><input name="active" type="checkbox" value="1" @checked($program->active)> Active and available</label></div>
    <label>Description</label><textarea name="description">{{ $program->description }}</textarea><h3>Required subject grades</h3>
    @forelse(($program->grade_requirements ?? []) as $subject => $minimum)<div class="grid"><div><label>{{ $subject }}</label><input name="grade_requirements[{{ $subject }}]" type="number" step="0.01" min="0" max="1000" value="{{ $minimum }}"></div></div>@empty<p class="muted">No subject grade criteria configured.</p>@endforelse
    <div class="grid"><div><label>Add or update a subject</label><input name="new_subject" maxlength="100" placeholder="Subject name"></div><div><label>Minimum grade</label><input name="new_minimum" type="number" step="0.01" min="0" max="1000"></div></div><button type="submit">Save changes</button>
</form></details></article>@empty<div class="card">No programs configured yet. Add the university-approved programs and standards above.</div>@endforelse
</section><div>{{ $programs->links() }}</div>
@endsection
