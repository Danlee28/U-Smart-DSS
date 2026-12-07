<section class="card admission-status-chart-card" aria-labelledby="application-chart-title">
    <div class="records-heading"><div><h2 id="application-chart-title">Application status overview</h2><p class="muted">Select a bar to open the applicant records filtered to that status.</p></div><span class="analytics-chip">{{ $admissionAnalytics['scoredApplicants'] }} exam scores recorded</span></div>
    @php($applicationChartMax = max(1, $admissionAnalytics['applicationBars']->max('count')))
    <div class="application-chart-scroll">
        <svg class="application-chart" viewBox="0 0 760 310" role="img" aria-labelledby="application-chart-title application-chart-description">
            <desc id="application-chart-description">Bar chart showing the number of applicants by admission status. Click a bar to filter applicant records.</desc>
            @foreach([0,1,2,3] as $gridline)<line x1="54" y1="{{ 230 - $gridline * 55 }}" x2="735" y2="{{ 230 - $gridline * 55 }}" class="chart-gridline"/><text x="44" y="{{ 234 - $gridline * 55 }}" text-anchor="end" class="chart-axis-label">{{ round($applicationChartMax * $gridline / 3) }}</text>@endforeach
            <line x1="54" y1="230" x2="735" y2="230" class="chart-axis"/>
            @foreach($admissionAnalytics['applicationBars'] as $bar)
                @php($barHeight = $bar['count'] ? max(3, round($bar['count'] * 165 / $applicationChartMax)) : 0)
                @php($barX = 78 + $loop->index * 132)
                @php($barColor = $bar['label']==='Admitted' ? '#15803d' : (in_array($bar['label'], ['Not qualified','Rejected'], true) ? '#c77b68' : '#75a987'))
                <a href="/dashboard?status={{ rawurlencode($bar['label']) }}#applicant-records" class="application-chart-bar" aria-label="{{ $bar['count'] }} applicants: {{ $bar['label'] }}. Click to filter applicants.">
                    <rect x="{{ $barX }}" y="{{ 230 - $barHeight }}" width="62" height="{{ $barHeight }}" rx="7" fill="{{ $barColor }}" class="chart-bar-shape"/>
                    <text x="{{ $barX + 31 }}" y="{{ max(18, 217 - $barHeight) }}" text-anchor="middle" class="chart-bar-value">{{ $bar['count'] }}</text>
                    <text x="{{ $barX + 31 }}" y="255" text-anchor="middle" class="chart-category">{{ $bar['label'] }}</text>
                </a>
            @endforeach
            <text x="54" y="291" class="chart-axis-label">Applicants</text>
        </svg>
    </div>
</section>
