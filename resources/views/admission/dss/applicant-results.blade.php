@if(isset($publishedEvaluation) && $publishedEvaluation)
<section class="card"><h2>Published admission evaluation</h2><p><b>Application number:</b> #{{ $app->id }}</p><p><b>Application status:</b> {{ $app->status }}</p><p><b>Evaluation:</b> {{ $publishedEvaluation->status }}</p><h3>Preferred programs</h3>@foreach($app->programPreferences as $preference)<p>{{ $preference->rank }}. {{ $preference->program?->name }}</p>@endforeach
@foreach(($publishedEvaluation->results['results'] ?? []) as $result)<div class="admission-form-group"><h3>{{ $result['program_name'] }} — {{ $result['status'] }}</h3><p>{{ $result['explanation'] }}</p></div>@endforeach
<p><b>Primary recommendation:</b> {{ $publishedEvaluation->recommended_program ?? 'No preferred program currently meets all configured requirements.' }}</p>@if($publishedEvaluation->admin_next_steps)<p><b>Next steps:</b> {{ $publishedEvaluation->admin_next_steps }}</p>@endif</section>
@endif
