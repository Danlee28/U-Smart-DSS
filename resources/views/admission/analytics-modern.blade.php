<style>
    .admission-workspace .role-dss + .analytics-card{display:none!important}
    .modern-analytics{display:grid;gap:10px;margin:0 0 12px}
    .modern-analytics-heading{display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap}
    .modern-analytics-heading h2{margin:0;font-size:18px;color:#14532d}
    .modern-analytics-heading p{margin:4px 0 0}
    .analytics-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px}
    .analytics-kpi{position:relative;overflow:hidden;padding:11px 13px;background:#fff;border:1px solid #dce1e4;border-radius:9px;box-shadow:0 2px 7px #17233408}
    .analytics-kpi:after{content:"";position:absolute;right:-20px;top:-24px;width:58px;height:58px;border-radius:50%;background:#eef2ef}
    .analytics-kpi span{position:relative;z-index:1;display:block;color:#607266;font-size:12px;font-weight:700}
    .analytics-kpi strong{position:relative;z-index:1;display:block;margin-top:4px;color:#14532d;font-size:22px;line-height:1.1}
    .analytics-kpi small{position:relative;z-index:1;display:block;margin-top:5px;color:#718276;font-size:11px}
    .modern-chart-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
    .modern-chart-card{min-width:0;background:linear-gradient(155deg,#fff 0%,#f8fcf8 100%);border:1px solid #d7e6da;border-radius:12px;padding:14px;box-shadow:0 7px 20px #123c260d;transition:transform .18s ease,box-shadow .18s ease}.modern-chart-card:hover{transform:translateY(-2px);box-shadow:0 12px 26px #123c2618}
    .modern-chart-card h3{margin:0;color:#244b31;font-size:16px}
    .modern-chart-card .chart-note{margin:3px 0 7px;color:#748276;font-size:11px}
    .application-chart-scroll,.demand-chart-scroll{width:100%;overflow-x:auto}
    .modern-status-chart{display:block;width:100%;min-width:540px;height:auto}
    .demand-chart{display:block;width:100%;min-width:500px;height:auto}
    .modern-gridline{stroke:#e6eee7;stroke-width:1;stroke-dasharray:3 5}
    .modern-axis{stroke:#b8cbbb;stroke-width:1.2}
    .modern-axis-label{font:11px system-ui,sans-serif;fill:#748276}
    .modern-category{font:11px system-ui,sans-serif;fill:#334b39}
    .modern-bar-value{font:700 12px system-ui,sans-serif;fill:#193a24}
    .modern-status-link{text-decoration:none;cursor:pointer}
    .modern-status-bar{transition:filter .15s,transform .15s;transform-box:fill-box;transform-origin:center bottom}
    .modern-status-link:hover .modern-status-bar,.modern-status-link:focus .modern-status-bar{filter:brightness(.9);transform:scaleY(1.04)}
    .demand-legend{display:flex;gap:7px;flex-wrap:wrap;margin:10px 0 2px}
    .demand-legend button{display:inline-flex;align-items:center;gap:7px;min-height:34px;padding:6px 9px;border:1px solid #dce9de;border-radius:20px;background:#f8fbf8;color:#405347;font:600 11px system-ui,sans-serif;cursor:pointer}
    .demand-legend button[aria-pressed="false"]{opacity:.48;text-decoration:line-through}
    .legend-dot{width:9px;height:9px;border-radius:50%;flex:none}
    .demand-series,.demand-point{transition:opacity .18s}
    .demand-series.is-hidden,.demand-point.is-hidden{opacity:.06}
    .review-summary{display:grid;gap:9px;margin-top:8px}
    .review-summary-row{display:grid;grid-template-columns:minmax(90px,1fr) auto;gap:5px 12px;align-items:center}
    .review-summary-row span{font-size:13px;color:#465b4a}
    .review-summary-row strong{font-size:13px;color:#1c3a25}
    .review-summary-track{grid-column:1/-1;height:8px;overflow:hidden;border-radius:10px;background:#eaf1eb}
    .review-summary-track i{display:block;height:100%;border-radius:10px;background:linear-gradient(90deg,#4d9c61,#91c69a)}
    .modern-demand-card{grid-column:auto}
    .trend-card{grid-column:1/-1}
    .trend-layout{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(190px,.8fr);gap:16px;align-items:center;margin-top:12px}
    .trend-bars{height:150px;display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;align-items:end;padding:12px 4px 0;border-bottom:1px solid #dce9de}
    .trend-month{height:100%;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:6px;min-width:0}
    .trend-month strong{font-size:12px;color:#244b31}
    .trend-month i{display:block;width:min(34px,65%);min-height:3px;border-radius:6px 6px 0 0;background:linear-gradient(180deg,#50a96b,#16803c)}
    .trend-month span{font-size:10px;color:#748276}
    .trend-projection{padding:16px;border:1px solid #dce9de;border-radius:10px;background:linear-gradient(145deg,#f6fbf7,#eaf5ec)}
    .trend-projection span{display:block;color:#607266;font-size:12px;font-weight:700}
    .trend-projection strong{display:block;margin:4px 0;color:#14532d;font-size:32px}
    .trend-projection small{display:block;color:#607266;line-height:1.5}
    @media(max-width:600px){.trend-card{grid-column:auto}.trend-layout{grid-template-columns:1fr}.trend-bars{gap:4px}}
    .chart-empty{padding:16px 12px;text-align:center;border:1px dashed #cbdccf;border-radius:8px;background:#f8fbf8;color:#718276}
    @media(max-width:900px){.analytics-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.modern-chart-grid{grid-template-columns:1fr}}
    @media(max-width:520px){.analytics-kpis{gap:8px}.analytics-kpi{padding:13px}.analytics-kpi strong{font-size:23px}.modern-chart-card{padding:13px}.modern-analytics-heading h2{font-size:19px}}
    /* Keep the admission team's analytics in one clearly defined, high contrast workspace. */
    .modern-analytics{gap:14px;margin:0 0 18px}
    .modern-analytics-heading{padding:18px 20px;background:linear-gradient(120deg,#123c26,#197344);border-radius:14px;color:#fff;align-items:center;box-shadow:0 10px 26px #123c2624}
    .modern-analytics-heading h2{color:#fff;font-size:21px;letter-spacing:-.02em}
    .modern-analytics-heading p{color:#d8eee0;font-size:13px}
    .modern-analytics-heading .analytics-chip{background:#ffffff20;color:#fff;border:1px solid #ffffff38}
    .analytics-kpis{gap:12px}
    .analytics-kpi{padding:16px;border-color:#e0e9e2;border-radius:12px;box-shadow:0 4px 14px #123c260a}
    .analytics-kpi:after{width:78px;height:78px;right:-28px;top:-32px;background:#e8f4eb}
    .analytics-kpi strong{font-size:28px;letter-spacing:-.03em}
    .modern-chart-grid{gap:14px}
    .modern-chart-card{padding:18px;border-color:#e0e9e2;border-radius:14px;box-shadow:0 5px 18px #123c260b}
    .modern-chart-card:hover{transform:translateY(-1px);box-shadow:0 9px 24px #123c2615}
    .modern-chart-card h3{font-size:16px;letter-spacing:-.01em}
    .modern-chart-card .chart-note{font-size:12px;line-height:1.5}
    .trend-projection{border-color:#d5e8d9}
    @media(max-width:600px){.modern-analytics-heading{padding:16px}.modern-analytics-heading h2{font-size:19px}.analytics-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.analytics-kpi{padding:13px}.analytics-kpi strong{font-size:23px}}
</style>
<section class="modern-analytics" id="admission-analytics" aria-labelledby="admission-analytics-title">
    <div class="modern-analytics-heading"><div><h2 id="admission-analytics-title">Admission analytics</h2><p>Application progress, review workload, exam activity, and course demand.</p></div><span class="analytics-chip">Current records</span></div>
    <div class="analytics-kpis">
        <article class="analytics-kpi"><span>Total applications</span><strong>{{ $admissionAnalytics['applicationBars']->sum('count') }}</strong><small>All recorded application statuses</small></article>
        <article class="analytics-kpi"><span>Items waiting for review</span><strong>{{ $stats['Requirements pending'] + $stats['Permits pending'] }}</strong><small>{{ $stats['Requirements pending'] }} documents · {{ $stats['Permits pending'] }} permits</small></article>
        <article class="analytics-kpi"><span>Exams completed</span><strong>{{ $admissionAnalytics['completedExams'] }}</strong><small>{{ $admissionAnalytics['scoredApplicants'] }} scores recorded</small></article>
        <article class="analytics-kpi"><span>Average exam score</span><strong>{{ $admissionAnalytics['averageScore'] ?? '—' }}</strong><small>Across applicants with a recorded score</small></article>
    </div>
    <div class="modern-chart-grid">
        <section class="modern-chart-card" aria-labelledby="modern-status-title">
            <h3 id="modern-status-title">Applications by status</h3><p class="chart-note">Select a bar to open the matching applicant records.</p>
            @php $statusChartMax = max(1, $admissionAnalytics['applicationBars']->max('count')); @endphp
            <div class="application-chart-scroll"><svg class="modern-status-chart" viewBox="0 0 700 300" role="img" aria-labelledby="modern-status-title modern-status-description"><desc id="modern-status-description">Application counts by status. Each bar links to applicants with that status.</desc>
                @foreach([0,1,2,3] as $gridline)
                    @php $gridY = 220 - $gridline * 48; @endphp
                    <line x1="48" y1="{{ $gridY }}" x2="682" y2="{{ $gridY }}" class="modern-gridline"/><text x="39" y="{{ $gridY+4 }}" text-anchor="end" class="modern-axis-label">{{ round($statusChartMax * $gridline / 3) }}</text>
                @endforeach
                @foreach($admissionAnalytics['applicationBars'] as $bar)
                    @php
                        $barHeight = $bar['count'] ? max(3, round($bar['count'] * 144 / $statusChartMax)) : 0;
                        $barX = 75 + $loop->index * 122;
                        $barColor = $bar['label']==='Admitted' ? '#16803c' : (in_array($bar['label'], ['Not qualified','Rejected'], true) ? '#c77b68' : '#75a987');
                    @endphp
                    <a href="/dashboard?status={{ rawurlencode($bar['label']) }}#applicant-records" class="modern-status-link" aria-label="{{ $bar['count'] }} applicants: {{ $bar['label'] }}. Click to filter records."><rect x="{{ $barX }}" y="{{ 220 - $barHeight }}" width="58" height="{{ $barHeight }}" rx="7" fill="{{ $barColor }}" class="modern-status-bar"/><text x="{{ $barX + 29 }}" y="{{ max(18, 208 - $barHeight) }}" text-anchor="middle" class="modern-bar-value">{{ $bar['count'] }}</text><text x="{{ $barX + 29 }}" y="246" text-anchor="middle" class="modern-category">{{ $bar['label'] }}</text></a>
                @endforeach
                <text x="48" y="278" class="modern-axis-label">Applicants</text>
            </svg></div>
        </section>
        <section class="modern-chart-card" aria-labelledby="review-workload-title"><h3 id="review-workload-title">Document review workload</h3><p class="chart-note">Document counts by current review status.</p><div class="review-summary">
            @php $documentMax = max(1, $admissionAnalytics['documentBars']->max('count')); @endphp
            @foreach($admissionAnalytics['documentBars'] as $bar)<div class="review-summary-row"><span>{{ $bar['label'] }}</span><strong>{{ $bar['count'] }}</strong><div class="review-summary-track"><i style="width:{{ round($bar['count'] * 100 / $documentMax) }}%;background:{{ $bar['label']==='Rejected' ? '#c77b68' : ($bar['label']==='Verified' ? '#16803c' : '#d7a94d') }}"></i></div></div>@endforeach
            @if($admissionAnalytics['documentBars']->isEmpty())<p class="chart-empty">No uploaded documents to summarize.</p>@endif
            <a class="button secondary" href="/dashboard?focus=documents#applicant-records">Open pending document reviews</a>
        </div></section>
        <section class="modern-chart-card trend-card" aria-labelledby="application-trend-title">
            <h3 id="application-trend-title">Application volume estimate</h3>
            <p class="chart-note">Monthly applications for the six latest completed months. Estimate = (last month + previous month + month before) divided by 3.</p>
            <div class="trend-layout">
                <div class="trend-bars" role="img" aria-label="Monthly application counts for the six latest completed months">
                    @php $trendMax=max(1,$admissionAnalytics['trendMonths']->max('count')); @endphp
                    @foreach($admissionAnalytics['trendMonths'] as $month)
                        <div class="trend-month" title="{{ $month['label'] }}: {{ $month['count'] }} applications">
                            <strong>{{ $month['count'] }}</strong>
                            <i style="height:{{ max(3,round($month['count']*100/$trendMax)) }}%"></i>
                            <span>{{ $month['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="trend-projection">
                    <span>{{ $admissionAnalytics['projectionMonth'] }} estimate - {{ $admissionAnalytics['trendDirection'] }}</span>
                    <strong>{{ $admissionAnalytics['applicationForecast'] ?? 'Insufficient data' }}</strong>
                    <small>
                        @if($admissionAnalytics['applicationForecast']!==null)
                            Estimated applications based on the six displayed months.
                        @else
                            At least three applications in the displayed period are needed for an estimate.
                        @endif
                        Recent three month average changed by {{ $admissionAnalytics['trendChange'] }} applications per month compared with the previous three months.
                    </small>
                </div>
            </div>
            <p class="chart-note">This is a directional estimate from existing records, not an admission decision or a guarantee of future volume.</p>
        </section>
        <section class="modern-chart-card modern-demand-card" aria-labelledby="course-demand-title"><h3 id="course-demand-title">Course demand by year</h3><p class="chart-note">First, second, and third preferences combined. Select legend items to show or hide a program.</p>
            @if($courseDemand['programs']->isEmpty())<div class="chart-empty">Course demand will appear after applicants save program choices.</div>@else
                @php
                    $demandColors=['#16803c','#3978b9','#c77b68','#8b6bb1','#d09936','#3198a0'];
                    $demandMax=1;
                    foreach($courseDemand['programs'] as $demandProgram) $demandMax=max($demandMax, collect($demandProgram['years'])->max('count'));
                @endphp
                <div class="demand-chart-scroll"><svg class="demand-chart" viewBox="0 0 760 350" role="img" aria-labelledby="course-demand-title course-demand-description"><desc id="course-demand-description">Line chart of first and second program preferences over the last six years.</desc>
                @foreach([0,1,2,3,4] as $gridline)@php $gridY=270-$gridline*48; @endphp<line x1="68" y1="{{ $gridY }}" x2="730" y2="{{ $gridY }}" class="modern-gridline"/><text x="58" y="{{ $gridY+4 }}" text-anchor="end" class="modern-axis-label">{{ round($demandMax * (4-$gridline) / 4) }}</text>@endforeach
                    <line x1="68" y1="270" x2="730" y2="270" class="modern-axis"/>
                    @foreach($courseDemand['years'] as $year)<text x="{{ 72 + $loop->index * (640 / max(1,count($courseDemand['years'])-1)) }}" y="294" text-anchor="middle" class="modern-axis-label">{{ $year }}</text>@endforeach
                    @foreach($courseDemand['programs'] as $program)
                        @php
                            $seriesClass = 'demand-series-'.$loop->index;
                            $seriesColor = $demandColors[$loop->index % count($demandColors)];
                            $seriesPoints = [];
                        @endphp
                        @foreach($courseDemand['years'] as $year)
                            @php
                                $demandValue = $program['years'][$year]['count'] ?? 0;
                                $pointX = 72 + $loop->index * (640 / max(1, count($courseDemand['years']) - 1));
                                $pointY = 270 - round($demandValue * 190 / $demandMax);
                                $seriesPoints[] = $pointX.','.$pointY;
                            @endphp
                        @endforeach
                        <polyline class="demand-series {{ $seriesClass }}" points="{{ implode(' ',$seriesPoints) }}" fill="none" stroke="{{ $seriesColor }}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                        @foreach($courseDemand['years'] as $year)
                            @php
                                $demandValue = $program['years'][$year]['count'] ?? 0;
                                $pointX = 72 + $loop->index * (640 / max(1, count($courseDemand['years']) - 1));
                                $pointY = 270 - round($demandValue * 190 / $demandMax);
                            @endphp
                            <circle class="demand-point {{ $seriesClass }}" cx="{{ $pointX }}" cy="{{ $pointY }}" r="4.5" fill="{{ $seriesColor }}"><title>{{ $program['program'] }}, {{ $year }}: {{ $demandValue }}</title></circle>
                        @endforeach
                    @endforeach
                    <text x="68" y="329" class="modern-axis-label">Applicants selecting a program</text>
                </svg></div>
                <div class="demand-legend" aria-label="Toggle programs on the chart">
                    @foreach($courseDemand['programs'] as $program)<button type="button" data-series-toggle="demand-series-{{ $loop->index }}" aria-pressed="true"><i class="legend-dot" style="background:{{ $demandColors[$loop->index % count($demandColors)] }}"></i>{{ $program['program'] }}</button>@endforeach
                </div>
            @endif
        </section>
    </div>
</section>
<script>
document.querySelectorAll('[data-series-toggle]').forEach(button=>button.addEventListener('click',()=>{
    const series=button.dataset.seriesToggle, hidden=button.getAttribute('aria-pressed')==='true';
    button.setAttribute('aria-pressed',hidden?'false':'true');
    document.querySelectorAll(`.${series}`).forEach(point=>point.classList.toggle('is-hidden',hidden));
}));
</script>






