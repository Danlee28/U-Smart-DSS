<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>U-Smart DSS Summary Report</title>
<style>
:root{--navy:#14532d;--blue:#15803d;--bg:#f3f8f4;--ink:#172334;--muted:#66758a;--line:#d8e7da}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:14px system-ui,Segoe UI,sans-serif}
header{background:var(--navy);color:#fff;padding:20px max(20px,calc((100% - 1100px)/2));display:flex;justify-content:space-between;align-items:center;gap:15px}
header h1{font-size:20px;margin:0}header p{margin:5px 0 0;color:#dcfce7}.actions{display:flex;gap:8px;flex-wrap:wrap}
a,button{background:var(--blue);border:0;border-radius:6px;padding:9px 13px;color:#fff;font:inherit;font-weight:650;text-decoration:none;cursor:pointer}
main{max-width:1100px;margin:22px auto;padding:0 18px}.muted{color:var(--muted);font-size:12px}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;margin:14px 0}
.kpi,.panel{background:#fff;border:1px solid var(--line);border-radius:10px;padding:15px}
.kpi b{display:block;font-size:23px;color:var(--navy);margin-bottom:3px}.kpi span{font-size:12px;color:var(--muted)}
.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.panel h2{font-size:16px;color:var(--navy);margin:0 0 14px}
.row{margin:13px 0}.rowhead{display:flex;justify-content:space-between;gap:10px}.rowhead b{color:var(--navy)}
.track{height:8px;background:#e1ece2;border-radius:99px;margin-top:6px;overflow:hidden}.track i{height:100%;display:block;background:linear-gradient(90deg,#15803d,#4ade80);border-radius:99px}
table{width:100%;border-collapse:collapse;font-size:13px}th,td{text-align:left;padding:9px;border-bottom:1px solid var(--line)}th{background:#f0f7f1}.table-wrap{overflow:auto}
.disclaimer{margin-top:15px;padding:12px;background:#edf6ef;border-radius:8px;color:#3f5f48;font-size:12px;line-height:1.5}
@media(max-width:700px){.grid{grid-template-columns:1fr}.grid .panel[style]{grid-column:auto!important}header{display:block;padding:16px}header h1{font-size:18px;line-height:1.35}header .actions{margin-top:12px;display:grid;grid-template-columns:1fr}header .actions a,header .actions button{text-align:center;min-height:44px}main{margin:14px auto;padding:0 12px}.panel{padding:12px}.kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.kpi{padding:11px}.kpi b{font-size:20px}.table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch}.table-wrap table{min-width:560px}}
@media print{body{background:#fff}header{position:static;z-index:auto;background:#fff;color:var(--ink);padding:0 0 14px;border-bottom:2px solid var(--navy)}header p{color:var(--muted)}main{margin:15px auto;padding:0}.actions{display:none}.kpi,.panel{break-inside:avoid;box-shadow:none}.disclaimer{background:#f3f5f7}}
body{background:linear-gradient(145deg,#f6faf6 0%,#eef6ef 100%);min-height:100vh}
header{position:sticky;top:0;z-index:1100;background:linear-gradient(110deg,#123c26 0%,#166534 58%,#15803d 100%);box-shadow:0 4px 18px #14532d26}
.kpi,.panel{box-shadow:0 5px 20px #14532d0a}
a,button{background:linear-gradient(135deg,#15803d,#166534);box-shadow:0 2px 5px #14532d20;transition:transform .15s ease,box-shadow .15s ease}
a:hover,button:hover{filter:brightness(1.06);box-shadow:0 4px 10px #14532d2b;transform:translateY(-1px)}
.track i{background:linear-gradient(90deg,#15803d,#4ade80)}
::selection{background:#bbf7d0;color:#14532d}
input,select,textarea{border-color:#cbdccf}
.card,.panel,.chart-panel,.analytics-box{border-color:#dce9de}
body{line-height:1.5}
:focus-visible{outline:3px solid #22c55e88;outline-offset:2px}
.analysis-panel{margin:0 0 12px;background:#f7fbf7;border-left:4px solid #15803d}.analysis-panel h2{margin-bottom:5px}.analysis-panel ul{margin:10px 0 0;padding-left:20px;line-height:1.7}.analysis-panel li+li{margin-top:4px}:root{--analysis-accent:#6754e8;--analysis-ink:#30265c;--analysis-line:#e5e1f2;--analysis-soft:#f4f2ff}.kpi,.panel{border-color:var(--analysis-line);border-radius:12px;box-shadow:0 5px 18px #30265c0a}.kpi:nth-child(4n+1){background:#f1efff}.kpi:nth-child(4n+2){background:#e8f5f2}.kpi:nth-child(4n+3){background:#fff0f1}.kpi:nth-child(4n){background:#eef4ff}.kpi b{color:var(--analysis-ink)}.panel h2{color:var(--analysis-ink)}.track{background:#ece9f7}.track i{background:linear-gradient(90deg,#6754e8,#9d8bff)}.analysis-panel{background:#faf9ff;border-left-color:var(--analysis-accent)}html{-webkit-text-size-adjust:100%;text-size-adjust:100%}button:focus,a:focus,input:focus,select:focus,textarea:focus{outline:3px solid #6754e880;outline-offset:2px}@supports selector(:focus-visible){button:focus:not(:focus-visible),a:focus:not(:focus-visible),input:focus:not(:focus-visible),select:focus:not(:focus-visible),textarea:focus:not(:focus-visible){outline:none}}</style>
</head>
<body>
<header>
<div><h1>U-Smart DSS - Admission and Enrollment Summary</h1><p>Updated {{ $generatedAt->format('M d, Y h:i A') }} using current records</p></div>
<div class="actions"><a href="/dashboard">Back to dashboard</a><a href="/reports/export">Export records CSV</a><button type="button" onclick="window.print()">Print / Save PDF</button></div>
</header>
<main>
<section class="kpis">
@foreach($summary as $label=>$value)<div class="kpi"><b>{{ $value }}</b><span>{{ $label }}</span></div>@endforeach
</section>
<section class="panel analysis-panel"><h2>Quick analysis</h2><p class="muted">These observations summarize the largest current groups in the records below.</p><ul>@foreach($analysisFindings as $finding)<li>{{ $finding }}</li>@endforeach</ul></section>
<div class="grid">
<section class="panel"><h2>Admission status</h2>
@foreach($admissionRows as $row)<div class="row"><div class="rowhead"><span>{{ $row['label'] }}</span><b>{{ $row['count'] }}</b></div><div class="track"><i style="width:{{ $row['width'] }}%"></i></div></div>@endforeach
</section>
<section class="panel"><h2>Enrollment pipeline</h2>
@foreach($enrollmentRows as $row)<div class="row"><div class="rowhead"><span>{{ $row['label'] }}</span><b>{{ $row['count'] }}</b></div><div class="track"><i style="width:{{ $row['width'] }}%"></i></div></div>@endforeach
</section>
<section class="panel" style="grid-column:1/-1"><h2>Program summary</h2>
@if($programRows->isEmpty())<p class="muted">No applicant records are available yet.</p>@else
<div class="table-wrap"><table><thead><tr><th>Program / course</th><th>Applicants</th><th>Qualified or admitted</th><th>Enrolled</th></tr></thead><tbody>
@foreach($programRows as $row)<tr><td>{{ $row['program'] }}</td><td>{{ $row['applicants'] }}</td><td>{{ $row['qualified'] }}</td><td>{{ $row['enrolled'] }}</td></tr>@endforeach
</tbody></table></div>
@endif
</section>
</div>
<p class="disclaimer">This report summarizes records currently entered in U-Smart DSS. Admission and enrollment stages show current status, not historical status changes. Use these indicators to support administrative review; authorized personnel make final decisions.</p>
</main>
</body>
</html>
