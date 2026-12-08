<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admission DSS') | QSU</title>
    <style>
        :root{--green:#166534;--green2:#15803d;--ink:#172334;--muted:#3f4b5c;--line:#d8e7da;--surface:#fff;--bg:#e9ebed;--danger:#991b1b}
        *{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.6 system-ui,Segoe UI,sans-serif}
        header{background:linear-gradient(110deg,#123c26,var(--green2));color:white;padding:11px max(calc((100% - 1200px)/2),20px);display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
        header strong{font-size:18px}header nav{display:flex;gap:14px;flex-wrap:wrap}header a{color:white;text-decoration:none;font-weight:650}header a:hover{text-decoration:underline}
        main{max-width:1200px;margin:24px auto;padding:0 18px}.page-heading{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap}.page-heading h1{margin:0;font-size:25px;color:#14532d}.page-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.page-heading-start{display:flex;align-items:center;gap:13px;min-width:0}.page-heading-start>div{min-width:0}.back-link{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:40px;padding:8px 13px;border:1px solid #104322;border-radius:7px;background:#14532d;color:#fff!important;font-size:13px;font-weight:750;white-space:nowrap;box-shadow:0 3px 8px #14532d30}.back-link:hover{background:#0f4224!important;box-shadow:0 4px 10px #14532d3d}
        .card{background:var(--surface);border:1px solid var(--line);border-radius:9px;padding:13px;margin:10px 0;box-shadow:0 2px 8px #17233408}.card h2{margin:0 0 9px;font-size:16px;color:#14532d}.card h3{font-size:14px;color:#14532d}
        .toolbar,.actions,.inline{display:flex;align-items:center;gap:9px;flex-wrap:wrap}.toolbar input{flex:1;min-width:220px}.toolbar select{min-width:210px}
        input,select,textarea{width:100%;min-width:0;padding:9px 10px;border:1px solid #c4d6c6;border-radius:7px;background:#fff;color:inherit;font:inherit}input[type=checkbox]{width:auto;min-width:0}textarea{min-height:90px;resize:vertical}label{display:block;margin:8px 0 4px;font-weight:650;font-size:13px}
        button,.button{display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:8px 13px;border:0;border-radius:7px;background:var(--green2);color:white;font:inherit;font-weight:700;text-decoration:none;cursor:pointer}button:hover,.button:hover{background:var(--green)}.button.secondary{background:#e8f5eb;color:#14532d}
        .table-wrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:780px}td,th{text-align:left;vertical-align:top;padding:10px;border-bottom:1px solid var(--line)}th{background:#f0f7f1;font-size:13px;text-transform:uppercase;letter-spacing:.03em;color:#263b2b}
        .pill{display:inline-block;background:#e8f5eb;color:#14532d;border-radius:20px;padding:3px 9px;font-size:12px;font-weight:700}.muted{color:var(--muted);font-size:14px}.success,.error-summary{padding:11px 13px;border-radius:8px;margin:12px 0}.success{background:#e8f7ef;color:#087443}.error-summary{background:#fff1f2;color:var(--danger)}.field-error{color:var(--danger);font-size:12px}.result-row{border-top:1px solid var(--line);padding:12px 0}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.stack{display:grid;gap:12px}.program-row{padding:14px 0;border-top:1px solid var(--line)}summary{cursor:pointer;font-weight:700;color:#14532d}small{color:var(--muted)}
        @media(max-width:650px){header{padding:14px 16px}main{margin:14px auto;padding:0 12px}.card{padding:14px}.grid{grid-template-columns:1fr}.toolbar{align-items:stretch}.toolbar input,.toolbar select{min-width:100%}.page-heading{align-items:flex-start}.page-heading-start{align-items:flex-start;flex-direction:column;gap:8px}.page-heading h1{font-size:21px}}
        .success,.error-summary{position:fixed;z-index:1000;top:12px;left:50%;transform:translateX(-50%);width:min(620px,calc(100vw - 28px));box-shadow:0 8px 24px #17233424}
    </style>
</head>
<body>
<header><strong style="display:flex;align-items:center;gap:9px"><img src="https://qsu.edu.ph/info/wp-content/uploads/2024/12/boot_logo.png" alt="" style="width:36px;height:36px;object-fit:contain;background:#fff;border-radius:50%;padding:2px">QSU Admission Management</strong><nav><a href="/dashboard">Dashboard</a><a href="/admission/dss">Applicant evaluations</a><a href="/admission/dss/programs">Program standards</a><a href="{{ route('admission.dss.external-data.index') }}">External data sources</a></nav></header>
<main>
    @if(session('success'))<div class="success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="error-summary" role="alert"><strong>Please correct the following:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @yield('content')
</main>
<script>(()=>{const key='dss-return-position';document.addEventListener('submit',()=>sessionStorage.setItem(key,String(window.scrollY)),true);const y=sessionStorage.getItem(key);if(y!==null){sessionStorage.removeItem(key);requestAnimationFrame(()=>window.scrollTo(0,Number(y)||0))}})();</script>
</body>
</html>

